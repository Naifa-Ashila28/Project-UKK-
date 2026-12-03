<?php
/* =========================================
   1. SESSION & AUTENTIKASI
   ========================================= */

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$namaUser = $_SESSION["user_nama"] ?? "User";
$userId   = (int) $_SESSION["user_id"];

$koneksi = new mysqli("localhost", "root", "", "todo_app");
if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}


/* =========================================
   2. TENTUKAN BULAN & TAHUN YANG DITAMPILKAN
   ========================================= */

$today     = new DateTime();
$tahunIni  = (int) $today->format("Y");
$bulanIni  = (int) $today->format("m");

$tahun = isset($_GET["y"]) ? (int) $_GET["y"] : $tahunIni;
$bulan = isset($_GET["m"]) ? (int) $_GET["m"] : $bulanIni;

$tahun = max(2020, min(2099, $tahun));
$bulan = max(1,    min(12,   $bulan));

$prevDt = new DateTime("{$tahun}-{$bulan}-01");
$prevDt->modify("-1 month");
$nextDt = new DateTime("{$tahun}-{$bulan}-01");
$nextDt->modify("+1 month");

$prevY = $prevDt->format("Y"); $prevM = $prevDt->format("n");
$nextY = $nextDt->format("Y"); $nextM = $nextDt->format("n");

$namaBulan = [
    1=>"Januari",2=>"Februari",3=>"Maret",4=>"April",
    5=>"Mei",6=>"Juni",7=>"Juli",8=>"Agustus",
    9=>"September",10=>"Oktober",11=>"November",12=>"Desember"
];

$tglMulai = sprintf("%04d-%02d-01", $tahun, $bulan);
$tglAkhir = (new DateTime($tglMulai))->modify("last day of this month")->format("Y-m-d");

$labelBulan = $namaBulan[$bulan] . " " . $tahun;


/* =========================================
   3. AMBIL SEMUA TUGAS BULAN INI
   ========================================= */

$stmt = $koneksi->prepare("
    SELECT * FROM tasks
    WHERE user_id = ?
      AND tanggal BETWEEN ? AND ?
    ORDER BY tanggal ASC, id ASC
");
$stmt->bind_param("iss", $userId, $tglMulai, $tglAkhir);
$stmt->execute();
$hasil = $stmt->get_result();

$tugasPerTgl = [];
$totalBulan  = 0;
$totalSelesai = 0;

while ($baris = $hasil->fetch_assoc()) {
    $tgl = $baris["tanggal"];
    $tugasPerTgl[$tgl][] = $baris;
    $totalBulan++;
    if ($baris["status"] === "done") $totalSelesai++;
}

$persen = $totalBulan > 0 ? round(($totalSelesai / $totalBulan) * 100) : 0;


/* =========================================
   4. HITUNG GRID KALENDER
   ========================================= */

$hariPertama = new DateTime($tglMulai);
$hariPertamaIdx = (int) $hariPertama->format("N") - 1;

$jumlahHari = (int) (new DateTime($tglAkhir))->format("j");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taskly – Rekap Bulanan</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .month-nav {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 10px 16px;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(240,98,146,0.1);
        }
        .month-nav a {
            color: #e91e8c;
            text-decoration: none;
            font-size: 20px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 8px;
            transition: background .15s;
        }
        .month-nav a:hover { background: #fce4ec; }
        .month-label {
            font-weight: bold;
            font-size: 15px;
            color: #3d1a2e;
            min-width: 160px;
            text-align: center;
        }
        .month-nav a.today-btn {
            font-size: 12px;
            padding: 5px 10px;
            background: #fce4ec;
            border-radius: 8px;
        }
        .rekap-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 32px 0 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        .rekap-header h1 { font-size: 26px; margin: 0; }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 4px 16px rgba(240,98,146,0.1);
            text-align: center;
        }
        .stat-card strong {
            display: block;
            font-size: 28px;
            color: #c2185b;
        }
        .stat-card span { font-size: 12px; color: #ad6480; }
        .progress-wrap {
            background: #fce4ec;
            border-radius: 20px;
            height: 10px;
            margin: 10px 0 4px;
            overflow: hidden;
        }
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #e91e8c, #f48fb1);
            border-radius: 20px;
            transition: width .5s ease;
        }
        .progress-label { font-size: 12px; color: #ad6480; text-align: right; }
        .calendar-wrap {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(240,98,146,0.1);
            overflow: hidden;
            margin-bottom: 32px;
        }
        .cal-header {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            background: linear-gradient(90deg, #e91e8c, #f48fb1);
        }
        .cal-header-cell {
            padding: 12px 6px;
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            color: white;
            letter-spacing: 1px;
        }
        .cal-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1px;
            background: #fce4ec;
        }
        .cal-cell {
            background: white;
            min-height: 100px;
            padding: 8px 7px;
            vertical-align: top;
            position: relative;
        }
        .cal-cell.empty { background: #fff8fb; }
        .cal-cell.today { background: #fff0f5; }
        .cal-cell.today .cal-date-num {
            background: #e91e8c;
            color: white;
            border-radius: 50%;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cal-date-num {
            font-size: 13px;
            font-weight: bold;
            color: #3d1a2e;
            margin-bottom: 6px;
            width: 26px;
            height: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cal-cell.sunday .cal-date-num { color: #e91e8c; }
        .cal-task-chip {
            display: block;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 7px;
            border-radius: 20px;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            cursor: default;
            line-height: 1.4;
        }
        .chip-todo     { background: #fff3e0; color: #bf360c; border-left: 3px solid #ffa726; }
        .chip-progress { background: #e3f2fd; color: #0d47a1; border-left: 3px solid #42a5f5; }
        .chip-done     { background: #e8f5e9; color: #1b5e20; border-left: 3px solid #66bb6a; }
        .cal-more {
            font-size: 10px;
            color: #ad6480;
            padding: 1px 4px;
            cursor: pointer;
        }
        .cal-task-chip[title]:hover::after {
            content: attr(title);
            position: absolute;
            bottom: 100%;
            left: 0;
            background: #3d1a2e;
            color: white;
            padding: 5px 9px;
            border-radius: 8px;
            font-size: 12px;
            white-space: normal;
            width: 180px;
            z-index: 10;
            line-height: 1.4;
        }
        .legend {
            display: flex;
            gap: 16px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #7b4f65;
        }
        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }
        @media (max-width: 700px) {
            .stats-row { grid-template-columns: repeat(2, 1fr); }
            .rekap-header h1 { font-size: 20px; }
            .cal-cell { min-height: 60px; padding: 4px; }
            .cal-task-chip { font-size: 9px; padding: 2px 4px; }
            .cal-date-num { font-size: 11px; }
            .cal-header-cell { font-size: 10px; padding: 8px 2px; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- Header dengan Menu Rekap yang Konsisten -->
    <header>
        <div class="brand">✦ taskly<span>.</span></div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            
            <div style="background:#fce4ec; padding:4px; border-radius:10px; display:flex; gap:4px;">
                <a href="rekap-harian.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Harian</a>
                <a href="rekap.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Mingguan</a>
                <a href="rekap-bulanan.php" style="font-size:12px; color:white; background:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Bulanan</a>
                <a href="rekap-tahunan.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Tahunan</a>
            </div>

            <a href="index.php"
               style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold;
                      background:#fce4ec; padding:7px 14px; border-radius:8px;">
                ← Board
            </a>
            <span style="color:#ad6480; font-size:14px;">👋 <?= htmlspecialchars($namaUser) ?></span>
            <a href="logout.php"
               style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold;
                      background:#fce4ec; padding:7px 14px; border-radius:8px;">
                Logout
            </a>
        </div>
    </header>


    <!-- Judul & Navigasi Bulan -->
    <div class="rekap-header">
        <div>
            <p class="small-title">REKAP BULANAN</p>
            <h1>Kalender Tugas<span style="color:#f48fb1">.</span></h1>
        </div>

        <div class="month-nav">
            <a href="rekap-bulanan.php?y=<?= $prevY ?>&m=<?= $prevM ?>" title="Bulan sebelumnya">‹</a>
            <span class="month-label">📅 <?= $labelBulan ?></span>
            <?php if ($nextY <= 2099): ?>
                <a href="rekap-bulanan.php?y=<?= $nextY ?>&m=<?= $nextM ?>" title="Bulan berikutnya">›</a>
            <?php else: ?>
                <span style="color:#f8bbd9; font-size:20px; padding:2px 8px;">›</span>
            <?php endif; ?>
            <?php if ($tahun !== $tahunIni || $bulan !== $bulanIni): ?>
                <a href="rekap-bulanan.php" class="today-btn">Bulan ini</a>
            <?php endif; ?>
        </div>
    </div>


    <!-- Kartu Statistik -->
    <?php
    $cTodo = $cProgress = 0;
    foreach ($tugasPerTgl as $daftar) {
        foreach ($daftar as $t) {
            if ($t['status'] === 'todo')     $cTodo++;
            if ($t['status'] === 'progress') $cProgress++;
        }
    }
    ?>
    <div class="stats-row">
        <div class="stat-card">
            <strong><?= $totalBulan ?></strong>
            <span>Total tugas</span>
        </div>
        <div class="stat-card">
            <strong><?= $cTodo ?></strong>
            <span>📝 To Do</span>
        </div>
        <div class="stat-card">
            <strong><?= $cProgress ?></strong>
            <span>⏳ In Progress</span>
        </div>
        <div class="stat-card">
            <strong><?= $totalSelesai ?></strong>
            <span>✅ Selesai</span>
        </div>
    </div>


    <!-- Progress Bar -->
    <?php if ($totalBulan > 0): ?>
    <div style="background:white; border-radius:16px; padding:18px 22px;
                box-shadow:0 4px 16px rgba(240,98,146,0.1); margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
            <span style="font-size:14px; font-weight:bold; color:#3d1a2e;">Progress bulan ini</span>
            <span style="font-size:14px; font-weight:bold; color:#e91e8c;"><?= $persen ?>%</span>
        </div>
        <div class="progress-wrap">
            <div class="progress-bar" style="width:<?= $persen ?>%"></div>
        </div>
        <p class="progress-label"><?= $totalSelesai ?> dari <?= $totalBulan ?> tugas selesai</p>
    </div>
    <?php endif; ?>


    <!-- Legenda -->
    <div class="legend">
        <div class="legend-item">
            <div class="legend-dot" style="background:#ffa726;"></div>
            To Do
        </div>
        <div class="legend-item">
            <div class="legend-dot" style="background:#42a5f5;"></div>
            In Progress
        </div>
        <div class="legend-item">
            <div class="legend-dot" style="background:#66bb6a;"></div>
            Done
        </div>
        <div class="legend-item" style="margin-left:auto;">
            <div style="width:22px; height:22px; border-radius:50%; background:#e91e8c;
                        display:flex; align-items:center; justify-content:center;
                        font-size:10px; color:white; font-weight:bold;">25</div>
            Hari ini
        </div>
    </div>


    <!-- Kalender -->
    <div class="calendar-wrap">

        <div class="cal-header">
            <?php
            $namaHari = ["Sen","Sel","Rab","Kam","Jum","Sab","Min"];
            foreach ($namaHari as $nh) {
                echo "<div class=\"cal-header-cell\">{$nh}</div>";
            }
            ?>
        </div>

        <div class="cal-grid">

            <?php
            $todayStr      = $today->format("Y-m-d");
            $chipClass     = ["todo"=>"chip-todo", "progress"=>"chip-progress", "done"=>"chip-done"];
            $totalSel      = $hariPertamaIdx + $jumlahHari;
            $totalSel      = ceil($totalSel / 7) * 7;

            for ($sel = 0; $sel < $totalSel; $sel++):
                $tglIdx = $sel - $hariPertamaIdx + 1;
                $isKosong = $tglIdx < 1 || $tglIdx > $jumlahHari;
                $isMinggu = ($sel % 7 === 6);

                if ($isKosong):
            ?>
                <div class="cal-cell empty <?= $isMinggu ? 'sunday' : '' ?>"></div>
            <?php else:
                $tglStr  = sprintf("%04d-%02d-%02d", $tahun, $bulan, $tglIdx);
                $isToday = ($tglStr === $todayStr);
                $daftar  = $tugasPerTgl[$tglStr] ?? [];
                $jml     = count($daftar);
                $tampil  = array_slice($daftar, 0, 3);
            ?>
                <div class="cal-cell <?= $isToday ? 'today' : '' ?> <?= $isMinggu ? 'sunday' : '' ?>">

                    <div class="cal-date-num"><?= $tglIdx ?></div>

                    <?php foreach ($tampil as $item):
                        $judul  = htmlspecialchars($item["judul"]);
                        $status = $item["status"];
                        $chip   = $chipClass[$status];
                        $desc   = !empty($item["deskripsi"])
                                    ? htmlspecialchars(substr($item["deskripsi"], 0, 60)) . (strlen($item["deskripsi"]) > 60 ? "…" : "")
                                    : "";
                        $tooltip = $judul . ($desc ? " — " . $desc : "");
                    ?>
                        <span class="cal-task-chip <?= $chip ?>" title="<?= $tooltip ?>">
                            <?= $judul ?>
                        </span>
                    <?php endforeach; ?>

                    <?php if ($jml > 3): ?>
                        <span class="cal-more">+<?= $jml - 3 ?> lagi</span>
                    <?php endif; ?>

                </div>
            <?php endif; endfor; ?>

        </div>
    </div>


    <footer>Naifa Ashila Handoyo💜</footer>

</div>

</body>
</html>