<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_bendahara();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/anggota/index.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$db = pdo();

// hanya akun berperan anggota yang masih aktif (bendahara tidak bisa terhapus)
$s = $db->prepare("SELECT id, nama FROM users WHERE id = ? AND role = 'anggota' AND aktif = 1");
$s->execute([$id]);
$u = $s->fetch();
if (!$u) { flash('danger', 'Anggota tidak ditemukan.'); redirect('/anggota/index.php'); }

// cek apakah anggota sudah punya transaksi (pembayaran lunas)
$c = $db->prepare("SELECT COUNT(*) FROM pembayaran_iuran WHERE user_id = ? AND status = 'lunas'");
$c->execute([$id]);

if ((int)$c->fetchColumn() === 0) {
    // belum ada transaksi: aman dihapus permanen (tagihan belum bayar ikut terhapus)
    $db->prepare("DELETE FROM users WHERE id = ? AND role = 'anggota'")->execute([$id]);
    flash('success', 'Anggota ' . $u['nama'] . ' dihapus permanen karena belum punya pembayaran.');
} else {
    // sudah ada transaksi: SOFT DELETE, riwayat pembayaran dan saldo kas tetap utuh
    $db->beginTransaction();
    try {
        $db->prepare("DELETE FROM pembayaran_iuran WHERE user_id = ? AND status = 'belum'")->execute([$id]);
        $db->prepare("UPDATE users SET aktif = 0, dihapus_pada = NOW() WHERE id = ?")->execute([$id]);
        $db->commit();
    } catch (Throwable $ex) { $db->rollBack(); throw $ex; }
    flash('success', 'Anggota ' . $u['nama'] . ' dinonaktifkan. Riwayat pembayaran dan saldo kas tetap tersimpan.');
}
redirect('/anggota/index.php');
