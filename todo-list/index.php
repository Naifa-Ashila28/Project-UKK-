<?php

/* =========================================
   1. SESSION & AUTENTIKASI
   ========================================= */

session_start();

// Jika belum login, arahkan ke halaman login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$namaUser     = $_SESSION["user_nama"] ?? "User";
$userId       = (int) $_SESSION["user_id"];
$justLoggedIn = !empty($_SESSION["just_logged_in"]);
unset($_SESSION["just_logged_in"]);


/* =========================================
   2. KONEKSI DATABASE
   ========================================= */

$koneksi = new mysqli("localhost", "root", "", "todo_app");

if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}


/* =========================================
   3. PROSES CRUD DAN PINDAH STATUS
   ========================================= */

// Memeriksa apakah ada data yang dikirim melalui form
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    // Proses tambah dan edit tugas
    if ($aksi === "tambah" || $aksi === "edit") {
        $judul     = trim($_POST["judul"] ?? "");
        $deskripsi = trim($_POST["deskripsi"] ?? "");
        $tanggal   = $_POST["tanggal"] ?: null;

        // Memastikan judul tidak kosong dan minimal 3 karakter
        if ($judul !== "" && strlen($judul) >= 3) {

            if ($aksi === "tambah") {
                // Menambahkan tugas baru ke database (dengan user_id dan deskripsi)
                $stmt = $koneksi->prepare(
                    "INSERT INTO tasks (user_id, judul, deskripsi, tanggal) VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param("isss", $userId, $judul, $deskripsi, $tanggal);

            } else {
                // Memperbarui data tugas - pastikan milik user ini
                $id = (int) $_POST["id"];

                $stmt = $koneksi->prepare(
                    "UPDATE tasks SET judul = ?, deskripsi = ?, tanggal = ? WHERE id = ? AND user_id = ?"
                );

                $stmt->bind_param("sssii", $judul, $deskripsi, $tanggal, $id, $userId);
            }

            $stmt->execute();
        }

        // Kembali ke halaman utama setelah proses selesai
        header("Location: index.php");
        exit;
    }

    // Proses menghapus tugas - pastikan milik user ini
    if ($aksi === "hapus") {
        $id = (int) $_POST["id"];

        $stmt = $koneksi->prepare(
            "DELETE FROM tasks WHERE id = ? AND user_id = ?"
        );

        $stmt->bind_param("ii", $id, $userId);
        $stmt->execute();

        header("Location: index.php");
        exit;
    }

    // Memperbarui status tugas ketika kartu dipindahkan
    if ($aksi === "pindah") {
        $id     = (int) $_POST["id"];
        $status = $_POST["status"] ?? "todo";

        // Memastikan status yang dikirim sesuai pilihan
        $daftarStatus = ["todo", "progress", "done"];

        if (in_array($status, $daftarStatus, true)) {
            $stmt = $koneksi->prepare(
                "UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?"
            );

            $stmt->bind_param("sii", $status, $id, $userId);
            $stmt->execute();
        }

        exit("OK");
    }
}


/* =========================================
   4. MENGAMBIL DATA TUGAS UNTUK DIEDIT
   ========================================= */

// Memeriksa apakah pengguna memilih tombol Edit
$editTask = null;

if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];

    // Ambil tugas hanya jika milik user yang sedang login
    $stmt = $koneksi->prepare(
        "SELECT * FROM tasks WHERE id = ? AND user_id = ?"
    );

    $stmt->bind_param("ii", $id, $userId);
    $stmt->execute();

    // Mengambil data tugas yang dipilih
    $editTask = $stmt->get_result()->fetch_assoc();
}


/* =========================================
   5. PENCARIAN DAN PENGELOMPOKAN TUGAS
   ========================================= */

// Mengambil kata kunci pencarian
$kataKunci = trim($_GET["q"] ?? "");

// Mengambil tugas milik user ini saja
if ($kataKunci !== "") {
    $stmt = $koneksi->prepare(
        "SELECT * FROM tasks WHERE user_id = ? AND judul LIKE ? ORDER BY id DESC"
    );

    $keyword = "%" . $kataKunci . "%";
    $stmt->bind_param("is", $userId, $keyword);
    $stmt->execute();

    $hasil = $stmt->get_result();

} else {
    $stmt = $koneksi->prepare(
        "SELECT * FROM tasks WHERE user_id = ? ORDER BY id DESC"
    );

    $stmt->bind_param("i", $userId);
    $stmt->execute();

    $hasil = $stmt->get_result();
}

// Menyiapkan kelompok tugas berdasarkan status
$tugas = [
    "todo"     => [],
    "progress" => [],
    "done"     => []
];

// Memasukkan setiap tugas ke kelompok statusnya
while ($baris = $hasil->fetch_assoc()) {
    $tugas[$baris["status"]][] = $baris;
}

// Menghitung jumlah seluruh tugas yang ditampilkan
$total = count($tugas["todo"])
       + count($tugas["progress"])
       + count($tugas["done"]);

?>

<!-- =========================================
     5. STRUKTUR HTML DAN HEADER
     ========================================= -->

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taskly - To Do List</title>

    <!-- Menghubungkan halaman dengan file CSS -->
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

<div class="container">

    <!-- Header berisi logo, tanggal, dan info user -->
    <header>
        <div class="brand">✦ taskly<span>.</span></div>

        <div style="display:flex; align-items:center; gap:14px; flex-wrap:wrap;">

            <div class="date"><?= date("l, d F Y") ?></div>

            <!-- Tombol menuju pusat halaman rekap -->
            <a href="rekap.php"
               style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold;
                      background:#fce4ec; padding:7px 14px; border-radius:8px;">
                📊 Rekap
            </a>

            <span style="color:#ad6480; font-size:14px;">
                👋 <?= htmlspecialchars($namaUser) ?>
            </span>

            <a href="logout.php"
               style="font-size:13px; color:#e91e8c; text-decoration:none; font-weight:bold;
                      background:#fce4ec; padding:7px 14px; border-radius:8px;">
                Logout
            </a>

        </div>
    </header>


    <!-- =========================================
         6. INTRO DAN JUMLAH TUGAS
         ========================================= -->

    <section class="intro">
        <div>
            <p class="small-title">MY PERSONAL PLANNER</p>
            <h1>Rencanakan harimu<span>!</span></h1>
            <p class="muted">Satu langkah kecil setiap hari.</p>
        </div>

        <!-- Menampilkan jumlah seluruh tugas -->
        <div class="total-box">
            <strong><?= $total ?></strong>
            <span>Total tugas</span>
        </div>
    </section>


    <!-- =========================================
         7. FORM TAMBAH DAN EDIT TUGAS
         ========================================= -->

    <section class="form-card">
        <h2><?= $editTask ? "Edit Tugas" : "Tambah Tugas Baru" ?></h2>

        <form method="POST" class="task-form">

            <!-- Menentukan apakah form melakukan tambah atau edit -->
            <input
                type="hidden"
                name="aksi"
                value="<?= $editTask ? "edit" : "tambah" ?>"
            >

            <?php if ($editTask): ?>
                <input
                    type="hidden"
                    name="id"
                    value="<?= $editTask["id"] ?>"
                >
            <?php endif; ?>

            <!-- Input judul tugas, deskripsi, dan tanggal -->
            <input
                type="text"
                name="judul"
                placeholder="Mau mengerjakan apa?"
                minlength="3"
                required
                value="<?= htmlspecialchars($editTask["judul"] ?? "") ?>"
            >

            <textarea
                name="deskripsi"
                placeholder="Tambahkan deskripsi tugas... (opsional)"
                rows="3"
            ><?= htmlspecialchars($editTask["deskripsi"] ?? "") ?></textarea>

            <div class="form-row">
                <input
                    type="date"
                    name="tanggal"
                    min="<?= date("Y-m-d") ?>"
                    value="<?= htmlspecialchars($editTask["tanggal"] ?? "") ?>"
                >

                <button type="submit">
                    <?= $editTask ? "Simpan Perubahan" : "+ Tambah Tugas" ?>
                </button>

                <!-- Tombol batal hanya muncul saat mengedit -->
                <?php if ($editTask): ?>
                    <a class="cancel" href="index.php">Batal</a>
                <?php endif; ?>
            </div>

        </form>

        <p class="hint">
            Judul tugas minimal 3 karakter. Tanggal boleh dikosongkan.
        </p>
    </section>


    <!-- =========================================
         8. FORM PENCARIAN TUGAS
         ========================================= -->

    <form method="GET" action="index.php" class="search-form">

        <input
            type="text"
            name="q"
            placeholder="Cari tugas..."
            value="<?= htmlspecialchars($kataKunci) ?>"
        >

        <button type="submit">Cari</button>

        <?php if ($kataKunci !== ""): ?>
            <a href="index.php" class="search-reset">Reset</a>
        <?php endif; ?>

    </form>


    <!-- =========================================
         9. BOARD DAN KOLOM STATUS TUGAS
         ========================================= -->

    <section class="board">

        <?php
        // Menentukan nama dan ikon setiap kolom status
        $kolom = [
            "todo" => ["To Do", "📝"],
            "progress" => ["In Progress", "⏳"],
            "done" => ["Done", "✅"]
        ];

        // Mengulang setiap kelompok untuk membuat kolom tugas
        foreach ($kolom as $status => $info):
        ?>

        <div class="column">

            <!-- Menampilkan nama kolom dan jumlah tugas -->
            <div class="column-title">
                <h2><?= $info[1] ?> <?= $info[0] ?></h2>
                <span><?= count($tugas[$status]) ?></span>
            </div>

            <!-- Tempat menampilkan kartu tugas sesuai status -->
            <div class="task-list" data-status="<?= $status ?>">

                <?php foreach ($tugas[$status] as $item): ?>

                <!-- Menampilkan satu kartu tugas -->
                <article
                    class="task"
                    draggable="true"
                    data-id="<?= $item["id"] ?>"
                >

                    <strong>
                        <?= htmlspecialchars($item["judul"]) ?>
                    </strong>

                    <?php if (!empty($item["deskripsi"])): ?>
                        <p class="task-desc">
                            <?= nl2br(htmlspecialchars($item["deskripsi"])) ?>
                        </p>
                    <?php endif; ?>

                    <p class="task-date">
                        📅
                        <?= $item["tanggal"]
                            ? date("d M Y", strtotime($item["tanggal"]))
                            : "Tanpa tanggal" ?>
                    </p>

                    <!-- Tombol untuk mengedit dan menghapus tugas -->
                    <div class="task-actions">

                        <a href="index.php?edit=<?= $item["id"] ?>">
                            Edit
                        </a>

                        <form
                            method="POST"
                            onsubmit="return confirm('Hapus tugas ini?')"
                        >

                            <input type="hidden" name="aksi" value="hapus">

                            <input
                                type="hidden"
                                name="id"
                                value="<?= $item["id"] ?>"
                            >

                            <button class="delete" type="submit">
                                Hapus
                            </button>

                        </form>

                    </div>

                </article>

                <?php endforeach; ?>

                <!-- Menampilkan pesan jika kolom belum memiliki tugas -->
                <?php if (count($tugas[$status]) === 0): ?>

                    <p class="empty">
                        <?= $kataKunci !== ""
                            ? "Tugas tidak ditemukan ✨"
                            : "Seret tugas ke sini ✨" ?>
                    </p>

                <?php endif; ?>

            </div>
        </div>

        <?php endforeach; ?>

    </section>


    <!-- =========================================
         10. FOOTER DAN JAVASCRIPT
         ========================================= -->

    <footer>Naifa Ashila Handoyo💜</footer>

</div>

<!-- Menghubungkan halaman dengan file JavaScript -->
<script src="assets/script.js?v=4"></script>
<?php if ($justLoggedIn): ?>
<script>
window.addEventListener("DOMContentLoaded", () => {
    if (typeof launchLoveConfetti === "function") {
        launchLoveConfetti(window.innerWidth * 0.35, window.innerHeight * 0.28);
        setTimeout(() => {
            launchLoveConfetti(window.innerWidth * 0.65, window.innerHeight * 0.28);
        }, 180);
    }
});
</script>
<?php endif; ?>

</body>
</html>