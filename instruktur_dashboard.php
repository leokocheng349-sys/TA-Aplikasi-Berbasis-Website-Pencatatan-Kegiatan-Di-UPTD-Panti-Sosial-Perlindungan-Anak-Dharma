<?php
/**
 * Input Kegiatan - Sistem Manajemen Kegiatan Panti Sosial
 * Earthy Sage Theme - Premium Design
 */

// Pastikan session dimulai di awal
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Ambil data user dari session
$userId = $_SESSION['user_id'];
$userName = $_SESSION['nama_lengkap'] ?? 'Instruktur';
$userRole = $_SESSION['role'] ?? '';

// Jika role bukan instruktur dan bukan admin, redirect
if ($userRole !== 'instruktur' && $userRole !== 'admin') {
    header('Location: login.php');
    exit();
}

// Untuk admin yang menginput atas nama instruktur
if ($userRole === 'admin' && isset($_GET['instruktur_id'])) {
    $userId = (int)$_GET['instruktur_id'];
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE id = :id AND role = 'instruktur'");
    $stmt->execute(['id' => $userId]);
    $instruktur = $stmt->fetch();
    if ($instruktur) {
        $userName = $instruktur['nama_lengkap'];
    }
}

// Ambil data jenis kegiatan untuk dropdown
$stmt = $conn->prepare("SELECT id, nama_kegiatan FROM jenis_kegiatan WHERE status = 'active' ORDER BY nama_kegiatan");
$stmt->execute();
$jenisKegiatan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil filter bulan dari GET atau default bulan ini
$selectedMonth = $_GET['bulan'] ?? date('m');
$selectedYear = $_GET['tahun'] ?? date('Y');

// Data untuk Chart Distribusi Kegiatan Instruktur (Filter berdasarkan bulan)
$stmt = $conn->prepare("
    SELECT jk.nama_kegiatan, COUNT(lk.id) as total 
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    WHERE lk.user_id = :user_id 
    AND jk.id IS NOT NULL
    AND MONTH(lk.tanggal_kegiatan) = :bulan
    AND YEAR(lk.tanggal_kegiatan) = :tahun
    GROUP BY jk.id
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([
    'user_id' => $userId,
    'bulan' => $selectedMonth,
    'tahun' => $selectedYear
]);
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

// Ambil riwayat laporan kegiatan instruktur
$stmt = $conn->prepare("
    SELECT lk.id, lk.nama_kegiatan, jk.nama_kegiatan as jenis_kegiatan_nama, 
           lk.tanggal_kegiatan, lk.volume, lk.created_at
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    WHERE lk.user_id = :user_id
    ORDER BY lk.created_at DESC
    LIMIT 10
");
$stmt->execute(['user_id' => $userId]);
$riwayatKegiatan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Inisialisasi message
$successMessage = '';
$errorMessage = '';

// Proses Simpan Data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save') {
    
    $nama_kegiatan = trim($_POST['nama_kegiatan'] ?? '');
    $jenis_kegiatan_id = (int)($_POST['jenis_kegiatan'] ?? 0);
    $volume = trim($_POST['volume'] ?? '');
    $tanggal_kegiatan = $_POST['tanggal_kegiatan'] ?? '';
    $keterangan = trim($_POST['keterangan'] ?? '');
    
    // Validasi
    $errors = [];
    if (empty($nama_kegiatan)) {
        $errors[] = 'Nama kegiatan wajib diisi';
    }
    if (empty($jenis_kegiatan_id) || $jenis_kegiatan_id <= 0) {
        $errors[] = 'Jenis kegiatan wajib dipilih';
    }
    if (empty($volume)) {
        $errors[] = 'Volume/durasi kegiatan wajib diisi';
    }
    if (empty($tanggal_kegiatan)) {
        $errors[] = 'Tanggal kegiatan wajib diisi';
    }
    if (empty($keterangan)) {
        $errors[] = 'Keterangan wajib diisi';
    }
    
    if (!empty($errors)) {
        $errorMessage = implode('<br>', $errors);
    } else {
        // Proses upload multiple file
        $uploadedFiles = [];
        $uploadErrors = [];
        
        if (isset($_FILES['dokumentasi']) && !empty($_FILES['dokumentasi']['name'][0])) {
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'video/mp4'];
            $uploadDir = 'uploads/';
            
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileCount = count($_FILES['dokumentasi']['name']);
            
            for ($i = 0; $i < $fileCount; $i++) {
                if ($_FILES['dokumentasi']['error'][$i] === UPLOAD_ERR_OK) {
                    $fileType = $_FILES['dokumentasi']['type'][$i];
                    $fileSize = $_FILES['dokumentasi']['size'][$i];
                    $fileTmpName = $_FILES['dokumentasi']['tmp_name'][$i];
                    
                    if (in_array($fileType, $allowedTypes)) {
                        if ($fileSize <= 10 * 1024 * 1024) {
                            $fileExtension = pathinfo($_FILES['dokumentasi']['name'][$i], PATHINFO_EXTENSION);
                            $fileName = time() . '_' . uniqid() . '_' . $i . '.' . $fileExtension;
                            $uploadPath = $uploadDir . $fileName;
                            
                            if (move_uploaded_file($fileTmpName, $uploadPath)) {
                                $uploadedFiles[] = $fileName;
                            } else {
                                $uploadErrors[] = "Gagal mengupload file: " . $_FILES['dokumentasi']['name'][$i];
                            }
                        } else {
                            $uploadErrors[] = "File " . $_FILES['dokumentasi']['name'][$i] . " melebihi batas 10MB";
                        }
                    } else {
                        $uploadErrors[] = "Format file " . $_FILES['dokumentasi']['name'][$i] . " tidak didukung! Gunakan JPG, PNG, atau MP4";
                    }
                }
            }
        }
        
        if (!empty($uploadErrors)) {
            $errorMessage = implode('<br>', $uploadErrors);
        } else {
            $dokumentasi_path = !empty($uploadedFiles) ? json_encode($uploadedFiles) : null;
            
            $stmt = $conn->prepare("
                INSERT INTO laporan_kegiatan (user_id, jenis_kegiatan_id, nama_kegiatan, volume, tanggal_kegiatan, keterangan, dokumentasi_path, status, created_at) 
                VALUES (:user_id, :jenis_kegiatan_id, :nama_kegiatan, :volume, :tanggal_kegiatan, :keterangan, :dokumentasi_path, 'pending', NOW())
            ");
            
            $result = $stmt->execute([
                'user_id' => $userId,
                'jenis_kegiatan_id' => $jenis_kegiatan_id,
                'nama_kegiatan' => $nama_kegiatan,
                'volume' => $volume,
                'tanggal_kegiatan' => $tanggal_kegiatan,
                'keterangan' => $keterangan,
                'dokumentasi_path' => $dokumentasi_path
            ]);
            
            if ($result) {
                $_SESSION['flash_success'] = 'Kegiatan berhasil dilaporkan!';
                header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
                exit();
            } else {
                $errorMessage = 'Gagal menyimpan data!';
            }
        }
    }
}

// Cek flash message dari session
if (isset($_SESSION['flash_success'])) {
    $successMessage = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

if (isset($_GET['success'])) {
    $successMessage = 'Kegiatan berhasil dilaporkan!';
}

// Data untuk Welcome Banner
$stmt = $conn->prepare("
    SELECT COUNT(*) as total 
    FROM laporan_kegiatan 
    WHERE user_id = :user_id AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())
");
$stmt->execute(['user_id' => $userId]);
$totalLaporanBulanIni = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$currentMonth = date('F, Y');
$filterFrom = date('d.m.y', strtotime('-30 days'));
$filterTo = date('d.m.y');

// Data untuk dropdown bulan
$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahunList = range(date('Y') - 2, date('Y'));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Input Kegiatan | Sistem Manajemen Kegiatan Panti Sosial</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="website icon" type="png" href="icon.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="assets/css/instruktur-dashboard.css">
</head>
<body>
<div class="dashboard">
    <!-- MAIN CONTENT -->
    <div class="main-content">
        <!-- Top Navbar -->
        <div class="top-nav">
            <div>
                <div class="breadcrumb">
                    <span class="current">Input Kegiatan</span>
                </div>
                <h1 class="page-title">Input Kegiatan</h1>
            </div>
            <div class="user-area">
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
                <span class="user-name"><?php echo htmlspecialchars($userName); ?></span>
                <div class="avatar">
                    <span><?php echo substr($userName, 0, 2); ?></span>
                    <div class="online-dot"></div>
                </div>
            </div>
        </div>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2>Halo, <?php echo htmlspecialchars($userName); ?>!</h2>
                <p>Silakan catat dan laporkan kegiatan pembinaan yang telah Anda laksanakan hari ini.<br>
                <strong>Total laporan Anda bulan ini: <?php echo $totalLaporanBulanIni; ?> kegiatan</strong></p>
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

        <!-- Form Card -->
        <div class="form-card">
            <div class="form-header">
                <h2><i class="fas fa-clipboard-list"></i> Form Catat Kegiatan Baru</h2>
                <p>Isi data kegiatan pembinaan dengan lengkap dan akurat</p>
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

            <form method="POST" enctype="multipart/form-data" id="kegiatanForm">
                <input type="hidden" name="action" value="save">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-tag"></i> Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" placeholder="Masukkan nama kegiatan" autocomplete="off" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-category"></i> Jenis Kegiatan</label>
                        <select name="jenis_kegiatan" required>
                            <option value="">Pilih Jenis Kegiatan</option>
                            <?php foreach ($jenisKegiatan as $jk): ?>
                                <option value="<?php echo $jk['id']; ?>"><?php echo htmlspecialchars($jk['nama_kegiatan']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Nama Instruktur</label>
                        <input type="text" value="<?php echo htmlspecialchars($userName); ?>" disabled>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-half"></i> Volume (Durasi Kegiatan)</label>
                        <input type="number" name="volume" placeholder="Contoh: 25" autocomplete="off" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Tanggal Kegiatan</label>
                        <input type="date" name="tanggal_kegiatan" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-align-left"></i> Keterangan</label>
                        <textarea name="keterangan" rows="4" placeholder="Tuliskan rangkuman kegiatan yang telah dilaksanakan..." required></textarea>
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-camera"></i> Dokumentasi (Foto/Video)</label>
                        <div class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <p>Klik atau drag & drop file di sini</p>
                            <p class="file-info">Format: JPG, JPEG, PNG, MP4 (Max 10MB per file)</p>
                        </div>
                        <input type="file" name="dokumentasi[]" id="fileInput" accept="image/jpeg,image/jpg,image/png,video/mp4" multiple>
                        <div class="preview-container" id="previewContainer"></div>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="reset" class="btn-reset" id="resetBtn">
                        <i class="fas fa-undo-alt"></i> Reset
                    </button>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Simpan Laporan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- RIGHT SIDEBAR -->
    <aside class="right-sidebar">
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
                    <option>From: <?php echo $filterFrom; ?></option>
                </select>
                <select class="filter-select" id="toDate">
                    <option>To: <?php echo $filterTo; ?></option>
                </select>
            </div>
            <div id="calendarGrid" class="calendar-grid"></div>
        </div>

        <!-- Filter Bulan untuk Chart -->
        <div class="filter-bulan">
            <form method="GET" action="" id="filterBulanForm">
                <div class="filter-group">
                    <label>Bulan</label>
                    <select name="bulan" id="bulanSelect">
                        <?php foreach ($bulanList as $key => $nama): ?>
                            <option value="<?php echo $key; ?>" <?php echo $selectedMonth == $key ? 'selected' : ''; ?>>
                                <?php echo $nama; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Tahun</label>
                    <select name="tahun" id="tahunSelect">
                        <?php foreach ($tahunList as $tahun): ?>
                            <option value="<?php echo $tahun; ?>" <?php echo $selectedYear == $tahun ? 'selected' : ''; ?>>
                                <?php echo $tahun; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit">Filter</button>
            </form>
        </div>

        <!-- Chart Card -->
        <div class="chart-card">
            <div class="chart-title">
                <i class="fas fa-chart-bar" style="margin-right: 8px; color: #436850;"></i>
                Distribusi Kegiatan Saya - <?php echo $bulanList[$selectedMonth] . ' ' . $selectedYear; ?>
            </div>
            <canvas id="activityChart"></canvas>
        </div>

        <!-- Riwayat Card -->
        <div class="riwayat-card">
            <div class="riwayat-title">
                <span>
                    <i class="fas fa-history" style="margin-right: 8px; color: #436850;"></i>
                    Riwayat Laporan Terakhir
                </span>
                <span class="riwayat-badge">
                    <?php echo count($riwayatKegiatan); ?> laporan
                </span>
            </div>
            
            <div class="riwayat-table-wrapper">
                <?php if (empty($riwayatKegiatan)): ?>
                    <div style="text-align: center; padding: 40px; color: var(--text-muted);">
                        <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 10px; display: block;"></i>
                        Belum ada riwayat kegiatan
                    </div>
                <?php else: ?>
                    <table class="riwayat-table">
                        <thead>
                            <tr>
                                <th>Kegiatan</th>
                                <th>Tanggal</th>
                                <th>Volume</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($riwayatKegiatan as $riwayat): ?>
                                <tr>
                                    <td>
                                        <div class="kegiatan-nama">
                                            <?php echo htmlspecialchars($riwayat['nama_kegiatan']); ?>
                                        </div>
                                        <span class="kegiatan-jenis">
                                            <?php echo htmlspecialchars($riwayat['jenis_kegiatan_nama']); ?>
                                        </span>
                                    </td>
                                    <td class="tanggal">
                                        <?php echo date('d/m/Y', strtotime($riwayat['tanggal_kegiatan'])); ?>
                                    </td>
                                    <td class="volume">
                                        <?php echo htmlspecialchars($riwayat['volume']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <?php if (count($riwayatKegiatan) > 4): ?>
            <div class="scroll-info">
                <i class="fas fa-arrow-down"></i> 
                Scroll ke bawah untuk <?php echo (count($riwayatKegiatan) - 4); ?> laporan lainnya
            </div>
            <?php endif; ?>
        </div>
    </aside>
</div>

<!-- ============================================ -->
<!-- MODAL PREVIEW - DYNAMIC SIZING WITH ASPECT RATIO -->
<!-- ============================================ -->
<div class="preview-modal" id="previewModal">
    <div class="preview-modal-overlay" id="previewModalOverlay"></div>
    <div class="preview-modal-content" id="previewModalContent">
        <div class="preview-modal-header">
            <div class="preview-modal-title" id="previewModalTitle">Pratinjau File</div>
            <button class="preview-modal-close" id="previewModalClose">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="preview-modal-body" id="previewModalBody">
            <!-- Konten akan diisi oleh JavaScript -->
            <div class="preview-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat pratinjau...</p>
            </div>
        </div>
        <div class="preview-modal-footer">
            <div class="preview-modal-info" id="previewModalInfo">
                <span id="fileInfoName">Nama file</span>
                <span class="separator">|</span>
                <span id="fileInfoSize">0 KB</span>
                <span class="separator">|</span>
                <span id="fileInfoResolution">0x0</span>
            </div>
            <button class="preview-modal-btn-close" id="previewModalBtnClose">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast-notification">
    <i class="fas fa-check-circle" style="color: #2BA24C;"></i>
    <span id="toastMessage">Berhasil logout!</span>
</div>

<script>
    // Pass PHP data to JavaScript
    window.chartLabels = <?php echo json_encode($chartLabels); ?>;
    window.chartData = <?php echo json_encode($chartData); ?>;
    window.successMessage = '<?php echo $successMessage; ?>';
</script>
<script src="assets/js/instruktur-dashboard.js"></script>
</body>
</html>