<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Cek apakah ada parameter updated (setelah edit berhasil)
$showSuccessFromEdit = isset($_GET['updated']);
if ($showSuccessFromEdit) {
    $successMessage = 'Data instruktur berhasil diperbarui!';
}

// Proses tambah instruktur
$successMessage = '';
$errorMessage = '';

// Proses edit instruktur - ambil data termasuk status
$editData = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT id, username, nama_lengkap, status FROM users WHERE id = :id AND role = 'instruktur'");
    $stmt->execute(['id' => $editId]);
    $editData = $stmt->fetch();
}

// Proses update instruktur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $userId = (int)$_POST['user_id'];
    $username = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $password = $_POST['password'] ?? '';
    $status = $_POST['status'] ?? 'active';
    
    if (empty($username) || empty($nama_lengkap)) {
        $errorMessage = 'Username dan Nama Lengkap wajib diisi!';
    } else {
        // Cek username duplikat (kecuali untuk user yang sama)
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username AND id != :id");
        $stmt->execute(['username' => $username, 'id' => $userId]);
        if ($stmt->fetch()) {
            $errorMessage = 'Username sudah digunakan!';
        } else {
            if (!empty($password)) {
                // Update dengan password baru
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username = :username, nama_lengkap = :nama_lengkap, password = :password, status = :status WHERE id = :id AND role = 'instruktur'");
                $result = $stmt->execute([
                    'username' => $username,
                    'nama_lengkap' => $nama_lengkap,
                    'password' => $hashedPassword,
                    'status' => $status,
                    'id' => $userId
                ]);
            } else {
                // Update tanpa password
                $stmt = $conn->prepare("UPDATE users SET username = :username, nama_lengkap = :nama_lengkap, status = :status WHERE id = :id AND role = 'instruktur'");
                $result = $stmt->execute([
                    'username' => $username,
                    'nama_lengkap' => $nama_lengkap,
                    'status' => $status,
                    'id' => $userId
                ]);
            }
            
            if ($result) {
                header('Location: buat-akun.php?updated=1');
                exit();
            } else {
                $errorMessage = 'Gagal memperbarui data！';
            }
        }
    }
}

// Proses create instruktur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $signature = $_POST['signature_data'] ?? '';
    
    // Validasi
    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $errorMessage = 'Semua field wajib diisi!';
    } elseif (strlen($password) < 6) {
        $errorMessage = 'Password minimal 6 karakter!';
    } elseif (empty($signature)) {
        $errorMessage = 'Harap isi paraf digital!';
    } else {
        // Cek username
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->execute(['username' => $username]);
        if ($stmt->fetch()) {
            $errorMessage = 'Username sudah digunakan!';
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("
                INSERT INTO users (username, password, nama_lengkap, role, status, paraf_data, created_at) 
                VALUES (:username, :password, :nama_lengkap, 'instruktur', 'active', :paraf_data, NOW())
            ");
            
            $result = $stmt->execute([
                'username' => $username,
                'password' => $hashedPassword,
                'nama_lengkap' => $nama_lengkap,
                'paraf_data' => $signature
            ]);
            
            if ($result) {
                $successMessage = 'Akun instruktur berhasil dibuat!';
            } else {
                $errorMessage = 'Gagal menyimpan data: ' . implode(' ', $stmt->errorInfo());
            }
        }
    }
}

// Ambil data instruktur dari database
$stmt = $conn->prepare("
    SELECT id, username, nama_lengkap, status, created_at 
    FROM users 
    WHERE role = 'instruktur' 
    ORDER BY created_at DESC
");
$stmt->execute();
$instructors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data untuk Stat Cards
$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$userPhoto = $stmt->fetch(PDO::FETCH_ASSOC);
$profilePicture = !empty($userPhoto['profile_picture']) && file_exists($userPhoto['profile_picture']) 
                  ? $userPhoto['profile_picture'] 
                  : null;

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan_kegiatan");
$stmt->execute();
$totalReports = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'instruktur' AND status = 'active'");
$stmt->execute();
$totalInstructors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'instruktur' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$newInstructors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Proses hapus instruktur
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];
    
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = :id");
    $stmt->execute(['id' => $deleteId]);
    $user = $stmt->fetch();
    
    if ($user && $user['role'] === 'instruktur') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute(['id' => $deleteId]);
        $successMessage = 'Instruktur berhasil dihapus!';
    }
}

// Proses update status
if (isset($_POST['toggle_status'])) {
    $userId = (int)$_POST['user_id'];
    $newStatus = $_POST['new_status'];
    
    $stmt = $conn->prepare("UPDATE users SET status = :status WHERE id = :id AND role = 'instruktur'");
    $stmt->execute(['status' => $newStatus, 'id' => $userId]);
    $successMessage = 'Status instruktur berhasil diperbarui!';
}

// Ambil data user yang sedang login
$userName = $_SESSION['nama_lengkap'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, user-scalable=no">
    <title>Manajemen Instruktur - Sistem Sosial</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="website icon" type="png" href="icon.png">
    <link rel="stylesheet" href="assets/css/buat-akun.css">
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
            <a href="buat-akun.php" class="nav-item active">
                <i class="fas fa-user-plus"></i>
                <span>Buat Akun</span>
            </a>
            <a href="reports.php" class="nav-item">
                <i class="fas fa-file-alt"></i>
                <span>Laporan Kegiatan</span>
            </a>
            <a href="kelola-admin.php" class="nav-item">
                <i class="fas fa-user-shield"></i>
                <span>Kelola Admin</span>
            </a>
        </div>
        <div class="sidebar-footer">
            <a class="sidebar-user">
                <div class="avatar">
                    <?php 
                    $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = :id");
                    $stmt->execute(['id' => $_SESSION['user_id']]);
                    $userPhotoSidebar = $stmt->fetch(PDO::FETCH_ASSOC);
                    $hasPhotoSidebar = !empty($userPhotoSidebar['profile_picture']) && file_exists($userPhotoSidebar['profile_picture']);
                    ?>
                    <?php if ($hasPhotoSidebar): ?>
                        <img src="<?php echo htmlspecialchars($userPhotoSidebar['profile_picture']); ?>" alt="Profile">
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
                    <span class="current">Manajemen Instruktur</span>
                </div>
                <h1 class="page-title">Manajemen Akun Instruktur</h1>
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
                <p>Hari ini Anda memiliki <strong><?php echo $newInstructors; ?></strong> instruktur baru yang terdaftar. 
                Kelola dan pantau semua akun instruktur panti sosial dengan lebih mudah.</p>
                <button class="readmore-btn" id="readmoreBtn">Lihat Detail →</button>
            </div>
            <div class="banner-illustration">
                <svg width="180" viewBox="0 0 200 160" fill="none">
                    <circle cx="100" cy="80" r="55" fill="rgba(255,255,255,0.08)"/>
                    <rect x="65" y="65" width="70" height="45" rx="10" fill="white" fill-opacity="0.9"/>
                    <path d="M80 82 L120 82 M80 92 L105 92" stroke="#436850" stroke-width="3"/>
                    <circle cx="145" cy="50" r="14" fill="#c4a747" fill-opacity="0.5"/>
                </svg>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-folder-open" style="margin-right: 6px;"></i> Total Laporan Kegiatan</h4>
                    <div class="stat-number"><?php echo number_format($totalReports); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-users" style="margin-right: 6px;"></i> Total Akun Instruktur</h4>
                    <div class="stat-number"><?php echo number_format($totalInstructors); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-chalkboard-user"></i></div>
            </div>
        </div>

        <!-- TWO COLUMN LAYOUT -->
        <div class="two-column-layout">
            <!-- LEFT: Form Buat Akun / Edit Akun -->
            <div class="form-card">
                <div class="form-header">
                    <?php if ($editData): ?>
                        <h2><i class="fas fa-edit" style="margin-right: 10px;"></i> Edit Akun Instruktur</h2>
                        <p>Perbarui data instruktur yang terdaftar</p>
                    <?php else: ?>
                        <h2><i class="fas fa-user-graduate" style="margin-right: 10px;"></i> Buat Akun Baru</h2>
                        <p>Tambahkan akun instruktur baru ke sistem</p>
                    <?php endif; ?>
                </div>

                <?php if ($successMessage): ?>
                    <div class="alert alert-success" id="alertSuccess">
                        <i class="fas fa-check-circle"></i>
                        <span><?php echo htmlspecialchars($successMessage); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($errorMessage): ?>
                    <div class="alert alert-error" id="alertError">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo htmlspecialchars($errorMessage); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($editData): ?>
                    <!-- Form Edit -->
                    <form method="POST" id="editInstructorForm">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="user_id" value="<?php echo $editData['id']; ?>">
                        
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Username</label>
                            <input type="text" name="username" value="<?php echo htmlspecialchars($editData['username']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password <span style="font-size: 0.7rem; color: var(--text-muted);">(Kosongkan jika tidak diubah)</span></label>
                            <input type="password" name="password" placeholder="Masukkan password baru">
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user-circle"></i> Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" value="<?php echo htmlspecialchars($editData['nama_lengkap']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-toggle-on"></i> Status Akun</label>
                            <div class="radio-group">
                                <label class="radio-option">
                                    <input type="radio" name="status" value="active" <?php echo $editData['status'] == 'active' ? 'checked' : ''; ?>>
                                    <span><i class="fas fa-check-circle" style="color: #2e7d32;"></i> Aktif</span>
                                </label>
                                <label class="radio-option">
                                    <input type="radio" name="status" value="inactive" <?php echo $editData['status'] == 'inactive' ? 'checked' : ''; ?>>
                                    <span><i class="fas fa-ban" style="color: #c62828;"></i> Nonaktif</span>
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        
                        <a href="buat-akun.php" class="cancel-btn">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </form>
                <?php else: ?>
                    <!-- Form Create -->
                    <form method="POST" id="createInstructorForm">
                        <input type="hidden" name="action" value="create">
                        <input type="hidden" name="signature_data" id="signatureData" value="">
                        
                        <div class="form-group">
                            <label><i class="fas fa-user"></i> Username</label>
                            <input type="text" name="username" placeholder="Masukkan username" autocomplete="off" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-lock"></i> Password</label>
                            <input type="password" name="password" placeholder="Minimal 6 karakter" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-user-circle"></i> Nama Lengkap</label>
                            <input type="text" name="nama_lengkap" placeholder="Masukkan nama lengkap" autocomplete="off" required>
                        </div>
                        
                        <div class="signature-panel">
                            <div class="signature-label">
                                <label><i class="fas fa-pen-fancy"></i> Paraf Digital</label>
                                <button type="button" class="clear-canvas" id="clearCanvasBtn">
                                    <i class="fas fa-eraser"></i> Clear
                                </button>
                            </div>
                            <!-- CANVAS DENGAN touch-action: none -->
                            <canvas id="signatureCanvas" width="500" height="200" style="width:100%; height:150px;"></canvas>
                            <div class="signature-hint">
                                <i class="fas fa-mouse-pointer"></i> Gunakan mouse atau sentuh untuk menandatangani
                            </div>
                        </div>
                        
                        <button type="submit" class="submit-btn">
                            <i class="fas fa-save"></i> Buat Akun Instruktur
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Tabel Daftar Instruktur -->
            <div class="table-card">
                <div class="table-header">
                    <h2><i class="fas fa-users" style="margin-right: 10px;"></i> Daftar Instruktur</h2>
                    <p>Kelola semua akun instruktur yang terdaftar</p>
                    <div class="stats-badge">
                        <i class="fas fa-chalkboard-user"></i>
                        Total: <?php echo count($instructors); ?> Instruktur
                    </div>
                </div>

                <?php if (empty($instructors)): ?>
                    <div class="empty-table">
                        <i class="fas fa-user-slash"></i>
                        <p>Belum ada instruktur terdaftar</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="instructor-table">
                            <thead>
                                <tr><th>No</th><th>Username</th><th>Nama Lengkap</th><th>Status</th><th>Tanggal Dibuat</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($instructors as $index => $instructor): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><code><?php echo htmlspecialchars($instructor['username']); ?></code></td>
                                        <td><strong><?php echo htmlspecialchars($instructor['nama_lengkap']); ?></strong></td>
                                        <td>
                                            <form method="POST" style="display: inline;" class="status-form">
                                                <input type="hidden" name="toggle_status" value="1">
                                                <input type="hidden" name="user_id" value="<?php echo $instructor['id']; ?>">
                                                <input type="hidden" name="new_status" value="<?php echo $instructor['status'] == 'active' ? 'inactive' : 'active'; ?>">
                                                <button type="submit" class="status-badge <?php echo $instructor['status']; ?>">
                                                    <i class="fas fa-<?php echo $instructor['status'] == 'active' ? 'toggle-on' : 'toggle-off'; ?>"></i>
                                                    <?php echo $instructor['status'] == 'active' ? 'Aktif' : 'Nonaktif'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($instructor['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="buat-akun.php?edit=<?php echo $instructor['id']; ?>" class="action-btn edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast-notification">
    <i class="fas fa-check-circle" style="color: #2BA24C;"></i>
    <span id="toastMessage">Berhasil!</span>
</div>

<script src="assets/js/buat-akun.js"></script>
</body>
</html>