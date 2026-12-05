<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_bendahara();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/periode/index.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
// cek transaksi: periode yang sudah punya pembayaran lunas tidak boleh dihapus (saldo kas tidak boleh berkurang)
$c = pdo()->prepare("SELECT COUNT(*) FROM pembayaran_iuran WHERE periode_id = ? AND status = 'lunas'");
$c->execute([$id]);
$lunas = (int)$c->fetchColumn();
if ($lunas > 0) {
    flash('danger', 'Periode ini sudah memiliki ' . $lunas . ' pembayaran lunas, jadi tidak dapat dihapus agar saldo kas tidak berkurang.');
    redirect('/periode/index.php');
}
$s = pdo()->prepare('DELETE FROM periode_iuran WHERE id = ?');
$s->execute([$id]);
flash($s->rowCount() ? 'success' : 'danger', $s->rowCount() ? 'Periode dihapus.' : 'Periode tidak ditemukan.');
redirect('/periode/index.php');
