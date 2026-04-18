<?php
// ============================================================
//  test_koneksi.php  —  Taruh di folder thors_printing/
//  Buka: http://localhost/thors_printing/test_koneksi.php
// ============================================================

header('Content-Type: text/html; charset=utf-8');

echo "<style>
  body{font-family:monospace;background:#111;color:#eee;padding:24px;}
  .ok  {color:#4ade80;} .err{color:#f87171;} .warn{color:#fbbf24;}
  h2{color:#f5c842;margin:20px 0 8px;}
  pre{background:#1e1e1e;padding:12px;border-radius:6px;font-size:.85rem;overflow:auto;}
  hr{border-color:#333;margin:20px 0;}
</style>";

echo "<h1 style='color:#f5c842'>🔍 Diagnosis Thors Printing</h1>";

// ── 1. Versi PHP ──
echo "<h2>1. PHP Version</h2>";
echo "<p class='ok'>✅ PHP " . phpversion() . " berjalan</p>";

// ── 2. Ekstensi PDO ──
echo "<h2>2. Ekstensi PDO MySQL</h2>";
if (extension_loaded('pdo_mysql')) {
    echo "<p class='ok'>✅ pdo_mysql aktif</p>";
} else {
    echo "<p class='err'>❌ pdo_mysql TIDAK aktif! Aktifkan di php.ini</p>";
}

// ── 3. File config.php ──
echo "<h2>3. File config.php</h2>";
$configPath = __DIR__ . '/config.php';
if (file_exists($configPath)) {
    echo "<p class='ok'>✅ config.php ditemukan di: $configPath</p>";
} else {
    echo "<p class='err'>❌ config.php TIDAK ditemukan di: $configPath</p>";
    echo "<p class='warn'>→ Pastikan config.php ada di folder yang sama</p>";
}

// ── 4. Koneksi Database ──
echo "<h2>4. Koneksi ke Database</h2>";
// Tulis manual di sini (tidak require config.php agar isolasi error)
$host = 'localhost';
$user = 'root';
$pass = '';        // ← ganti kalau password MySQL kamu beda
$db   = 'thors_printing';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user, $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "<p class='ok'>✅ Koneksi ke database <strong>$db</strong> berhasil!</p>";

    // ── 5. Cek tabel-tabel ──
    echo "<h2>5. Tabel yang Ada</h2>";
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $required = ['pelanggan','produk','pesanan','detail_pesanan','pembayaran'];
    foreach ($required as $t) {
        if (in_array($t, $tables)) {
            $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
            echo "<p class='ok'>✅ $t — $count baris</p>";
        } else {
            echo "<p class='err'>❌ Tabel <strong>$t</strong> TIDAK ADA → jalankan thors_printing.sql dulu!</p>";
        }
    }

    // ── 6. Cek file API ──
    echo "<h2>6. File API PHP</h2>";
    $apiFiles = [
        'api/submit_pesanan.php',
        'api/konfirmasi_bayar.php',
        'api/lacak_pesanan.php',
    ];
    foreach ($apiFiles as $f) {
        $path = __DIR__ . '/' . $f;
        if (file_exists($path)) {
            echo "<p class='ok'>✅ $f ditemukan</p>";
        } else {
            echo "<p class='err'>❌ $f TIDAK DITEMUKAN</p>";
        }
    }

    // ── 7. Test insert dummy ──
    echo "<h2>7. Test Insert ke Tabel pesanan</h2>";
    try {
        // Cek ada pelanggan dummy dulu
        $pdo->exec("INSERT IGNORE INTO pelanggan (nama, no_WA, alamat) VALUES ('TEST_USER', '08000000000', 'Test Alamat')");
        $testPelanggan = $pdo->query("SELECT id_pelanggan FROM pelanggan WHERE no_WA='08000000000'")->fetchColumn();

        $pdo->prepare(
            "INSERT INTO pesanan (tgl_pesanan, id_pelanggan, total_harga, deadline, status_pesanan, catatan)
             VALUES (CURDATE(), ?, 1000, CURDATE(), 'Menunggu Pembayaran', 'TEST - hapus ini')"
        )->execute([$testPelanggan]);

        $newId = $pdo->lastInsertId();
        echo "<p class='ok'>✅ Insert berhasil! id_pesanan = $newId</p>";

        // Hapus data test
        $pdo->exec("DELETE FROM pesanan   WHERE catatan = 'TEST - hapus ini'");
        $pdo->exec("DELETE FROM pelanggan WHERE no_WA  = '08000000000'");
        echo "<p class='warn'>🧹 Data test sudah dihapus otomatis</p>";

    } catch (Exception $e) {
        echo "<p class='err'>❌ Insert gagal: " . $e->getMessage() . "</p>";
    }

} catch (PDOException $e) {
    echo "<p class='err'>❌ Koneksi GAGAL: " . $e->getMessage() . "</p>";
    echo "<pre>Host  : $host\nUser  : $user\nDB    : $db\n\nSolusi:\n";
    if (str_contains($e->getMessage(), 'Access denied')) {
        echo "→ Username/password MySQL salah.\n  Ganti \$user dan \$pass di file ini sesuai XAMPP kamu.";
    } elseif (str_contains($e->getMessage(), 'Unknown database')) {
        echo "→ Database '$db' belum dibuat.\n  Jalankan file thors_printing.sql di phpMyAdmin.";
    } elseif (str_contains($e->getMessage(), 'Connection refused')) {
        echo "→ MySQL belum jalan. Aktifkan MySQL di XAMPP Control Panel.";
    } else {
        echo "→ " . $e->getMessage();
    }
    echo "</pre>";
}

// ── 8. URL API yang dipakai HTML ──
echo "<h2>8. URL API yang Harus Dipakai di HTML</h2>";
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host2 = $_SERVER['HTTP_HOST'];
$folder = dirname($_SERVER['REQUEST_URI']);
$baseUrl = rtrim("$proto://$host2$folder", '/');
echo "<pre>BASE_URL yang benar untuk HTML kamu:\n<span style='color:#f5c842'>const BASE_URL = '$baseUrl';</span></pre>";
echo "<p class='warn'>⚠️ Salin BASE_URL di atas ke pesanan.html, pembayaran.html, dan lacak.html</p>";

echo "<hr><p style='color:#555;font-size:.8rem'>Hapus file ini setelah selesai diagnosa.</p>";
?>
