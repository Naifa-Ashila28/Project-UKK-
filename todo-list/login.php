<?php
/* =========================================
   1. KONEKSI DATABASE & SESSION
   ========================================= */

session_start();

// Jika sudah login, langsung ke halaman utama
if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit;
}

$koneksi = new mysqli("localhost", "root", "", "todo_app");

if ($koneksi->connect_error) {
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

$error   = "";
$success = "";
$mode    = $_GET["mode"] ?? "login"; // mode: login atau register


/* =========================================
   2. PROSES LOGIN DAN REGISTER
   ========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";


    // Proses Register
    if ($aksi === "register") {
        $nama     = trim($_POST["nama"] ?? "");
        $email    = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $konfirm  = $_POST["konfirm"] ?? "";

        if ($nama === "" || $email === "" || $password === "") {
            $error = "Semua kolom wajib diisi.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format email tidak valid.";

        } elseif (strlen($password) < 6) {
            $error = "Password minimal 6 karakter.";

        } elseif ($password !== $konfirm) {
            $error = "Password dan konfirmasi tidak sama.";

        } else {
            // Cek apakah email sudah terdaftar
            $cek = $koneksi->prepare("SELECT id FROM users WHERE email = ?");
            $cek->bind_param("s", $email);
            $cek->execute();
            $cek->store_result();

            if ($cek->num_rows > 0) {
                $error = "Email sudah terdaftar. Silakan login.";
            } else {
                // Simpan user baru dengan password yang sudah di-hash
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $koneksi->prepare(
                    "INSERT INTO users (nama, email, password) VALUES (?, ?, ?)"
                );
                $stmt->bind_param("sss", $nama, $email, $hash);
                $stmt->execute();

                $success = "Akun berhasil dibuat! Silakan login.";
                $mode    = "login";
            }
        }
    }


    // Proses Login
    if ($aksi === "login") {
        $email    = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($email === "" || $password === "") {
            $error = "Email dan password wajib diisi.";
        } else {
            $stmt = $koneksi->prepare(
                "SELECT id, nama, password FROM users WHERE email = ?"
            );
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user   = $result->fetch_assoc();

            if ($user && password_verify($password, $user["password"])) {
                // Login berhasil - simpan ke session
                $_SESSION["user_id"]        = $user["id"];
                $_SESSION["user_nama"]      = $user["nama"];
                $_SESSION["just_logged_in"] = true;

                header("Location: index.php");
                exit;
            } else {
                $error = "Email atau password salah.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Taskly</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 24px;
        }
        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 36px 32px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 8px 32px rgba(240,98,146,0.15);
        }
        .auth-brand {
            font-size: 26px;
            font-weight: 800;
            color: #c2185b;
            margin-bottom: 6px;
        }
        .auth-brand span { color: #f48fb1; }
        .auth-subtitle {
            color: #ad6480;
            font-size: 14px;
            margin-bottom: 28px;
        }
        .auth-tabs {
            display: flex;
            margin-bottom: 24px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #f8bbd9;
        }
        .auth-tabs a {
            flex: 1;
            text-align: center;
            padding: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            color: #ad6480;
            background: white;
            transition: background .2s, color .2s;
        }
        .auth-tabs a.active {
            background: #e91e8c;
            color: white;
        }
        .auth-form {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .auth-form label {
            font-size: 13px;
            font-weight: bold;
            color: #3d1a2e;
            margin-bottom: 4px;
            display: block;
        }
        .auth-form input {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #f8bbd9;
            border-radius: 10px;
            font-size: 14px;
        }
        .auth-form input:focus {
            outline: none;
            border-color: #e91e8c;
        }
        .auth-form button {
            width: 100%;
            padding: 14px;
            font-size: 15px;
            margin-top: 4px;
        }
        .alert {
            padding: 12px 14px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 8px;
        }
        .alert-error   { background: #fce4ec; color: #c2185b; }
        .alert-success { background: #e8f5e9; color: #2e7d32; }
    </style>
</head>
<body>

<div class="auth-card">

    <div class="auth-brand">✦ taskly<span>.</span></div>
    <p class="auth-subtitle">Rencanakan harimu dengan lebih baik.</p>

    <div class="auth-tabs">
        <a href="login.php?mode=login"
           class="<?php echo $mode === 'login' ? 'active' : ''; ?>">Login</a>
        <a href="login.php?mode=register"
           class="<?php echo $mode === 'register' ? 'active' : ''; ?>">Daftar</a>
    </div>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>


    <?php if ($mode === "login"): ?>

        <form method="POST" class="auth-form">
            <input type="hidden" name="aksi" value="login">

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       placeholder="nama@email.com" required>
            </div>

            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Masukkan password" required>
            </div>

            <button type="submit">Masuk</button>
        </form>

    <?php else: ?>

        <form method="POST" class="auth-form">
            <input type="hidden" name="aksi" value="register">

            <div>
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama"
                       placeholder="Nama kamu" required>
            </div>

            <div>
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       placeholder="nama@email.com" required>
            </div>

            <div>
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       placeholder="Minimal 6 karakter" required minlength="6">
            </div>

            <div>
                <label for="konfirm">Konfirmasi Password</label>
                <input type="password" id="konfirm" name="konfirm"
                       placeholder="Ulangi password" required>
            </div>

            <button type="submit">Buat Akun</button>
        </form>

    <?php endif; ?>

</div>

</body>
</html>
