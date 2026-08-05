<?php
/**
 * Ekspor PDF - Laporan Kegiatan Panti Sosial
 * Earthy Sage Theme - Premium Export
 */

session_start();
require_once 'config/database.php';

// ==================== KONFIGURASI LOGO ====================
$logoPath = 'icon.png';
$logoBase64 = '';

// Cek file di beberapa lokasi
$possiblePaths = [
    __DIR__ . '/icon.png',
    __DIR__ . '/assets/images/icon.png',
    __DIR__ . '/uploads/icon.png',
    __DIR__ . '/images/icon.png'
];

foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        $logoPath = $path;
        break;
    }
}

// Jika file ditemukan, konversi ke base64
if (file_exists($logoPath)) {
    $imageData = file_get_contents($logoPath);
    $imageType = pathinfo($logoPath, PATHINFO_EXTENSION);
    $logoBase64 = 'data:image/' . $imageType . ';base64,' . base64_encode($imageData);
} else {
    // Fallback: logo default SVG
    $logoBase64 = 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'80\' height=\'80\' viewBox=\'0 0 100 100\'%3E%3Crect width=\'100\' height=\'100\' rx=\'50\' fill=\'%23436850\'/%3E%3Ctext x=\'50\' y=\'55\' text-anchor=\'middle\' fill=\'white\' font-size=\'18\' font-weight=\'bold\' dy=\'.3em\'%3EPSPA%3C/text%3E%3C/svg%3E';
}

// Load DomPDF
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Cek apakah user sudah login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// ==================== AMBIL PARAMETER FILTER ====================
$filterTanggal = $_GET['tanggal'] ?? '';
$filterJenis = $_GET['jenis_kegiatan'] ?? '';
$filterInstrukturId = $_GET['instruktur_id'] ?? '';
$filterInstrukturNama = $_GET['instruktur_nama'] ?? '';

// Data untuk header laporan
$judulFilter = [];
if ($filterTanggal) $judulFilter[] = "Tanggal: " . date('d/m/Y', strtotime($filterTanggal));
if ($filterJenis) $judulFilter[] = "Jenis: " . htmlspecialchars($filterJenis);
if ($filterInstrukturNama) $judulFilter[] = "Instruktur: " . htmlspecialchars($filterInstrukturNama);
if ($filterInstrukturId) {
    $stmt = $conn->prepare("SELECT nama_lengkap FROM users WHERE id = :id AND role = 'instruktur'");
    $stmt->execute(['id' => $filterInstrukturId]);
    $inst = $stmt->fetch();
    if ($inst) $judulFilter[] = "Instruktur: " . htmlspecialchars($inst['nama_lengkap']);
}
if (empty($judulFilter)) $judulFilter[] = "Semua Data";

// ==================== QUERY DATA LAPORAN ====================
$sql = "
    SELECT 
        lk.id, 
        lk.nama_kegiatan, 
        jk.nama_kegiatan as jenis_kegiatan_nama,
        u.nama_lengkap as instruktur_nama,
        lk.tanggal_kegiatan,
        lk.volume,
        lk.keterangan,
        lk.status
    FROM laporan_kegiatan lk
    LEFT JOIN jenis_kegiatan jk ON lk.jenis_kegiatan_id = jk.id
    LEFT JOIN users u ON lk.user_id = u.id
    WHERE 1=1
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
if ($filterInstrukturNama && !$filterInstrukturId) {
    $sql .= " AND u.nama_lengkap = :instruktur_nama";
    $params['instruktur_nama'] = $filterInstrukturNama;
}

$sql .= " ORDER BY lk.tanggal_kegiatan DESC, lk.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$laporanData = $stmt->fetchAll();

// ==================== LOGIKA SIGNATORY DINAMIS ====================
$signatureHtml = '';
$signatoryName = '';
$signatoryTitle = '';

if ($filterInstrukturId || $filterInstrukturNama) {
    $instrukturSql = "SELECT id, nama_lengkap, paraf_data FROM users WHERE role = 'instruktur' AND status = 'active'";
    $instrukturParams = [];
    
    if ($filterInstrukturId) {
        $instrukturSql .= " AND id = :id";
        $instrukturParams['id'] = $filterInstrukturId;
    } else {
        $instrukturSql .= " AND nama_lengkap = :nama";
        $instrukturParams['nama'] = $filterInstrukturNama;
    }
    
    $instrukturStmt = $conn->prepare($instrukturSql);
    $instrukturStmt->execute($instrukturParams);
    $instruktur = $instrukturStmt->fetch();
    
    if ($instruktur) {
        $signatoryName = $instruktur['nama_lengkap'];
        $signatoryTitle = "Instruktur Pelaksana";
        
        if (!empty($instruktur['paraf_data'])) {
            $signatureHtml = '<div class="signature-img"><img src="' . $instruktur['paraf_data'] . '" style="height: 50px;" alt="Paraf Digital"></div>';
        } else {
            $signatureHtml = '<div class="signature-space" style="height: 50px; border-bottom: 1px solid #000; margin-bottom: 5px;"></div>';
            $signatureHtml .= '<div style="font-size: 8pt; color: #999;">(Tanda tangan digital tidak tersedia)</div>';
        }
    } else {
        $signatoryName = "Instruktur Tidak Ditemukan";
        $signatoryTitle = "Instruktur Pelaksana";
        $signatureHtml = '<div class="signature-space" style="height: 50px; border-bottom: 1px solid #000; margin-bottom: 5px;"></div>';
    }
} else {
    $settings = [];
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
    $stmt->execute();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    $kepalaSesiPembinaan = $settings['kepala_sesi_pembinaan'] ?? 'Drs. H. Ahmad Rasyid, M.Si';
    
    $signatoryName = $kepalaSesiPembinaan;
    $signatoryTitle = "Kepala Sesi Pembinaan dan Pelayanan";
    $signatureHtml = '<div class="signature-space" style="height: 60px; border-bottom: 1px solid #000; margin-bottom: 5px;"></div>';
    $signatureHtml .= '<div style="font-size: 8pt; color: #999;">(Paraf dan cap basah)</div>';
}

// ==================== BUAT HTML UNTUK PDF ====================
$html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Laporan Kegiatan Panti Sosial</title>
    <style>
        @page {
            margin: 15mm 15mm 15mm 15mm;
            size: A4 landscape;
        }
        body {
            font-family: "Arial", sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #1a2e1f;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .logo {
            width: auto;
            height: auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .logo img {
            max-width: 100px;
            max-height: 80px;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .institution {
            flex: 1;
            text-align: center;
        }
        .institution h1 {
            font-size: 14pt;
            font-weight: bold;
            margin: 0;
            color: #000000;
        }
        .institution h2 {
            font-size: 12pt;
            font-weight: normal;
            margin: 5px 0;
            color: #000000;
        }
        .institution p {
            font-size: 9pt;
            margin: 3px 0;
            color: #000000;
        }
        .double-line {
            border-top: 2px solid #436850;
            border-bottom: 1px solid #adbc9f;
            margin: 10px 0;
        }
        .report-title {
            text-align: center;
            margin: 20px 0 10px 0;
        }
        .report-title h3 {
            font-size: 14pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            color: #12372a;
        }
        .report-subtitle {
            text-align: center;
            font-size: 9pt;
            color: #000000;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background-color: #436850;
            color: white;
            padding: 8px 6px;
            font-weight: bold;
            font-size: 9pt;
            text-align: center;
            border: 1px solid #adbc9f;
        }
        td {
            padding: 6px;
            font-size: 9pt;
            border: 1px solid #adbc9f;
            vertical-align: top;
        }
        .zebra-even {
            background-color: #fbfada;
        }
        .zebra-odd {
            background-color: #ffffff;
        }
        .text-left {
            text-align: left;
        }
        .text-center {
            text-align: center;
        }
        .signature-footer {
            margin-top: 30px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-box {
            width: 280px;
            text-align: center;
        }
        .signature-title {
            font-size: 9pt;
            margin-bottom: 5px;
        }
        .signature-img {
            margin: 5px 0;
        }
        .signature-img img {
            max-height: 60px;
            max-width: 200px;
        }
        .signature-space {
            margin: 5px 0;
        }
        .signature-name {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 5px;
            font-size: 10pt;
            color: #12372a;
        }
        .page-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8pt;
            color: #adbc9f;
            border-top: 1px solid #d4dec4;
            padding-top: 5px;
        }
    </style>
</head>
<body>

<div class="header">
    <div class="logo-title">
        <div class="logo">
            <img src="' . $logoBase64 . '" alt="Logo Panti Sosial">
        </div>
        <div class="institution">
            <h1>UPTD Panti Sosial Perlindungan Anak Dharma</h1>
            <h2>Provinsi Kalimantan Timur</h2>
            <p>Jl. H. A. M. M. Rifaddin, Harapan Baru, Kec. Loa Janan Ilir, Kota Samarinda, Kalimantan Timur 75131</p>
            <p>Telp. (0541) 7076828 | Website: www.dharma.go.id</p>
        </div>
        <div style="width: 80px;"></div>
    </div>
    <div class="double-line"></div>
</div>

<div class="report-title">
    <h3>LAPORAN KEGIATAN INSTRUKTUR</h3>
</div>
<div class="report-subtitle">
    ' . implode(" | ", $judulFilter) . '<br>
    Dicetak pada: ' . date('d F Y H:i:s') . '
</div>

<table>
    <thead>
        <tr>
            <th width="5%">No</th>
            <th width="20%">Nama Kegiatan</th>
            <th width="15%">Jenis Kegiatan</th>
            <th width="15%">Instruktur</th>
            <th width="12%">Tanggal</th>
            <th width="10%">Volume</th>
            <th width="23%">Keterangan</th>
        </tr>
    </thead>
    <tbody>';

if (empty($laporanData)) {
    $html .= '<tr><td colspan="7" style="text-align: center;">Tidak ada data laporan</td</tr>';
} else {
    $no = 1;
    foreach ($laporanData as $index => $row) {
        $zebraClass = ($index % 2 == 0) ? 'zebra-even' : 'zebra-odd';
        $html .= '
        <tr class="' . $zebraClass . '">
            <td class="text-center">' . $no++ . '</td>
            <td class="text-left">' . htmlspecialchars($row['nama_kegiatan']) . '</td>
            <td class="text-left">' . htmlspecialchars($row['jenis_kegiatan_nama'] ?? '-') . '</td>
            <td class="text-left">' . htmlspecialchars($row['instruktur_nama'] ?? '-') . '</td>
            <td class="text-center">' . date('d/m/Y', strtotime($row['tanggal_kegiatan'])) . '</td>
            <td class="text-center">' . htmlspecialchars($row['volume']) . '</td>
            <td class="text-left">' . htmlspecialchars($row['keterangan']) . '</td>
        </tr>';
    }
}

$html .= '
    </tbody>
</table>

<div class="signature-footer">
    <div class="signature-box">
        <div class="signature-title">' . $signatoryTitle . ',</div>
        ' . $signatureHtml . '
        <div class="signature-name">' . htmlspecialchars($signatoryName) . '</div>
    </div>
</div>

<div class="page-footer">
    Laporan Kegiatan Panti Sosial Dharma - Halaman {PAGE_NUM} / {PAGE_COUNT}
</div>

</body>
</html>';

// ==================== GENERATE PDF ====================
$options = new Options();
$options->set('defaultFont', 'Arial');
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$dompdf->stream("laporan_kegiatan_" . date('Y-m-d_His') . ".pdf", array("Attachment" => true));
exit();
?>