<?php
session_start();
require_once 'config/database.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Ambil data dari database
// Ambil foto profil admin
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

// Total Akun Instruktur
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'instruktur' AND status = 'active'");
$stmt->execute();
$totalInstructors = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total Akun Admin
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM users WHERE role = 'admin' AND status = 'active'");
$stmt->execute();
$totalAdmins = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ambil filter bulan dari GET atau default bulan ini
$selectedMonth = $_GET['bulan'] ?? date('m');
$selectedYear = $_GET['tahun'] ?? date('Y');

// Data untuk Chart Distribusi Kegiatan berdasarkan jenis kegiatan (DENGAN FILTER BULAN)
$stmt = $conn->prepare("
    SELECT jk.nama_kegiatan, COUNT(lk.id) as total 
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    WHERE jk.id IS NOT NULL
    AND MONTH(lk.tanggal_kegiatan) = :bulan
    AND YEAR(lk.tanggal_kegiatan) = :tahun
    GROUP BY jk.id
    ORDER BY total DESC
    LIMIT 5
");
$stmt->execute([
    'bulan' => $selectedMonth,
    'tahun' => $selectedYear
]);
$chartDataResult = $stmt->fetchAll(PDO::FETCH_ASSOC);

$chartLabels = [];
$chartData = [];
foreach ($chartDataResult as $row) {
    $chartLabels[] = $row['nama_kegiatan'];
    $chartData[] = $row['total'];
}

// Jika tidak ada data chart, berikan data default
if (empty($chartLabels)) {
    $chartLabels = ['Pelatihan', 'Konseling', 'Kunjungan'];
    $chartData = [0, 0, 0];
}

// Ambil data user yang sedang login
$userName = $_SESSION['nama_lengkap'];

// Data untuk dropdown bulan
$bulanList = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahunList = range(date('Y') - 2, date('Y'));

// Ambil data untuk filter tanggal
try {
    $stmt = $conn->prepare("
        SELECT DISTINCT DATE_FORMAT(tanggal_kegiatan, '%d.%m.%y') as tgl 
        FROM laporan_kegiatan 
        WHERE tanggal_kegiatan IS NOT NULL
        ORDER BY tanggal_kegiatan DESC 
        LIMIT 10
    ");
    $stmt->execute();
    $dateOptions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($dateOptions)) {
        $filterFrom = end($dateOptions)['tgl'];
        $filterTo = $dateOptions[0]['tgl'];
    } else {
        $filterFrom = date('d.m.y', strtotime('-30 days'));
        $filterTo = date('d.m.y');
    }
} catch (PDOException $e) {
    $filterFrom = date('d.m.y', strtotime('-30 days'));
    $filterTo = date('d.m.y');
}

// Kegiatan Terbaru (join dengan jenis_kegiatan dan users)
$stmt = $conn->prepare("
    SELECT lk.nama_kegiatan, lk.tanggal_kegiatan, jk.nama_kegiatan as jenis_kegiatan_nama, u.nama_lengkap 
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    LEFT JOIN users u ON lk.user_id = u.id
    ORDER BY lk.created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recentActivities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Dashboard Admin | Sistem Manajemen Kegiatan Panti Sosial</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="website icon" type="png" href="icon.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="assets/css/dashboard.css">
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
            <a href="index.php" class="nav-item active">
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
            <a href="kelola-admin.php" class="nav-item">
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
            <h1 class="page-title">Dashboard Admin</h1>
            <div class="user-area">
                <button class="logout-btn" id="logoutBtn"><i class="fas fa-sign-out-alt"></i> Logout</button>
                <span class="user-name"><?php echo htmlspecialchars($userName); ?></span>
                <!-- ELEMEN PROFILE PICTURE DI MAIN CONTENT TELAH DIHAPUS -->
            </div>
        </div>

        <!-- Banner Welcome -->
        <div class="welcome-banner">
            <div class="welcome-text">
                <h2>Selamat Datang, <?php echo htmlspecialchars($userName); ?></h2>
                <p>Hari ini Anda memiliki <strong><?php echo $totalReports; ?></strong> total laporan kegiatan yang perlu dikelola. 
                Pantau dan kelola semua kegiatan panti sosial dengan lebih mudah.</p>
                <button class="readmore-btn" id="readmoreBtn">Lihat Detail →</button>
            </div>
            <div class="banner-illustration">
                <svg width="180" viewBox="0 0 200 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="100" cy="80" r="55" fill="rgba(255,255,255,0.08)"/>
                    <rect x="65" y="65" width="70" height="45" rx="10" fill="white" fill-opacity="0.9"/>
                    <path d="M80 82 L120 82 M80 92 L105 92" stroke="#436850" stroke-width="3" stroke-linecap="round"/>
                    <circle cx="145" cy="50" r="14" fill="#c4a747" fill-opacity="0.5"/>
                    <path d="M145 44 L145 56 M139 50 L151 50" stroke="white" stroke-width="2"/>
                </svg>
            </div>
        </div>

        <!-- Stat Cards -->
        <div class="stats-grid">
            <a href="reports.php" class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-folder-open" style="margin-right: 6px;"></i> Total Laporan Kegiatan</h4>
                    <div class="stat-number"><?php echo number_format($totalReports); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
            </a>
            <a href="buat-akun.php" class="stat-card">
                <div class="stat-info">
                    <h4><i class="fas fa-users" style="margin-right: 6px;"></i> Total Akun Instruktur</h4>
                    <div class="stat-number"><?php echo number_format($totalInstructors); ?></div>
                </div>
                <div class="stat-icon"><i class="fas fa-chalkboard-user"></i></div>
            </a>
        </div>

        <!-- Distribusi Kegiatan dengan Filter Bulan & Tahun - Di kiri bawah -->
        <div class="distribution-section">
            <div class="distribution-header">
                <div class="distribution-title">
                    <i class="fas fa-chart-bar" style="margin-right: 10px; color: #436850;"></i>
                    Distribusi Kegiatan
                </div>
                <!-- Filter Bulan dan Tahun -->
                <form method="GET" action="" class="distribution-filter-form" id="filterBulanForm">
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-alt"></i> Bulan</label>
                        <select name="bulan" id="bulanSelect">
                            <?php foreach ($bulanList as $key => $nama): ?>
                                <option value="<?php echo $key; ?>" <?php echo $selectedMonth == $key ? 'selected' : ''; ?>>
                                    <?php echo $nama; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label><i class="fas fa-calendar-week"></i> Tahun</label>
                        <select name="tahun" id="tahunSelect">
                            <?php foreach ($tahunList as $tahun): ?>
                                <option value="<?php echo $tahun; ?>" <?php echo $selectedYear == $tahun ? 'selected' : ''; ?>>
                                    <?php echo $tahun; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-chart-line"></i> Tampilkan
                    </button>
                </form>
            </div>
            <div class="chart-card distribution-chart">
                <div class="chart-title">
                    Distribusi Kegiatan - <?php echo $bulanList[$selectedMonth] . ' ' . $selectedYear; ?>
                </div>
                <canvas id="activityBarChart" width="400" height="250" style="max-width:100%; height:auto;"></canvas>
            </div>
        </div>
    </main>

    <!-- RIGHT SIDEBAR (Kalender + Kegiatan Terbaru Compact) -->
    <aside class="right-sidebar">
        <!-- Kalender Widget - Proporsional -->
        <div class="calendar-widget">
            <div class="calendar-header">
                <div class="month-year" id="currentMonthYear"><?php echo date('F, Y'); ?></div>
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

        <!-- Kegiatan Terbaru - Compact di bawah Kalender -->
        <div class="recent-activities-widget">
            <div class="recent-header">
                <div class="recent-title">
                    <i class="fas fa-clock" style="margin-right: 8px; color: #436850;"></i>
                    Kegiatan Terbaru
                </div>
                <a href="reports.php" class="view-all-link-small">Lihat semua →</a>
            </div>
            <?php if (empty($recentActivities)): ?>
                <div class="empty-state-compact">
                    <i class="fas fa-calendar-alt"></i>
                    <p>Belum ada kegiatan</p>
                </div>
            <?php else: ?>
                <div class="recent-table-wrapper">
                    <table class="recent-table-compact">
                        <thead>
                            <tr>
                                <th>Nama Kegiatan</th>
                                <th>Tanggal</th>
                                <th>Jenis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentActivities as $activity): ?>
                                <tr>
                                    <td class="activity-name" title="<?php echo htmlspecialchars($activity['nama_kegiatan']); ?>">
                                        <?php echo htmlspecialchars($activity['nama_kegiatan']); ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($activity['tanggal_kegiatan'])); ?></td>
                                    <td><?php echo htmlspecialchars($activity['jenis_kegiatan_nama'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </aside>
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
    window.filterFrom = '<?php echo $filterFrom; ?>';
    window.filterTo = '<?php echo $filterTo; ?>';
    window.selectedMonth = '<?php echo $selectedMonth; ?>';
    window.selectedYear = '<?php echo $selectedYear; ?>';
    window.bulanList = <?php echo json_encode($bulanList); ?>;
    window.tahunList = <?php echo json_encode($tahunList); ?>;
</script>
<script src="assets/js/dashboard.js"></script>
</body>
</html>