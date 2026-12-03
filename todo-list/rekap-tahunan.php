<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION["user_id"];
$userNama = $_SESSION["user_nama"] ?? "Pengguna";

$conn = new mysqli("localhost", "root", "", "todo_app");

if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

$tahun = isset($_GET["y"]) ? (int) $_GET["y"] : (int) date("Y");

if ($tahun < 2020 || $tahun > 2099) {
    $tahun = (int) date("Y");
}

$tanggalMulai = $tahun . "-01-01";
$tanggalAkhir = $tahun . "-12-31";

$namaBulan = [
    1 => "Januari",
    2 => "Februari",
    3 => "Maret",
    4 => "April",
    5 => "Mei",
    6 => "Juni",
    7 => "Juli",
    8 => "Agustus",
    9 => "September",
    10 => "Oktober",
    11 => "November",
    12 => "Desember"
];

$rekap = [];

foreach ($namaBulan as $nomorBulan => $nama) {
    $rekap[$nomorBulan] = [
        "nama" => $nama,
        "todo" => 0,
        "progress" => 0,
        "done" => 0
    ];
}

$sql = "
    SELECT
        MONTH(tanggal) AS bulan,
        SUM(status = 'todo') AS todo,
        SUM(status = 'progress') AS progress,
        SUM(status = 'done') AS done
    FROM tasks
    WHERE user_id = ?
      AND tanggal BETWEEN ? AND ?
    GROUP BY MONTH(tanggal)
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $userId, $tanggalMulai, $tanggalAkhir);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bulan = (int) $row["bulan"];

    $rekap[$bulan]["todo"] = (int) $row["todo"];
    $rekap[$bulan]["progress"] = (int) $row["progress"];
    $rekap[$bulan]["done"] = (int) $row["done"];
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Tahunan - Taskly</title>

    <link rel="stylesheet" href="assets/style.css">
    <style>
        .kurva-card {
            background: white;
            border-radius: 18px;
            padding: 20px 22px;
            box-shadow: 0 4px 16px rgba(240, 98, 146, 0.1);
            margin-bottom: 24px;
        }
        .kurva-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 14px;
        }
        .kurva-top h2 {
            font-size: 17px;
            margin: 0;
            color: #3d1a2e;
        }
        .kurva-legend {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .kurva-legend-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: bold;
            padding: 5px 11px;
            border-radius: 20px;
            border: 1px solid #f8bbd9;
            background: #fff8fb;
            color: #3d1a2e;
            cursor: pointer;
            transition: opacity .2s, background .2s;
        }
        .kurva-legend-btn.off {
            opacity: 0.4;
            text-decoration: line-through;
        }
        .kurva-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }
        .kurva-canvas-wrap {
            position: relative;
            width: 100%;
            height: 290px;
        }
        #kurvaTahunan {
            width: 100%;
            height: 100%;
            display: block;
        }
        .kurva-tooltip {
            position: absolute;
            pointer-events: none;
            background: #3d1a2e;
            color: white;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 12px;
            line-height: 1.5;
            box-shadow: 0 4px 14px rgba(61, 26, 46, 0.25);
            display: none;
            z-index: 10;
            white-space: nowrap;
        }
    </style>
</head>
<body>

<div class="rekap-tahunan-container">

    <!-- Header dengan Menu Rekap yang Konsisten & Tombol Board -->
    <div class="rekap-tahunan-header" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 14px;">
        <div>
            <h1>Rekap Tahunan</h1>
            <p>Ringkasan tugas kamu setiap bulan.</p>
        </div>

        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            
            <!-- Menu Pilih Rekap -->
            <div style="background:#fce4ec; padding:4px; border-radius:10px; display:flex; gap:4px;">
                <a href="rekap-harian.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Harian</a>
                <a href="rekap.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Mingguan</a>
                <a href="rekap-bulanan.php" style="font-size:12px; color:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Bulanan</a>
                <a href="rekap-tahunan.php" style="font-size:12px; color:white; background:#e91e8c; text-decoration:none; font-weight:bold; padding:6px 12px; border-radius:7px;">Tahunan</a>
            </div>

            <!-- Tombol Kembali ke Board -->
            <a href="index.php"
               style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold;
                      background:#fce4ec; padding:7px 14px; border-radius:8px;">
                ← Board
            </a>

            <div class="pilih-tahun">
                <a href="?y=<?php echo $tahun - 1; ?>" aria-label="Tahun sebelumnya">&lt;</a>

                <span class="tahun-aktif">
                    <?php echo $tahun; ?>
                </span>

                <a href="?y=<?php echo $tahun + 1; ?>" aria-label="Tahun berikutnya">&gt;</a>

                <?php if ($tahun !== (int) date("Y")): ?>
                    <a href="rekap-tahunan.php" style="font-size:12px; width:auto; padding:0 10px;">Tahun ini</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kurva Tugas 12 Bulan -->
    <div class="kurva-card">
        <div class="kurva-top">
            <h2>📈 Kurva Tugas <?= $tahun ?> (Jan – Des)</h2>
            <div class="kurva-legend">
                <button type="button" class="kurva-legend-btn" data-key="todo" onclick="toggleSeries('todo', this)">
                    <span class="kurva-legend-dot" style="background:#ffa726;"></span> To Do
                </button>
                <button type="button" class="kurva-legend-btn" data-key="progress" onclick="toggleSeries('progress', this)">
                    <span class="kurva-legend-dot" style="background:#42a5f5;"></span> In Progress
                </button>
                <button type="button" class="kurva-legend-btn" data-key="done" onclick="toggleSeries('done', this)">
                    <span class="kurva-legend-dot" style="background:#66bb6a;"></span> Done
                </button>
            </div>
        </div>
        <div class="kurva-canvas-wrap">
            <canvas id="kurvaTahunan"></canvas>
            <div id="kurvaTooltip" class="kurva-tooltip"></div>
        </div>
    </div>

    <div class="rekap-bulan-grid">

        <?php foreach ($rekap as $data): ?>

            <div class="rekap-bulan-card">

                <h3><?php echo htmlspecialchars($data["nama"]); ?></h3>

                <div class="rekap-status status-todo">
                    <span>To Do</span>
                    <span><?php echo $data["todo"]; ?></span>
                </div>

                <div class="rekap-status status-progress">
                    <span>In Progress</span>
                    <span><?php echo $data["progress"]; ?></span>
                </div>

                <div class="rekap-status status-done">
                    <span>Done</span>
                    <span><?php echo $data["done"]; ?></span>
                </div>

            </div>

        <?php endforeach; ?>

    </div>

</div>

<script>
const dataRekap = <?= json_encode(array_values($rekap)) ?>;
const labelSingkat = ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agu", "Sep", "Okt", "Nov", "Des"];

const seriConfig = [
    { key: "todo",     label: "To Do",       color: "#ffa726", fill: "rgba(255, 167, 38, 0.12)",  aktif: true },
    { key: "progress", label: "In Progress", color: "#42a5f5", fill: "rgba(66, 165, 245, 0.12)",  aktif: true },
    { key: "done",     label: "Done",        color: "#66bb6a", fill: "rgba(102, 187, 106, 0.12)", aktif: true }
];

const canvas  = document.getElementById("kurvaTahunan");
const ctx     = canvas.getContext("2d");
const tooltip = document.getElementById("kurvaTooltip");
let hoverIdx  = -1;

function toggleSeries(key, btn) {
    const s = seriConfig.find(item => item.key === key);
    if (!s) return;
    s.aktif = !s.aktif;
    btn.classList.toggle("off", !s.aktif);
    gambarKurva();
}

function hitungTitik(values, padLeft, padTop, plotW, plotH, maxVal) {
    return values.map((val, i) => ({
        x: padLeft + (i / 11) * plotW,
        y: padTop + plotH - (val / maxVal) * plotH,
        val
    }));
}

function gambarGarisHalus(pts) {
    if (pts.length === 0) return;
    ctx.moveTo(pts[0].x, pts[0].y);
    for (let i = 0; i < pts.length - 1; i++) {
        const xc = (pts[i].x + pts[i + 1].x) / 2;
        const yc = (pts[i].y + pts[i + 1].y) / 2;
        ctx.quadraticCurveTo(pts[i].x, pts[i].y, xc, yc);
    }
    const last = pts[pts.length - 1];
    ctx.lineTo(last.x, last.y);
}

function gambarKurva() {
    const dpr  = window.devicePixelRatio || 1;
    const rect = canvas.parentElement.getBoundingClientRect();
    canvas.width  = rect.width * dpr;
    canvas.height = rect.height * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const W = rect.width;
    const H = rect.height;
    const padLeft = 38, padRight = 18, padTop = 18, padBottom = 32;
    const plotW = W - padLeft - padRight;
    const plotH = H - padTop - padBottom;

    ctx.clearRect(0, 0, W, H);

    // Cari nilai maksimum dari seri yang aktif
    let maxVal = 0;
    seriConfig.forEach(s => {
        if (!s.aktif) return;
        dataRekap.forEach(d => {
            if (d[s.key] > maxVal) maxVal = d[s.key];
        });
    });
    maxVal = Math.max(4, Math.ceil(maxVal * 1.15));
    const stepCount = 4;
    const stepVal = Math.ceil(maxVal / stepCount);
    maxVal = stepVal * stepCount;

    // Grid horizontal & label sumbu Y
    ctx.font = "11px Arial, sans-serif";
    ctx.textAlign = "right";
    ctx.textBaseline = "middle";
    for (let i = 0; i <= stepCount; i++) {
        const v = i * stepVal;
        const y = padTop + plotH - (v / maxVal) * plotH;
        ctx.strokeStyle = i === 0 ? "#f8bbd9" : "#fce4ec";
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(padLeft, y);
        ctx.lineTo(padLeft + plotW, y);
        ctx.stroke();

        ctx.fillStyle = "#ad6480";
        ctx.fillText(v, padLeft - 8, y);
    }

    // Garis bantu vertikal saat hover
    if (hoverIdx >= 0 && hoverIdx < 12) {
        const hx = padLeft + (hoverIdx / 11) * plotW;
        ctx.strokeStyle = "rgba(233, 30, 140, 0.25)";
        ctx.lineWidth = 1.5;
        ctx.setLineDash([4, 4]);
        ctx.beginPath();
        ctx.moveTo(hx, padTop);
        ctx.lineTo(hx, padTop + plotH);
        ctx.stroke();
        ctx.setLineDash([]);
    }

    // Label bulan di sumbu X
    ctx.textAlign = "center";
    ctx.textBaseline = "top";
    for (let i = 0; i < 12; i++) {
        const x = padLeft + (i / 11) * plotW;
        ctx.fillStyle = i === hoverIdx ? "#e91e8c" : "#ad6480";
        ctx.font = i === hoverIdx ? "bold 11px Arial, sans-serif" : "11px Arial, sans-serif";
        ctx.fillText(labelSingkat[i], x, padTop + plotH + 10);
    }

    // Gambar kurva & titik untuk tiap seri yang aktif
    seriConfig.forEach(s => {
        if (!s.aktif) return;
        const values = dataRekap.map(d => d[s.key]);
        const pts = hitungTitik(values, padLeft, padTop, plotW, plotH, maxVal);

        // Area fill
        ctx.beginPath();
        gambarGarisHalus(pts);
        ctx.lineTo(pts[pts.length - 1].x, padTop + plotH);
        ctx.lineTo(pts[0].x, padTop + plotH);
        ctx.closePath();
        ctx.fillStyle = s.fill;
        ctx.fill();

        // Kurva garis
        ctx.beginPath();
        gambarGarisHalus(pts);
        ctx.strokeStyle = s.color;
        ctx.lineWidth = 2.5;
        ctx.stroke();

        // Titik data
        pts.forEach((p, idx) => {
            ctx.beginPath();
            ctx.arc(p.x, p.y, idx === hoverIdx ? 5.5 : 3.5, 0, Math.PI * 2);
            ctx.fillStyle = "white";
            ctx.fill();
            ctx.lineWidth = 2.2;
            ctx.strokeStyle = s.color;
            ctx.stroke();
        });
    });
}

canvas.addEventListener("mousemove", (e) => {
    const rect    = canvas.getBoundingClientRect();
    const mx      = e.clientX - rect.left;
    const padLeft = 38, padRight = 18;
    const plotW   = rect.width - padLeft - padRight;

    const idx = Math.round(((mx - padLeft) / plotW) * 11);
    if (idx < 0 || idx > 11) {
        hoverIdx = -1;
        tooltip.style.display = "none";
        gambarKurva();
        return;
    }

    hoverIdx = idx;
    gambarKurva();

    const d = dataRekap[idx];
    tooltip.innerHTML = `
        <strong>${d.nama}</strong><br>
        🟠 To Do: <b>${d.todo}</b><br>
        🔵 In Progress: <b>${d.progress}</b><br>
        🟢 Done: <b>${d.done}</b>
    `;
    tooltip.style.display = "block";

    const tipX = Math.min(rect.width - tooltip.offsetWidth - 8, Math.max(8, mx + 12));
    const tipY = Math.max(8, (e.clientY - rect.top) - tooltip.offsetHeight - 10);
    tooltip.style.left = tipX + "px";
    tooltip.style.top  = tipY + "px";
});

canvas.addEventListener("mouseleave", () => {
    hoverIdx = -1;
    tooltip.style.display = "none";
    gambarKurva();
});

window.addEventListener("resize", gambarKurva);
gambarKurva();
</script>

</body>
</html>