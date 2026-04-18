<?php
// ============================================================
//  api/konfirmasi_bayar.php
//  Method : POST
//  Dipanggil dari: pembayaran.html  →  konfirmasi()
//
//  Body JSON:
//  {
//    "id_pesanan"  : 7,
//    "metode_bayar": "qris",   // qris | transfer | cash
//    "total_bayar" : 225000
//  }
// ============================================================

require_once __DIR__ . '/../config.php';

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

if (empty($body['id_pesanan']) || empty($body['metode_bayar'])) {
    jsonResponse(['success' => false, 'message' => 'id_pesanan dan metode_bayar wajib ada.'], 422);
}

$pdo = getDB();

try {
    $pdo->beginTransaction();

    // Periksa pesanan ada
    $stmt = $pdo->prepare('SELECT id_pesanan, total_harga FROM pesanan WHERE id_pesanan = ?');
    $stmt->execute([$body['id_pesanan']]);
    $pesanan = $stmt->fetch();

    if (!$pesanan) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => 'Pesanan tidak ditemukan.'], 404);
    }

    $totalBayar = $body['total_bayar'] ?? $pesanan['total_harga'];

    // Insert ke tabel pembayaran
    $pdo->prepare(
        'INSERT INTO pembayaran (id_pesanan, tgl_bayar, total_bayar, metode_bayar, status_pembayaran)
         VALUES (?, CURDATE(), ?, ?, "Lunas")'
    )->execute([$body['id_pesanan'], $totalBayar, $body['metode_bayar']]);

    $kode_bayar = (int) $pdo->lastInsertId();

    // Update status pesanan → Produksi
    $pdo->prepare(
        'UPDATE pesanan SET status_pesanan = "Produksi" WHERE id_pesanan = ?'
    )->execute([$body['id_pesanan']]);

    $pdo->commit();

    jsonResponse([
        'success'    => true,
        'kode_bayar' => $kode_bayar,
        'id_pesanan' => (int) $body['id_pesanan'],
        'status'     => 'Produksi',
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
