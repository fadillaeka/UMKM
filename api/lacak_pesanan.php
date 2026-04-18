<?php
// ============================================================
//  api/lacak_pesanan.php
//  Method : GET
//  Dipanggil dari: lacak.html  →  cariPesanan()
//
//  Query: ?no_WA=081234567890
// ============================================================

require_once __DIR__ . '/../config.php';

header('Access-Control-Allow-Origin: *');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

$noWA = trim($_GET['no_WA'] ?? '');
if (!$noWA) {
    jsonResponse(['success' => false, 'message' => 'no_WA wajib diisi.'], 422);
}

// Normalisasi nomor WA
$noWA = preg_replace('/\D/', '', $noWA);
if (str_starts_with($noWA, '62')) $noWA = '0' . substr($noWA, 2);
if (!str_starts_with($noWA, '0'))  $noWA = '0' . $noWA;

$pdo = getDB();

// Cari pelanggan
$stmt = $pdo->prepare('SELECT id_pelanggan, nama FROM pelanggan WHERE no_WA = ?');
$stmt->execute([$noWA]);
$pelanggan = $stmt->fetch();

if (!$pelanggan) {
    jsonResponse(['success' => true, 'pesanan' => [], 'message' => 'Belum ada pesanan.']);
}

// Ambil semua pesanan + detail + produk + pembayaran
$stmt = $pdo->prepare('
    SELECT
        p.id_pelanggan,
        ps.id_pesanan,
        ps.tgl_pesanan,
        ps.total_harga,
        ps.deadline,
        ps.status_pesanan,
        ps.catatan,
        dp.jumlah,
        dp.ukuran,
        dp.subtotal,
        pr.nama_produk,
        pr.harga,
        py.metode_bayar,
        py.status_pembayaran,
        py.kode_bayar
    FROM pesanan ps
    JOIN pelanggan p    ON p.id_pelanggan  = ps.id_pelanggan
    JOIN detail_pesanan dp ON dp.id_pesanan = ps.id_pesanan
    JOIN produk pr      ON pr.id_produk    = dp.id_produk
    LEFT JOIN pembayaran py ON py.id_pesanan = ps.id_pesanan
    WHERE p.no_WA = ?
    ORDER BY ps.tgl_pesanan DESC, ps.id_pesanan DESC
');
$stmt->execute([$noWA]);
$rows = $stmt->fetchAll();

// Format untuk frontend (mirip struktur localStorage lama)
$pesanan = [];
foreach ($rows as $row) {
    $statusBayar = $row['status_pembayaran'] ?? 'Menunggu';
    $status = match($row['status_pesanan']) {
        'Menunggu Pembayaran' => 'Bayar Dulu',
        'Selesai'             => 'Selesai',
        default               => 'Produksi',
    };

    $pesanan[] = [
        'id'          => 'TP' . $row['id_pesanan'],
        'id_pesanan'  => (int) $row['id_pesanan'],
        'produk'      => $row['nama_produk'],
        'ukuran'      => $row['ukuran'] ?? '',
        'jumlah'      => (int) $row['jumlah'],
        'satuan'      => '',   // bisa dikembangkan
        'deadline'    => $row['deadline'],
        'deskripsi'   => $row['catatan'] ?? '',
        'metode'      => $row['metode_bayar'] ?? '',
        'total'       => (float) $row['total_harga'],
        'status'      => $status,
        'wa'          => $noWA,
        'nama'        => $pelanggan['nama'],
    ];
}

jsonResponse(['success' => true, 'pesanan' => $pesanan]);
