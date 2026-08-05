<?php
/**
 * Laporan Kegiatan - Sistem Manajemen Kegiatan Panti Sosial
 * Dengan Fitur Recycle Bin Modal
 */

session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// ============================================
// AMBIL DATA USER & STATISTIK
// ============================================
$userName = $_SESSION['nama_lengkap'];

$stmt = $conn->prepare("SELECT profile_picture FROM users WHERE id = :id");
$stmt->execute(['id' => $_SESSION['user_id']]);
$userPhoto = $stmt->fetch(PDO::FETCH_ASSOC);
$profilePicture = !empty($userPhoto['profile_picture']) && file_exists($userPhoto['profile_picture']) 
                  ? $userPhoto['profile_picture'] 
                  : null;

// Total laporan (aktif, tidak di trash)
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan_kegiatan WHERE deleted_at IS NULL");
$stmt->execute();
$totalLaporan = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total di Recycle Bin
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan_kegiatan WHERE deleted_at IS NOT NULL");
$stmt->execute();
$trashCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total instruktur aktif
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'instruktur' AND status = 'active'");
$stmt->execute();
$totalInstruktur = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Laporan baru (7 hari terakhir, tidak di trash)
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM laporan_kegiatan WHERE deleted_at IS NULL AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute();
$laporanBaru = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ============================================
// DATA UNTUK FILTER DROPDOWN
// ============================================
$stmt = $conn->prepare("SELECT id, nama_kegiatan FROM jenis_kegiatan WHERE status = 'active' ORDER BY nama_kegiatan");
$stmt->execute();
$jenisKegiatan = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $conn->prepare("SELECT id, nama_lengkap FROM users WHERE role = 'instruktur' AND status = 'active' ORDER BY nama_lengkap");
$stmt->execute();
$instrukturList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fallback data
if (empty($jenisKegiatan)) {
    $jenisKegiatan = [
        ['id' => 1, 'nama_kegiatan' => 'Pelatihan'],
        ['id' => 2, 'nama_kegiatan' => 'Konseling'],
        ['id' => 3, 'nama_kegiatan' => 'Kunjungan'],
    ];
}
if (empty($instrukturList)) {
    $instrukturList = [
        ['id' => 1, 'nama_lengkap' => 'Budi Santoso'],
        ['id' => 2, 'nama_lengkap' => 'Siti Nurhaliza'],
        ['id' => 3, 'nama_lengkap' => 'Ahmad Fauzi'],
    ];
}

// ============================================
// FILTER DATA
// ============================================
$filterTanggal = $_GET['tanggal'] ?? '';
$filterJenis = $_GET['jenis_kegiatan'] ?? '';
$filterInstrukturId = $_GET['instruktur_id'] ?? '';

// Query laporan dengan filter (hanya data aktif)
$sql = "
    SELECT 
        lk.id, 
        lk.nama_kegiatan, 
        jk.nama_kegiatan as jenis_kegiatan_nama,
        u.nama_lengkap as instruktur_nama,
        lk.tanggal_kegiatan,
        lk.volume,
        lk.keterangan,
        lk.paraf_data,
        lk.dokumentasi_path,
        lk.status
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    LEFT JOIN users u ON lk.user_id = u.id
    WHERE lk.deleted_at IS NULL
";

$params = [];

if ($filterTanggal) {
    $sql .= " AND DATE(lk.tanggal_kegiatan) = :tanggal";
    $params['tanggal'] = $filterTanggal;
}
if ($filterJenis) {
    $sql .= " AND jk.nama_kegiatan = :jenis";
    $params['jenis'] = $filterJenis;
}
if ($filterInstrukturId) {
    $sql .= " AND u.id = :instruktur_id";
    $params['instruktur_id'] = $filterInstrukturId;
}

$sql .= " ORDER BY lk.tanggal_kegiatan DESC, lk.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$laporanKegiatan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================================
// CEK PARAMETER SUCCESS (untuk toast)
// ============================================
$successMessage = '';
if (isset($_GET['moved_to_trash'])) {
    $successMessage = 'Laporan berhasil dipindahkan ke Recycle Bin!';
} elseif (isset($_GET['restored'])) {
    $successMessage = 'Laporan berhasil dipulihkan!';
} elseif (isset($_GET['restored_all'])) {
    $successMessage = 'Semua laporan berhasil dipulihkan!';
} elseif (isset($_GET['permanently_deleted'])) {
    $successMessage = 'Laporan berhasil dihapus permanen!';
} elseif (isset($_GET['trash_emptied'])) {
    $successMessage = 'Recycle Bin berhasil dikosongkan!';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Laporan Kegiatan | Sistem Manajemen Kegiatan</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="website icon" type="png" href="icon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/css/reports.css">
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
            <a href="reports.php" class="nav-item active">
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
                        <img src="<?php echo htmlspecialchars($userPhotoSidebar['profile_picture']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover; border-radius: 50%;">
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
                    <span class="current">Laporan Kegiatan</span>
                </div>
                <h1 class="page-title">Laporan Kegiatan</h1>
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
                <p>Hari ini Anda memiliki <strong><?php echo $laporanBaru; ?></strong> laporan kegiatan baru. 
                Pantau dan kelola semua laporan kegiatan panti sosial dengan lebih mudah.</p>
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
                    <h4><i class="fas fa-folder-open"></i> Total Laporan Kegiatan</h4>
                    <div class="stat-number"><?php echo number_format($totalLaporan); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-users"></i> Total Akun Instruktur</h4>
                    <div class="stat-number"><?php echo number_format($totalInstruktur); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-chalkboard-user"></i></div>
            </div>
        </div>

        <!-- Filter Panel -->
        <div class="filter-card">
            <form method="GET" action="" id="filterForm">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label><i class="fas fa-calendar"></i> Tanggal</label>
                        <input type="date" name="tanggal" value="<?php echo htmlspecialchars($filterTanggal); ?>" id="filterTanggal">
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-tag"></i> Jenis Kegiatan</label>
                        <select name="jenis_kegiatan" id="filterJenis">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenisKegiatan as $jk): ?>
                                <option value="<?php echo htmlspecialchars($jk['nama_kegiatan']); ?>" <?php echo $filterJenis == $jk['nama_kegiatan'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($jk['nama_kegiatan']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-chalkboard-user"></i> Instruktur</label>
                        <select name="instruktur_id" id="filterInstruktur">
                            <option value="">Semua Instruktur</option>
                            <?php foreach ($instrukturList as $inst): ?>
                                <option value="<?php echo $inst['id']; ?>" <?php echo ($filterInstrukturId == $inst['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($inst['nama_lengkap']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-actions">
                        <a href="reports.php" class="btn-reset"><i class="fas fa-undo-alt"></i> Reset</a>
                        <button type="submit" class="btn-apply"><i class="fas fa-search"></i> Terapkan Filter</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- ========================================================= -->
        <!-- TABLE CARD                                                 -->
        <!-- ========================================================= -->
        <div class="table-card">
            <!-- HEADER -->
            <div class="table-header">
                <div>
                    <div class="section-title">
                        <i class="fas fa-file-alt" style="margin-right: 10px; color: var(--purple-dark);"></i> 
                        Daftar Laporan Kegiatan
                    </div>
                    <div class="section-subtitle">Data laporan dari form kegiatan instruktur</div>
                </div>
                <!-- HEADER - Action Buttons -->
<div class="action-buttons">
    <button class="btn-export" id="exportBtn">
        <i class="fas fa-file-pdf"></i> Ekspor Laporan (PDF)
    </button>
    <button class="btn-trash" onclick="openRecycleBinModal()">
        <i class="fas fa-trash-alt"></i> Sampah
    </button>
</div>
            </div>

            <?php if ($successMessage): ?>
                <div class="alert-success" style="margin: 0 28px 20px 28px;">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $successMessage; ?></span>
                </div>
            <?php endif; ?>

            <?php if (empty($laporanKegiatan)): ?>
                <div class="empty-table">
                    <i class="fas fa-folder-open"></i>
                    <p>Tidak ada data laporan</p>
                </div>
            <?php else: ?>
                <div class="table-scroll-wrapper">
                    <table class="laporan-table">
                        <thead>
                            <tr>
                                <th style="min-width: 50px;">No</th>
                                <th style="min-width: 180px;">Nama Kegiatan</th>
                                <th style="min-width: 140px;">Jenis Kegiatan</th>
                                <th style="min-width: 140px;">Instruktur</th>
                                <th style="min-width: 110px;">Tanggal</th>
                                <th style="min-width: 70px;">Volume</th>
                                <th style="min-width: 160px;">Dokumentasi</th>
                                <th style="min-width: 60px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($laporanKegiatan as $index => $laporan): ?>
                                <?php 
                                    $dokumentasiPath = $laporan['dokumentasi_path'];
                                    $allFiles = [];
                                    $hasDocument = false;
                                    
                                    if (!empty($dokumentasiPath)) {
                                        $decoded = json_decode($dokumentasiPath, true);
                                        if (is_array($decoded) && !empty($decoded)) {
                                            $allFiles = $decoded;
                                            $hasDocument = true;
                                        } elseif (is_string($dokumentasiPath) && !empty($dokumentasiPath)) {
                                            $allFiles = [$dokumentasiPath];
                                            $hasDocument = true;
                                        }
                                    }
                                    
                                    $fileCount = count($allFiles);
                                    $jsonFiles = htmlspecialchars(json_encode($allFiles), ENT_QUOTES, 'UTF-8');
                                    $kegiatanNama = htmlspecialchars($laporan['nama_kegiatan'], ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($laporan['nama_kegiatan']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($laporan['jenis_kegiatan_nama'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['instruktur_nama'] ?? '-'); ?></td>
                                    <td><?php echo date('d M Y', strtotime($laporan['tanggal_kegiatan'])); ?></td>
                                    <td><?php echo htmlspecialchars($laporan['volume']); ?></td>
                                    <td>
                                        <?php if ($hasDocument && $fileCount > 0): ?>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div class="doc-badge" onclick="openMultiFileModal(<?php echo $jsonFiles; ?>, '<?php echo $kegiatanNama; ?>')">
                                                    <i class="fas fa-<?php echo $fileCount == 1 ? 'file-image' : 'layers'; ?>"></i>
                                                    <?php echo $fileCount; ?> file
                                                    <?php if ($fileCount > 1): ?>
                                                        <i class="fas fa-chevron-right arrow-icon"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($fileCount == 1): ?>
                                                    <button class="doc-open-btn" onclick="openMultiFileModal(<?php echo $jsonFiles; ?>, '<?php echo $kegiatanNama; ?>')">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="doc-empty">
                                                <i class="fas fa-image"></i> Tidak ada
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="action-btn" onclick="softDeleteReport(<?php echo $laporan['id']; ?>)" title="Pindahkan ke Recycle Bin">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- ============================================ -->
<!-- MODAL RECYCLE BIN                            -->
<!-- ============================================ -->
<div id="recycleBinModal" class="modal-overlay">
    <div class="modal-container modal-recycle">
        <div class="modal-header">
            <div>
                <h3><i class="fas fa-trash-alt" style="color: #f57c00; margin-right: 10px;"></i> Recycle Bin</h3>
                <p id="recycleSubtitle">Data laporan yang telah dihapus sementara</p>
            </div>
            <div class="modal-close" onclick="closeRecycleBinModal()">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <div class="modal-body">
            <!-- Loading State -->
            <div id="recycleLoading" class="recycle-loading">
                <i class="fas fa-spinner fa-spin"></i>
                <p>Memuat data...</p>
            </div>

            <!-- Empty State -->
            <div id="recycleEmpty" class="recycle-empty" style="display: none;">
                <div class="empty-trash-icon"><i class="fas fa-trash-alt"></i></div>
                <p><strong>Recycle Bin kosong</strong></p>
                <small style="color: var(--text-muted);">Tidak ada data yang dihapus</small>
            </div>

            <!-- Data Table -->
            <div id="recycleContent" style="display: none;">
                <div class="recycle-actions-top">
                    <button class="btn-restore-all" id="restoreAllFromModal">
                        <i class="fas fa-undo"></i> Pulihkan Semua
                    </button>
                    <button class="btn-empty-trash" id="emptyTrashFromModal">
                        <i class="fas fa-trash-alt"></i> Kosongkan Sampah
                    </button>
                    <span class="recycle-count" id="recycleCount">0 item</span>
                </div>
                <div class="table-scroll-wrapper" style="padding: 0;">
                    <table class="recycle-table">
                        <thead>
                            <tr>
                                <th style="min-width: 40px;">No</th>
                                <th style="min-width: 160px;">Nama Kegiatan</th>
                                <th style="min-width: 120px;">Jenis</th>
                                <th style="min-width: 120px;">Instruktur</th>
                                <th style="min-width: 100px;">Tanggal</th>
                                <th style="min-width: 60px;">Vol</th>
                                <th style="min-width: 130px;">Dihapus Pada</th>
                                <th style="min-width: 100px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="recycleTableBody">
                            <!-- Data akan dimuat via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-outline" onclick="closeRecycleBinModal()">
                <i class="fas fa-times"></i> Tutup
            </button>
            <button class="btn-solid" onclick="refreshRecycleBin()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
    </div>
</div>

<!-- MODAL MULTI-FILE DOKUMENTASI VIEWER -->
<div id="docModal" class="modal-overlay">
    <div class="modal-container">
        <div class="modal-header">
            <div>
                <h3 id="modalTitle">Dokumentasi Kegiatan</h3>
                <p id="modalSubtitle">Loading...</p>
            </div>
            <div class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </div>
        </div>
        <div class="modal-body">
            <div id="singleFileView" style="display: none;">
                <div class="preview-area">
                    <img id="singlePreviewImage" src="" alt="Preview dokumentasi">
                </div>
            </div>
            <div id="multiFileView" style="display: none;">
                <div class="preview-area" id="multiPreviewArea">
                    <img id="multiPreviewImage" src="" alt="Preview" style="max-width: 100%; max-height: 350px; object-fit: contain;">
                </div>
                <div class="file-list" id="fileListContainer"></div>
            </div>
        </div>
        <div class="modal-footer">
            <a id="downloadAllBtn" class="btn-solid" style="display: none;">
                <i class="fas fa-download"></i> Unduh Semua (ZIP)
            </a>
            <a id="singleDownloadBtn" class="btn-solid" download style="display: none;">
                <i class="fas fa-download"></i> Unduh Berkas
            </a>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div id="toast" class="toast-notification">
    <i class="fas fa-check-circle"></i>
    <span id="toastMessage">Berhasil!</span>
</div>

<script src="assets/js/reports.js"></script>
</body>
</html>