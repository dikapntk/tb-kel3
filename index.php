<?php
declare(strict_types=1);
session_start();

const PEMILIK = "Kelompok 3 - Antrean Puskesmas";
const VERSI = "2.0";

function db(int $t = 5): PDO {
    $u = parse_url((string) getenv("DATABASE_URL"));
    parse_str($u["query"] ?? "", $q);
    $dsn = sprintf("pgsql:host=%s;port=%d;dbname=%s", $u["host"] ?? "", $u["port"] ?? 5432, ltrim($u["path"] ?? "", "/"));
    if (!empty($q["sslmode"]) && is_string($q["sslmode"])) $dsn .= ";sslmode=" . $q["sslmode"];
    $pdo = new PDO($dsn, urldecode($u["user"] ?? ""), urldecode($u["pass"] ?? ""), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => $t,
    ]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS tamu (id serial PRIMARY KEY, nama text NOT NULL, waktu timestamptz DEFAULT now())");
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (id serial PRIMARY KEY, nama text NOT NULL, email text UNIQUE NOT NULL, password_hash text NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS berkas (id serial PRIMARY KEY, user_email text NOT NULL, nama_asli text NOT NULL, ukuran int NOT NULL, uploaded_at timestamptz DEFAULT now())");
    return $pdo;
}

/** @param array<string, mixed> $d */
function json(array $d, int $code = 200): void {
    http_response_code($code); header("Content-Type: application/json"); echo (string) json_encode($d);
}

function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, "UTF-8"); }

function page(string $title, string $menu, string $body): void {
    $user = is_string($_SESSION["user_nama"] ?? null) ? $_SESSION["user_nama"] : null;
    $nav = $user !== null
        ? '<a href="/dasbor" class="' . ($menu === "dasbor" ? "act" : "") . '">Dasbor</a>'
          . '<a href="/buku-tamu" class="' . ($menu === "tamu" ? "act" : "") . '">Buku tamu</a>'
          . '<a href="/berkas" class="' . ($menu === "berkas" ? "act" : "") . '">Berkas</a>'
          . '</div><div class="r"><span>' . e($user) . '</span><form method="post" action="/logout"><button class="out">Keluar</button></form>'
        : '</div><div class="r"><a href="/login">Masuk</a><a href="/register" class="btn">Daftar</a>';
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>' . e($title) . '</title><style>
        *{box-sizing:border-box;margin:0;padding:0;font-family:system-ui,sans-serif}body{background:#f3f4f6;color:#111827}
        .nav{background:#fff;border-bottom:1px solid #e5e7eb;padding:0 24px}.in{max-width:1050px;margin:auto;height:60px;display:flex;justify-content:space-between;align-items:center}
        .l{display:flex;gap:24px;align-items:center;height:100%}.l a{text-decoration:none;color:#6b7280;font-size:14px;display:flex;align-items:center;height:100%;border-bottom:2px solid transparent}
        .l a.act{color:#111827;border-bottom-color:#6366f1;font-weight:600}.logo{font-weight:800;color:#1f2937!important;font-size:17px!important}
        .r{display:flex;gap:14px;align-items:center;font-size:14px}.r a{text-decoration:none;color:#374151}
        .out{background:none;border:1px solid #d1d5db;padding:5px 10px;border-radius:6px;cursor:pointer}
        .sub{background:#fff;border-bottom:1px solid #e5e7eb;padding:18px 24px}.sub h1{max-width:1050px;margin:auto;font-size:19px}
        .wrap{max-width:1050px;margin:28px auto;padding:0 24px}.card{background:#fff;padding:22px;border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,.05);margin-bottom:18px}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}.card a{text-decoration:none;color:inherit;display:block}
        label{display:block;font-size:14px;margin:12px 0 5px}input[type=text],input[type=email],input[type=password]{width:100%;max-width:400px;padding:8px 12px;border:1px solid #d1d5db;border-radius:6px}
        .btn{background:#1f2937;color:#fff!important;border:none;padding:9px 16px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;margin-top:12px;display:inline-block}
        table{width:100%;border-collapse:collapse;font-size:14px}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #e5e7eb}
        .err{background:#fef2f2;color:#991b1b;padding:10px;border-radius:6px;margin-bottom:12px;font-size:14px}
        .ok{background:#ecfdf5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:12px;font-size:14px}
        .box{max-width:420px;margin:36px auto;background:#fff;padding:24px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1)}
        .mut{color:#6b7280;font-size:13px;margin-top:6px}
    </style></head><body><nav class="nav"><div class="in"><div class="l"><a class="logo" href="/">&#9635; Puskesmas</a>' . $nav . '</div></div></nav>'
    . '<div class="sub"><h1>' . e($title) . '</h1></div><div class="wrap">' . $body . '</div></body></html>';
}

$path = (string) parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH);
$method = $_SERVER["REQUEST_METHOD"] ?? "GET";

if ($path === "/healthz") { json(["status" => "ok"]); exit; }
if ($path === "/health") {
    try { db(3)->query("SELECT 1"); json(["status" => "ok", "db" => "ok"]); }
    catch (Throwable $e) { json(["status" => "error", "db" => "gagal"], 503); }
    exit;
}
if ($path === "/lambat") {
    $pdo = db(); $pdo->query("SELECT pg_sleep(0.3)");
    $n = (int) $pdo->query("SELECT count(*) FROM tamu")->fetchColumn();
    error_log("laporan lambat dibuat, $n tamu"); json(["tamu" => $n]); exit;
}
if ($path === "/register") {
    $err = "";
    if ($method === "POST") {
        $nama = is_string($_POST["nama"] ?? null) ? trim($_POST["nama"]) : "";
        $email = is_string($_POST["email"] ?? null) ? strtolower(trim($_POST["email"])) : "";
        $pass = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
        if ($nama === "" || $email === "" || strlen($pass) < 6) $err = "Semua kolom wajib diisi (password min. 6 karakter).";
        else {
            try {
                db()->prepare("INSERT INTO users (nama,email,password_hash) VALUES (?,?,?)")->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
                $_SESSION["user_nama"] = $nama; $_SESSION["user_email"] = $email;
                header("Location: /dasbor", true, 302); exit;
            } catch (Throwable $e) { $err = "Email sudah terdaftar."; }
        }
    }
    $h = '<div class="box">' . ($err !== "" ? '<div class="err">' . e($err) . '</div>' : '')
       . '<form method="post"><label>Nama</label><input type="text" name="nama" required><label>Email</label><input type="email" name="email" required>'
       . '<label>Password</label><input type="password" name="password" required><br><button class="btn">Daftar</button></form></div>';
    page("Daftar Akun", "", $h); exit;
}
if ($path === "/login") {
    $err = "";
    if ($method === "POST") {
        $email = is_string($_POST["email"] ?? null) ? strtolower(trim($_POST["email"])) : "";
        $pass = is_string($_POST["password"] ?? null) ? $_POST["password"] : "";
        $st = db()->prepare("SELECT nama,email,password_hash FROM users WHERE email=?"); $st->execute([$email]);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (is_array($r) && is_string($r["password_hash"] ?? null) && password_verify($pass, $r["password_hash"])) {
            $_SESSION["user_nama"] = (string) ($r["nama"] ?? ""); $_SESSION["user_email"] = (string) ($r["email"] ?? "");
            header("Location: /dasbor", true, 302); exit;
        }
        $err = "Email atau password salah.";
    }
    $h = '<div class="box">' . ($err !== "" ? '<div class="err">' . e($err) . '</div>' : '')
       . '<form method="post"><label>Email</label><input type="email" name="email" required><label>Password</label><input type="password" name="password" required>'
       . '<br><button class="btn">Masuk</button></form><p class="mut">Belum punya akun? <a href="/register">Daftar</a></p></div>';
    page("Masuk", "", $h); exit;
}
if ($path === "/logout" && $method === "POST") { session_destroy(); header("Location: /login", true, 302); exit; }
if ($path === "/dasbor") {
    if (!is_string($_SESSION["user_nama"] ?? null)) { header("Location: /login", true, 302); exit; }
    $h = '<div class="card">Halo, <strong>' . e($_SESSION["user_nama"]) . '</strong>. Anda sudah masuk.<p class="mut">' . e(PEMILIK) . '</p></div>'
       . '<div class="grid"><div class="card"><a href="/buku-tamu"><strong>Buku tamu</strong><p class="mut">Daftar dan formulir antrean tamu.</p></a></div>'
       . '<div class="card"><a href="/berkas"><strong>Berkas</strong><p class="mut">Unggah gambar (JPG/PNG) atau PDF maks. 2 MB.</p></a></div></div>';
    page("Dasbor", "dasbor", $h); exit;
}
if ($path === "/berkas") {
    if (!is_string($_SESSION["user_email"] ?? null)) { header("Location: /login", true, 302); exit; }
    $msg = ""; $err = "";
    if ($method === "POST" && isset($_FILES["berkas"]) && is_array($_FILES["berkas"])) {
        $f = $_FILES["berkas"]; $sz = is_int($f["size"] ?? null) ? $f["size"] : 0;
        $tmp = is_string($f["tmp_name"] ?? null) ? $f["tmp_name"] : "";
        $mime = ($tmp !== "" && is_file($tmp)) ? (string) mime_content_type($tmp) : "";
        if ($sz <= 0 || $sz > 2 * 1024 * 1024) $err = "Ukuran berkas wajib 1 byte - 2 MB.";
        elseif (!in_array($mime, ["image/jpeg", "image/png", "application/pdf"], true)) $err = "Format wajib JPG, PNG, atau PDF.";
        else {
            db()->prepare("INSERT INTO berkas (user_email,nama_asli,ukuran) VALUES (?,?,?)")->execute([$_SESSION["user_email"], basename((string) ($f["name"] ?? "file")), $sz]);
            $msg = "Berkas berhasil diunggah.";
        }
    }
    $st = db()->prepare("SELECT nama_asli,ukuran,uploaded_at FROM berkas WHERE user_email=? ORDER BY id DESC");
    $st->execute([$_SESSION["user_email"]]); $list = $st->fetchAll(PDO::FETCH_ASSOC);
    $rows = count($list) === 0 ? '<tr><td colspan="3" class="mut">Belum ada berkas.</td></tr>' : '';
    foreach ($list as $fl) $rows .= '<tr><td>' . e((string) $fl["nama_asli"]) . '</td><td>' . round(((int) $fl["ukuran"]) / 1024, 1) . ' KB</td><td>' . e(date("d-m-Y H:i", strtotime((string) $fl["uploaded_at"]))) . '</td></tr>';
    $h = '<div class="card">' . ($msg !== "" ? '<div class="ok">' . e($msg) . '</div>' : '') . ($err !== "" ? '<div class="err">' . e($err) . '</div>' : '')
       . '<form method="post" enctype="multipart/form-data"><label>Pilih berkas (JPG, PNG, atau PDF, maks. 2 MB)</label><input type="file" name="berkas" required><br><button class="btn">UNGGAH</button></form></div>'
       . '<div class="card"><table><tr><th>Nama</th><th>Ukuran</th><th>Diunggah</th></tr>' . $rows . '</table></div>';
    page("Berkas saya", "berkas", $h); exit;
}
if ($path === "/tamu" && $method === "POST") {
    $nama = is_string($_POST["nama"] ?? null) ? trim($_POST["nama"]) : "";
    if ($nama === "") { http_response_code(400); echo "nama wajib diisi"; exit; }
    db()->prepare("INSERT INTO tamu (nama) VALUES (?)")->execute([$nama]);
    header("Location: " . (is_string($_SESSION["user_nama"] ?? null) ? "/buku-tamu" : "/"), true, 302); exit;
}
if ($path === "/" || $path === "/buku-tamu") {
    $list = db()->query("SELECT nama,waktu FROM tamu ORDER BY id DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
    $rows = count($list) === 0 ? '<tr><td colspan="2" class="mut">Belum ada data.</td></tr>' : '';
    foreach ($list as $r) $rows .= '<tr><td>' . e((string) $r["nama"]) . '</td><td>' . e(date("d-m H:i", strtotime((string) $r["waktu"]))) . '</td></tr>';
    $h = '<div class="card"><form method="post" action="/tamu"><label>Nama Pasien / Tamu</label><input type="text" name="nama" required><br><button class="btn">Simpan</button></form><p class="mut">versi ' . VERSI . ' · server ' . e((string) gethostname()) . '</p></div>'
       . '<div class="card"><table><tr><th>Nama</th><th>Waktu</th></tr>' . $rows . '</table></div>';
    page("Buku tamu", "tamu", $h); exit;
}
http_response_code(404); echo "Halaman tidak ditemukan";
