<?php
// ============================================================
//  api/submit_pesanan.php
//  Method : POST
//  Dipanggil dari: pesanan.html  →  submitPesanan()
//
//  Body JSON:
//  {
//    "nama"       : "Farhan",
//    "no_WA"      : "081234567890",
//    "alamat"     : "Jl. Contoh No. 1",
//    "nama_produk": "Poster",
//    "ukuran"     : "A3",
//    "jumlah"     : 5,
//    "deadline"   : "2025-08-10",
//    "catatan"    : "warna vivid"
//  }
// ============================================================

require_once __DIR__ . '/../config.php';

// Tangani preflight CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$body = getBody();

// Validasi field wajib
$required = ['nama', 'no_WA', 'alamat', 'nama_produk', 'jumlah'];
foreach ($required as $field) {
    if (empty($body[$field])) {
        jsonResponse(['success' => false, 'message' => "Field '$field' wajib diisi."], 422);
    }
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    // ── 1. Upsert pelanggan (insert atau ambil yang sudah ada) ──
    $wa = preg_replace('/\D/', '', $body['no_WA']); // normalisasi: angka saja
    if (str_starts_with($wa, '62')) $wa = '0' . substr($wa, 2);
    if (!str_starts_with($wa, '0')) $wa = '0' . $wa;

    $stmt = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE no_WA = ?');
    $stmt->execute([$wa]);
    $pelanggan = $stmt->fetch();

    if ($pelanggan) {
        $id_pelanggan = $pelanggan['id_pelanggan'];
        // Update nama & alamat jika berubah
        $pdo->prepare('UPDATE pelanggan SET nama = ?, alamat = ? WHERE id_pelanggan = ?')
            ->execute([$body['nama'], $body['alamat'], $id_pelanggan]);
    } else {
        $pdo->prepare('INSERT INTO pelanggan (nama, no_WA, alamat) VALUES (?, ?, ?)')
            ->execute([$body['nama'], $wa, $body['alamat']]);
        $id_pelanggan = (int) $pdo->lastInsertId();
    }

    // ── 2. Ambil id_produk & harga dari tabel produk ──
    $stmt = $pdo->prepare('SELECT id_produk, harga FROM produk WHERE nama_produk = ?');
    $stmt->execute([$body['nama_produk']]);
    $produk = $stmt->fetch();

    if (!$produk) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Produk tidak ditemukan.'], 404);
    }

    $jumlah   = (int)   $body['jumlah'];
    $subtotal = $produk['harga'] * $jumlah;

    // ── 3. Insert pesanan ──
    $deadline = !empty($body['deadline']) ? $body['deadline'] : null;
    $catatan  = $body['catatan'] ?? null;

    $pdo->prepare(
        'INSERT INTO pesanan (tgl_pesanan, id_pelanggan, total_harga, deadline, status_pesanan, catatan)
         VALUES (CURDATE(), ?, ?, ?, "Menunggu Pembayaran", ?)'
    )->execute([$id_pelanggan, $subtotal, $deadline, $catatan]);

    $id_pesanan = (int) $pdo->lastInsertId();

    // ── 4. Insert detail_pesanan ──
    $ukuran = $body['ukuran'] ?? null;

    $pdo->prepare(
        'INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, ukuran, subtotal)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$id_pesanan, $produk['id_produk'], $jumlah, $ukuran, $subtotal]);

    $pdo->commit();

    // Kembalikan data ke frontend
    jsonResponse([
        'success'     => true,
        'id_pesanan'  => $id_pesanan,
        'total'       => (float) $subtotal,
        'nama_produk' => $body['nama_produk'],
        'ukuran'      => $ukuran,
        'jumlah'      => $jumlah,
        'satuan'      => $body['satuan'] ?? '',
        'deadline'    => $deadline,
        'nama'        => $body['nama'],
        'no_WA'       => $wa,
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
