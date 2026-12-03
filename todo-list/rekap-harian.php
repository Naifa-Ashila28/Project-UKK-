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
   1B. PROSES PINDAH STATUS (DRAG & DROP)
   ========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["aksi"] ?? "") === "pindah") {
    $id     = (int) ($_POST["id"] ?? 0);
    $status = $_POST["status"] ?? "todo";
    $daftarStatus = ["todo", "progress", "done"];

    if ($id > 0 && in_array($status, $daftarStatus, true)) {
        $stmt = $koneksi->prepare(
            "UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?"
        );
        $stmt->bind_param("sii", $status, $id, $userId);
        $stmt->execute();
    }

    exit("OK");
}


/* =========================================
   2. TENTUKAN TANGGAL YANG DIPILIH
   ========================================= */

$todayStr = date("Y-m-d");
$inputTgl = $_GET["d"] ?? $todayStr;
$dtObj    = DateTime::createFromFormat("Y-m-d", $inputTgl);

if (!$dtObj || $dtObj->format("Y-m-d") !== $inputTgl) {
    $dtObj = new DateTime();
}

$tglAktif = $dtObj->format("Y-m-d");
$prevTgl  = (clone $dtObj)->modify("-1 day")->format("Y-m-d");
$nextTgl  = (clone $dtObj)->modify("+1 day")->format("Y-m-d");

$hariIndo = [
    "Monday"    => "Senin",
    "Tuesday"   => "Selasa",
    "Wednesday" => "Rabu",
    "Thursday"  => "Kamis",
    "Friday"    => "Jumat",
    "Saturday"  => "Sabtu",
    "Sunday"    => "Minggu",
];
$bulanIndo = [
    1 => "Januari", 2 => "Februari", 3 => "Maret", 4 => "April",
    5 => "Mei", 6 => "Juni", 7 => "Juli", 8 => "Agustus",
    9 => "September", 10 => "Oktober", 11 => "November", 12 => "Desember",
];

$namaHari   = $hariIndo[$dtObj->format("l")] ?? $dtObj->format("l");
$namaBulan  = $bulanIndo[(int) $dtObj->format("n")];
$labelTgl   = $namaHari . ", " . $dtObj->format("j") . " " . $namaBulan . " " . $dtObj->format("Y");


/* =========================================
   3. AMBIL TUGAS PADA TANGGAL TERSEBUT
   ========================================= */

$stmt = $koneksi->prepare("
    SELECT * FROM tasks
    WHERE user_id = ?
      AND tanggal = ?
    ORDER BY id DESC
");
$stmt->bind_param("is", $userId, $tglAktif);
$stmt->execute();
$hasil = $stmt->get_result();

$tugas = [
    "todo"     => [],
    "progress" => [],
    "done"     => [],
];

while ($baris = $hasil->fetch_assoc()) {
    $status = $baris["status"];
    if (isset($tugas[$status])) {
        $tugas[$status][] = $baris;
    }
}

$totalHari    = count($tugas["todo"]) + count($tugas["progress"]) + count($tugas["done"]);
$totalSelesai = count($tugas["done"]);
$persen       = $totalHari > 0 ? round(($totalSelesai / $totalHari) * 100) : 0;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taskly – Rekap Harian</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .rekap-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 32px 0 24px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .rekap-header h1 {
            font-size: 26px;
            margin: 0;
        }

        /* Navigasi hari */
        .day-nav {
            display: flex;
            align-items: center;
            gap: 10px;
            background: white;
            padding: 10px 16px;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(240,98,146,0.1);
            flex-wrap: wrap;
        }

        .day-nav a {
            color: #e91e8c;
            text-decoration: none;
            font-size: 20px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 8px;
            transition: background .15s;
        }

        .day-nav a:hover { background: #fce4ec; }

        .day-label {
            font-weight: bold;
            font-size: 14px;
            color: #3d1a2e;
            min-width: 185px;
            text-align: center;
        }

        .day-nav a.today-btn {
            font-size: 12px;
            font-weight: bold;
            padding: 5px 10px;
            background: #fce4ec;
            border-radius: 8px;
        }

        .day-picker {
            border: 1px solid #f8bbd9;
            border-radius: 8px;
            padding: 5px 8px;
            font-size: 12px;
            color: #3d1a2e;
            background: #fff8fb;
            cursor: pointer;
        }

        /* Kartu statistik */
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

        .stat-card span {
            font-size: 12px;
            color: #ad6480;
        }

        /* Progress bar */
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

        .progress-label {
            font-size: 12px;
            color: #ad6480;
            text-align: right;
        }

        /* Board status harian */
        .rekap-board {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        .rekap-col {
            background: #fce4ec;
            border-radius: 16px;
            padding: 16px;
        }

        .rekap-col-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
        }

        .rekap-col-title h2 {
            font-size: 15px;
            margin: 0;
        }

        .rekap-col-title span {
            background: white;
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 12px;
            color: #c2185b;
        }

        .rekap-task {
            background: white;
            border-radius: 12px;
            padding: 13px 15px;
            margin-bottom: 10px;
            box-shadow: 0 2px 10px rgba(240,98,146,0.08);
            border-left: 4px solid #f48fb1;
            cursor: grab;
        }

        .rekap-task:active {
            cursor: grabbing;
        }

        .rekap-task.dragging {
            opacity: 0.45;
        }

        .rekap-task-list {
            min-height: 160px;
            border-radius: 12px;
            transition: background .15s, outline .15s;
        }

        .rekap-task-list.drag-over {
            background: rgba(233, 30, 140, 0.08);
            outline: 2px dashed #e91e8c;
            outline-offset: 4px;
        }

        .rekap-task.status-todo     { border-left-color: #ffa726; }
        .rekap-task.status-progress { border-left-color: #42a5f5; }
        .rekap-task.status-done     { border-left-color: #66bb6a; }

        .rekap-task strong {
            display: block;
            font-size: 14px;
            color: #3d1a2e;
            margin-bottom: 4px;
        }

        .rekap-task .task-desc {
            font-size: 12px;
            color: #7b4f65;
            margin: 5px 0;
            -webkit-line-clamp: 3;
        }

        .badge {
            display: inline-block;
            font-size: 10px;
            font-weight: bold;
            padding: 2px 8px;
            border-radius: 20px;
            margin-top: 6px;
        }

        .badge-todo     { background: #fff3e0; color: #e65100; }
        .badge-progress { background: #e3f2fd; color: #1565c0; }
        .badge-done     { background: #e8f5e9; color: #2e7d32; }

        .rekap-empty {
            text-align: center;
            color: #f06292;
            font-size: 13px;
            padding: 20px 10px;
        }

        .no-tasks-day {
            background: white;
            border-radius: 16px;
            padding: 40px;
            text-align: center;
            color: #ad6480;
            box-shadow: 0 4px 16px rgba(240,98,146,0.08);
        }

        .no-tasks-day span {
            font-size: 36px;
            display: block;
            margin-bottom: 10px;
        }

        @media (max-width: 700px) {
            .stats-row       { grid-template-columns: repeat(2, 1fr); }
            .rekap-board     { grid-template-columns: 1fr; }
            .rekap-header h1 { font-size: 20px; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- Header Konsisten -->
    <header>
        <div class="brand">✦ taskly<span>.</span></div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <div style="background:#fce4ec; padding:4px; border-radius:10px; display:flex; gap:4px;">
                <a href="rekap-harian.php" style="font-size:12px; color:white; background:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Harian</a>
                <a href="rekap.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Mingguan</a>
                <a href="rekap-bulanan.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Bulanan</a>
                <a href="rekap-tahunan.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Tahunan</a>
            </div>
            <a href="index.php" style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold; background:#fce4ec; padding:7px 14px; border-radius:8px;">← Board</a>
            <span style="color:#ad6480; font-size:14px;">👋 <?= htmlspecialchars($namaUser) ?></span>
            <a href="logout.php" style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold; background:#fce4ec; padding:7px 14px; border-radius:8px;">Logout</a>
        </div>
    </header>


    <!-- Judul & Navigasi Hari -->
    <div class="rekap-header">
        <div>
            <p class="small-title">REKAP HARIAN</p>
            <h1>Tugas Harian<span style="color:#f48fb1">.</span></h1>
        </div>

        <div class="day-nav">
            <a href="rekap-harian.php?d=<?= $prevTgl ?>" title="Hari sebelumnya">‹</a>
            <span class="day-label">📅 <?= $labelTgl ?></span>
            <a href="rekap-harian.php?d=<?= $nextTgl ?>" title="Hari berikutnya">›</a>
            <form method="GET" style="margin:0; display:flex; align-items:center;">
                <input
                    type="date"
                    name="d"
                    class="day-picker"
                    value="<?= htmlspecialchars($tglAktif) ?>"
                    onchange="this.form.submit()"
                    title="Pilih tanggal"
                >
            </form>
            <?php if ($tglAktif !== $todayStr): ?>
                <a href="rekap-harian.php" class="today-btn">Hari ini</a>
            <?php endif; ?>
        </div>
    </div>


    <!-- Kartu Statistik -->
    <div class="stats-row">
        <div class="stat-card">
            <strong><?= $totalHari ?></strong>
            <span>Total tugas</span>
        </div>
        <div class="stat-card">
            <strong><?= count($tugas["todo"]) ?></strong>
            <span>📝 To Do</span>
        </div>
        <div class="stat-card">
            <strong><?= count($tugas["progress"]) ?></strong>
            <span>⏳ In Progress</span>
        </div>
        <div class="stat-card">
            <strong><?= $totalSelesai ?></strong>
            <span>✅ Selesai</span>
        </div>
    </div>


    <!-- Progress Bar -->
    <?php if ($totalHari > 0): ?>
    <div style="background:white; border-radius:16px; padding:18px 22px; box-shadow:0 4px 16px rgba(240,98,146,0.1); margin-bottom:24px;">
        <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
            <span style="font-size:14px; font-weight:bold; color:#3d1a2e;">Progress hari ini</span>
            <span style="font-size:14px; font-weight:bold; color:#e91e8c;"><?= $persen ?>%</span>
        </div>
        <div class="progress-wrap">
            <div class="progress-bar" style="width:<?= $persen ?>%"></div>
        </div>
        <p class="progress-label"><?= $totalSelesai ?> dari <?= $totalHari ?> tugas selesai</p>
    </div>
    <?php endif; ?>


    <!-- Board Rekap Harian per Status -->
    <?php if ($totalHari > 0): ?>
    <div class="rekap-board">
        <?php
        $kolomInfo = [
            "todo"     => ["📝 To Do",       "badge-todo"],
            "progress" => ["⏳ In Progress", "badge-progress"],
            "done"     => ["✅ Done",        "badge-done"],
        ];

        foreach ($kolomInfo as $status => [$label, $badgeClass]):
        ?>
        <div class="rekap-col">
            <div class="rekap-col-title">
                <h2><?= $label ?></h2>
                <span><?= count($tugas[$status]) ?></span>
            </div>

            <div class="rekap-task-list" data-status="<?= $status ?>">
                <?php if (count($tugas[$status]) === 0): ?>
                    <p class="rekap-empty">Seret tugas ke sini ✨</p>
                <?php endif; ?>

                <?php foreach ($tugas[$status] as $item): ?>
                <div class="rekap-task status-<?= $status ?>" draggable="true" data-id="<?= $item["id"] ?>">
                    <strong><?= htmlspecialchars($item["judul"]) ?></strong>

                    <?php if (!empty($item["deskripsi"])): ?>
                        <p class="task-desc">
                            <?= nl2br(htmlspecialchars($item["deskripsi"])) ?>
                        </p>
                    <?php endif; ?>

                    <span class="badge <?= $badgeClass ?>">
                        <?= strtoupper($status === "progress" ? "in progress" : $status) ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="no-tasks-day">
        <span>🗓️</span>
        <strong>Tidak ada tugas di tanggal ini</strong>
        <p style="margin-top:8px; font-size:13px;">
            Tugas akan muncul di sini jika tanggal tugas sesuai dengan hari yang dipilih.
        </p>
        <a href="index.php"
           style="display:inline-block; margin-top:14px; color:#e91e8c;
                  font-weight:bold; text-decoration:none; background:#fce4ec;
                  padding:9px 18px; border-radius:10px; font-size:14px;">
            + Tambah Tugas Baru
        </a>
    </div>
    <?php endif; ?>


    <footer>Naifa Ashila Handoyo💜</footer>

</div>

<script>
const rekapCards = document.querySelectorAll(".rekap-task");
const rekapCols  = document.querySelectorAll(".rekap-task-list");
let draggedRekapCard = null;

rekapCards.forEach((card) => {
    card.addEventListener("dragstart", (event) => {
        draggedRekapCard = card;
        card.classList.add("dragging");
        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = "move";
            event.dataTransfer.setData("text/plain", card.dataset.id || "");
        }
    });

    card.addEventListener("dragend", () => {
        draggedRekapCard = null;
        card.classList.remove("dragging");
        rekapCols.forEach((col) => col.classList.remove("drag-over"));
    });
});

rekapCols.forEach((col) => {
    col.addEventListener("dragenter", (event) => {
        event.preventDefault();
        col.classList.add("drag-over");
    });

    col.addEventListener("dragover", (event) => {
        event.preventDefault();
        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = "move";
        }
        col.classList.add("drag-over");
    });

    col.addEventListener("dragleave", (event) => {
        if (!col.contains(event.relatedTarget)) {
            col.classList.remove("drag-over");
        }
    });

    col.addEventListener("drop", (event) => {
        event.preventDefault();
        col.classList.remove("drag-over");

        const transferredId = event.dataTransfer ? event.dataTransfer.getData("text/plain") : "";
        const card = draggedRekapCard
            || document.querySelector(".rekap-task.dragging")
            || (transferredId ? document.querySelector(`.rekap-task[data-id="${transferredId}"]`) : null);
        if (!card) return;

        const id         = card.dataset.id;
        const statusBaru = col.dataset.status;

        col.appendChild(card);

        const data = new FormData();
        data.append("aksi", "pindah");
        data.append("id", id);
        data.append("status", statusBaru);

        fetch("rekap-harian.php", {
            method: "POST",
            body: data
        }).then(() => {
            if (statusBaru === "done") {
                launchLoveConfetti(event.clientX, event.clientY, col);
                setTimeout(() => window.location.reload(), 1100);
            } else {
                window.location.reload();
            }
        });
    });
});

function launchLoveConfetti(x, y, targetEl) {
    const rect = targetEl ? targetEl.getBoundingClientRect() : null;
    const originX = x || (rect ? rect.left + rect.width / 2 : window.innerWidth / 2);
    const originY = y || (rect ? rect.top + 80 : window.innerHeight / 2);

    const particles = [];
    for (let i = 0; i < 28; i++) {
        const el = document.createElement("span");
        el.textContent = "💜";
        const size = 16 + Math.random() * 14;
        el.style.cssText = `
            position: fixed;
            left: 0;
            top: 0;
            font-size: ${size}px;
            pointer-events: none;
            user-select: none;
            z-index: 9999;
            will-change: transform, opacity;
        `;
        document.body.appendChild(el);

        const angle = -Math.PI / 2 + (Math.random() - 0.5) * 1.9;
        const speed = 4 + Math.random() * 7;
        particles.push({
            el,
            x: originX,
            y: originY,
            vx: Math.cos(angle) * speed,
            vy: Math.sin(angle) * speed - 2,
            rot: (Math.random() - 0.5) * 40,
            vrot: (Math.random() - 0.5) * 8,
            life: 1
        });
    }

    function frame() {
        let alive = false;
        for (const p of particles) {
            p.vy += 0.28;
            p.x += p.vx;
            p.y += p.vy;
            p.rot += p.vrot;
            p.life -= 0.016;

            if (p.life > 0) {
                alive = true;
                p.el.style.transform = `translate(${p.x}px, ${p.y}px) rotate(${p.rot}deg)`;
                p.el.style.opacity = Math.max(0, p.life);
            } else {
                p.el.remove();
            }
        }
        if (alive) requestAnimationFrame(frame);
    }

    requestAnimationFrame(frame);
}
</script>

</body>
</html>
