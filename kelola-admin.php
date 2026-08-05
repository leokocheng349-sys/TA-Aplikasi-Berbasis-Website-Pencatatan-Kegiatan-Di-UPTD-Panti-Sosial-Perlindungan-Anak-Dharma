<?php
/**
 * kelola-admin.php - Halaman Profil & Pengaturan Sistem
 * Sistem Manajemen Kegiatan Panti Sosial
 * Earthy Sage Theme - Premium Design
 * 
 * SKEMA TABEL YANG DIBUTUHKAN:
 * 
 * -- Tabel users (sudah ada, tambahkan kolom jika perlu)
 * ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL AFTER status;
 * 
 * -- Tabel pengaturan sistem
 * CREATE TABLE IF NOT EXISTS system_settings (
 *     id INT(11) PRIMARY KEY AUTO_INCREMENT,
 *     setting_key VARCHAR(100) NOT NULL UNIQUE,
 *     setting_value TEXT,
 *     updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * );
 * 
 * -- Insert default settings
 * INSERT INTO system_settings (setting_key, setting_value) VALUES 
 * ('kepala_sesi_pembinaan', 'Drs. H. Ahmad Rasyid, M.Si'),
 * ON DUPLICATE KEY UPDATE setting_key = setting_key;
 */

session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['nama_lengkap'];
$userRole = $_SESSION['role'];

$successMessage = '';
$errorMessage = '';

// ============================================
// AMBIL DATA UNTUK STATS DAN CHART
// ============================================

$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$userPhoto = $stmt->fetch(PDO::FETCH_ASSOC);
$profilePicture = !empty($userPhoto['profile_picture']) && file_exists($userPhoto['profile_picture']) 
                  ? $userPhoto['profile_picture'] 
                  : null;

// Total Laporan Kegiatan
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan_kegiatan");
$stmt->execute();
$totalReports = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Akun Instruktur Aktif
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'instruktur' AND status = 'active'");
$stmt->execute();
$totalInstructors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Data untuk Chart Distribusi Kegiatan (5 teratas)
$stmt = $conn->prepare("
    SELECT jk.nama_kegiatan, COUNT(lk.id) as total 
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    WHERE jk.id IS NOT NULL
    GROUP BY jk.id
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute();
$chartResult = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chartLabels = [];
$chartData = [];
foreach ($chartResult as $row) {
    $chartLabels[] = $row['nama_kegiatan'];
    $chartData[] = $row['total'];
}

if (empty($chartLabels)) {
    $chartLabels = ['Pelatihan', 'Konseling', 'Kunjungan'];
    $chartData = [0, 0, 0];
}

// ============================================
// AMBIL DATA USER UNTUK PROFIL
// ============================================
$stmt = $conn->prepare("SELECT id, username, nama_lengkap, profile_picture FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$userData = $stmt->fetch(PDO::FETCH_ASSOC);

// ============================================
// AMBIL PENGATURAN SISTEM
// ============================================
$settings = [];
$stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
$stmt->execute();
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Default values if not set
$kepalaSesiPembinaan = $settings['kepala_sesi_pembinaan'] ?? 'Drs. H. Ahmad Rasyid, M.Si';

// ============================================
// PROSES UPDATE PROFIL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $username = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($nama_lengkap)) {
        $errorMessage = 'Nama lengkap dan username wajib diisi!';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
        $stmt->execute(['username' => $username, 'id' => $userId]);
        if ($stmt->fetch()) {
            $errorMessage = 'Username sudah digunakan!';
        } else {
            if (!empty($password)) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = :username, nama_lengkap = :nama_lengkap, password = :password WHERE id = :id");
                $result = $stmt->execute([
                    'username' => $username,
                    'nama_lengkap' => $nama_lengkap,
                    'password' => $hashedPassword,
                    'id' => $userId
                ]);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = :username, nama_lengkap = :nama_lengkap WHERE id = :id");
                $result = $stmt->execute([
                    'username' => $username,
                    'nama_lengkap' => $nama_lengkap,
                    'id' => $userId
                ]);
            }
            
            if ($result) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $successMessage = 'Profil berhasil diperbarui!';    
                $userData['username'] = $username;
                $userData['nama_lengkap'] = $nama_lengkap;
            } else {
                $errorMessage = 'Gagal memperbarui profil!';
            }
        }
    }
}

// ============================================
// PROSES UPLOAD FOTO PROFIL
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_photo') {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
        $fileType = $_FILES['profile_photo']['type'];
        $fileSize = $_FILES['profile_photo']['size'];
        $fileTmp = $_FILES['profile_photo']['tmp_name'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $errorMessage = 'Format file tidak didukung! Gunakan JPG, JPEG, atau PNG.';
        } elseif ($fileSize > 2 * 1024 * 1024) {
            $errorMessage = 'Ukuran file terlalu besar! Maksimal 2MB.';
        } else {
            $uploadDir = 'uploads/profiles/';
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileExtension = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $fileName = 'profile_' . $userId . '_' . time() . '.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($fileTmp, $uploadPath)) {
                if (!empty($userData['profile_picture']) && file_exists($userData['profile_picture'])) {
                    unlink($userData['profile_picture']);
                }
                
                $stmt = $conn->prepare("UPDATE users SET profile_picture = :profile_picture WHERE id = :id");
                $stmt->execute([
                    'profile_picture' => $uploadPath,
                    'id' => $userId
                ]);
                
                $userData['profile_picture'] = $uploadPath;
                $successMessage = 'Foto profil berhasil diupload!';
            } else {
                $errorMessage = 'Gagal mengupload foto!';
            }
        }
    } else {
        $errorMessage = 'Silakan pilih file foto terlebih dahulu!';
    }
}

// ============================================
// PROSES UPDATE PENGATURAN PDF
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_settings') {
    $kepala_sesi_pembinaan = trim($_POST['kepala_sesi_pembinaan'] ?? '');
    $kepala_pelayanan = trim($_POST['kepala_pelayanan'] ?? '');
    
    if (empty($kepala_sesi_pembinaan) || empty($kepala_pelayanan)) {
        $errorMessage = 'Semua field pengaturan wajib diisi!';
    } else {
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('kepala_sesi_pembinaan', :value1) ON DUPLICATE KEY UPDATE setting_value = :value1");
        $stmt->execute(['value1' => $kepala_sesi_pembinaan]);
        
        $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES ('kepala_pelayanan', :value2) ON DUPLICATE KEY UPDATE setting_value = :value2");
        $stmt->execute(['value2' => $kepala_pelayanan]);
        
        $successMessage = 'Pengaturan PDF berhasil disimpan!';
        $kepalaSesiPembinaan = $kepala_sesi_pembinaan;
        $kepalaPelayanan = $kepala_pelayanan;
    }
}

// Data untuk filter tanggal kalender
$filterFrom = date('d.m.y', strtotime('-30 days'));
$filterTo = date('d.m.y');
$currentMonth = date('F, Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Kelola Admin | Sistem Manajemen Kegiatan Panti Sosial</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="website icon" type="png" href="icon.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="assets/css/kelola-admin.css">
</head>
<body>
<div class="dashboard">
    <!-- LEFT SIDEBAR -->
    <aside class="sidebar">
        <div class="logo-area">
            <div class="logo-icon"><i class="fas fa-hand-holding-heart"></i></div>
            <div>
                <div class="logo-text">Sistem Sosial</div>
                <div class="logo-sub">Manajemen Kegiatan</div>
            </div>
        </div>
        <div class="nav-menu">
            <a href="index.php" class="nav-item">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard Admin</span>
            </a>
            <a href="buat-akun.php" class="nav-item">
                <i class="fas fa-user-plus"></i>
                <span>Buat Akun</span>
            </a>
            <a href="reports.php" class="nav-item">
                <i class="fas fa-file-alt"></i>
                <span>Laporan Kegiatan</span>
            </a>
            <a href="kelola-admin.php" class="nav-item active">
                <i class="fas fa-user-shield"></i>
                <span>Kelola Admin</span>
            </a>
        </div>
        <div class="sidebar-footer">
            <a class="sidebar-user">
                <div class="avatar">
    <?php 
    // Cek apakah ada foto profil
    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = :id");
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $userPhoto = $stmt->fetch(PDO::FETCH_ASSOC);
    $hasPhoto = !empty($userPhoto['profile_picture']) && file_exists($userPhoto['profile_picture']);
    ?>
    <?php if ($hasPhoto): ?>
        <img src="<?php echo htmlspecialchars($userPhoto['profile_picture']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
    <?php else: ?>
        <span><?php echo substr($userName, 0, 2); ?></span>
    <?php endif; ?>
    <div class="online-dot"></div>
</div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?php echo htmlspecialchars($userName); ?></div>
                    <div class="sidebar-user-role">Administrator</div>
                </div>
                <i class="fas fa-chevron-down" style="font-size: 11px; opacity: 0.6;"></i>
            </a>
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <div class="top-nav">
            <div>
                <div class="breadcrumb">
                    <a href="index.php">Dashboard</a>
                    <i class="fas fa-chevron-right" style="font-size: 10px;"></i>
                    <span class="current">Kelola Admin</span>
                </div>
                <h1 class="page-title">Profil & Pengaturan</h1>
            </div>
            <div class="user-area">
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
                <span class="user-name"><?php echo htmlspecialchars($userName); ?></span>
                
            </div>
        </div>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2>Selamat Datang, <?php echo htmlspecialchars($userName); ?></h2>
                <p>Atur profil administrator dan konfigurasi parameter yang akan muncul pada laporan PDF.</p>
            </div>
            <div class="banner-illustration">
                <svg width="140" viewBox="0 0 200 140" fill="none">
                    <circle cx="100" cy="70" r="45" fill="rgba(251,250,218,0.1)"/>
                    <rect x="75" y="55" width="50" height="35" rx="8" fill="white" fill-opacity="0.9"/>
                    <path d="M85 68 L115 68 M85 75 L105 75" stroke="#436850" stroke-width="2.5" stroke-linecap="round"/>
                    <circle cx="140" cy="45" r="12" fill="#c4a747" fill-opacity="0.6"/>
                </svg>
            </div>
        </div>

        <?php if ($successMessage): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($successMessage); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($errorMessage); ?></span>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-card">
            <div class="card-header">
                <h2><i class="fas fa-user-circle"></i> Profil Administrator</h2>
                <i class="fas fa-edit"></i>
            </div>
            <form method="POST" enctype="multipart/form-data" id="profileForm">
                <div class="profile-layout">
                    <div class="photo-section">
                        <div class="profile-photo-wrapper">
                            <?php if (!empty($userData['profile_picture']) && file_exists($userData['profile_picture'])): ?>
                                <img src="<?php echo htmlspecialchars($userData['profile_picture']); ?>" alt="Profile Photo" class="profile-photo" id="profilePhotoPreview">
                            <?php else: ?>
                                <div class="profile-photo-placeholder" id="profilePhotoPlaceholder">
                                    <?php echo substr($userData['nama_lengkap'] ?? $userName, 0, 2); ?>
                                </div>
                                <img src="" alt="Preview" class="profile-photo" id="profilePhotoPreview" style="display: none;">
                            <?php endif; ?>
                        </div>
                        <button type="button" class="photo-upload-btn" id="uploadPhotoBtn">
                            <i class="fas fa-camera"></i> Ganti Foto
                        </button>
                        <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/jpeg,image/jpg,image/png">
                        <input type="hidden" name="action" value="upload_photo">
                    </div>
                    <div>
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" form="profileDataForm" value="<?php echo htmlspecialchars($userData['nama_lengkap'] ?? $userName); ?>" autocomplete="off" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Username</label>
                            <input type="text" name="username" form="profileDataForm" value="<?php echo htmlspecialchars($userData['username']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password Baru <span style="font-size: 0.7rem; color: #5a6e4a;">(Kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" form="profileDataForm" placeholder="Masukkan password baru">
                        </div>
                    </div>
                </div>
            </form>
            <form method="POST" id="profileDataForm" style="margin-top: 24px;">
                <input type="hidden" name="action" value="update_profile">
                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>

        <!-- System Settings / PDF Config Card -->
        <div class="settings-card">
            <div class="card-header">
                <h2><i class="fas fa-file-pdf"></i> Konfigurasi Laporan PDF</h2>
                <i class="fas fa-print"></i>
            </div>
            <div class="settings-note">
                <i class="fas fa-info-circle"></i>
                Nama pejabat ini akan otomatis tercetak sebagai penandatangan pada setiap laporan PDF yang diunduh.
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update_settings">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user-tie"></i> Kepala Sesi Pembinaan dan Pelayanan</label>
                        <input type="text" name="kepala_sesi_pembinaan" value="<?php echo htmlspecialchars($kepalaSesiPembinaan); ?>" autocomplete="off" required>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Pengaturan PDF
                    </button>
                </div>
            </form>
        </div>
    </main>

    <!-- RIGHT SIDEBAR -->
    <aside class="right-sidebar">
        <!-- Mini Stat Cards -->
        <div class="mini-stats">
            <a href="reports.php" class="mini-stat-card">
                <div class="mini-stat-info">
                    <h4><i class="fas fa-folder-open"></i> Total Laporan Kegiatan</h4>
                    <div class="mini-stat-number"><?php echo number_format($totalReports); ?></div>
                </div>
                <div class="mini-stat-icon"><i class="fas fa-file-alt"></i></div>
            </a>
            <a href="buat-akun.php" class="mini-stat-card">
                <div class="mini-stat-info">
                    <h4><i class="fas fa-users"></i> Total Akun Instruktur</h4>
                    <div class="mini-stat-number"><?php echo number_format($totalInstructors); ?></div>
                </div>
                <div class="mini-stat-icon"><i class="fas fa-chalkboard-user"></i></div>
            </a>
        </div>

        <!-- Calendar Widget -->
        <div class="calendar-widget">
            <div class="calendar-header">
                <div class="month-year" id="currentMonthYear"><?php echo $currentMonth; ?></div>
                <div class="calendar-nav">
                    <div class="nav-circle" id="prevMonth"><i class="fas fa-chevron-left"></i></div>
                    <div class="nav-circle" id="nextMonth"><i class="fas fa-chevron-right"></i></div>
                </div>
            </div>
            <div class="filter-dates">
                <select class="filter-select" id="fromDate">
                    <option>📅 From: <?php echo $filterFrom; ?></option>
                </select>
                <select class="filter-select" id="toDate">
                    <option>📅 To: <?php echo $filterTo; ?></option>
                </select>
            </div>
            <div id="calendarGrid" class="calendar-grid"></div>
        </div>

        <!-- Chart Card -->
        <div class="chart-card">
            <div class="chart-title">
                <i class="fas fa-chart-bar" style="margin-right: 8px; color: #436850;"></i>
                Distribusi Kegiatan
            </div>
            <canvas id="activityChart"></canvas>
        </div>
    </aside>
</div>


<script>
    // Pass PHP data to JavaScript
    window.chartLabels = <?php echo json_encode($chartLabels); ?>;
    window.chartData = <?php echo json_encode($chartData); ?>;
    window.filterFrom = '<?php echo $filterFrom; ?>';
    window.filterTo = '<?php echo $filterTo; ?>';
    window.currentMonth = '<?php echo $currentMonth; ?>';
    window.successMessage = '<?php echo $successMessage; ?>';
</script>
<script src="assets/js/kelola-admin.js"></script>


</body>
</html>