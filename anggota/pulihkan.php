<?php
require_once __DIR__ . '/../includes/auth.php';
wajib_bendahara();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/anggota/index.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$db = pdo();
$db->beginTransaction();
try {
    $s = $db->prepare("UPDATE users SET aktif = 1, dihapus_pada = NULL WHERE id = ? AND role = 'anggota' AND aktif = 0");
    $s->execute([$id]);
    if ($s->rowCount()) {
        // buat kembali tagihan untuk periode yang belum punya baris
        $db->prepare("INSERT INTO pembayaran_iuran (user_id, periode_id, jumlah_bayar, status)
            SELECT ?, p.id, 0, 'belum' FROM periode_iuran p
            WHERE NOT EXISTS (SELECT 1 FROM pembayaran_iuran b WHERE b.user_id = ? AND b.periode_id = p.id)")->execute([$id, $id]);
    }
    $db->commit();
} catch (Throwable $ex) { $db->rollBack(); throw $ex; }
flash($s->rowCount() ? 'success' : 'danger', $s->rowCount() ? 'Anggota dipulihkan.' : 'Anggota tidak ditemukan.');
redirect('/anggota/index.php');
