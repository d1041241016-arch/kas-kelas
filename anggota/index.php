<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
wajib_bendahara();

$rows = pdo()->query("SELECT u.id, u.nama, u.nim_email, u.created_at,
    (SELECT COUNT(*) FROM pembayaran_iuran b WHERE b.user_id = u.id AND b.status = 'lunas') AS jml_lunas
    FROM users u WHERE u.role = 'anggota' AND u.aktif = 1 ORDER BY u.nama")->fetchAll();
$nonaktif = pdo()->query("SELECT id, nama, nim_email, dihapus_pada FROM users WHERE role = 'anggota' AND aktif = 0 ORDER BY nama")->fetchAll();
render_header('Data Anggota', 'Tambah, ubah, atau hapus anggota kelas.');
?>
<a href="form.php" class="btn btn-primary mb-3"><i class="bi bi-person-plus"></i>Tambah Anggota</a>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>#</th><th>Nama</th><th>Email / NIM</th><th>Dibuat</th><th class="text-end">Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $i => $r):
      $pesan = (int)$r['jml_lunas'] > 0
          ? 'Anggota ini sudah punya pembayaran lunas, jadi hanya DINONAKTIFKAN. Riwayat pembayaran dan saldo kas tetap tersimpan. Lanjutkan?'
          : 'Anggota ini belum punya pembayaran. Hapus permanen?'; ?>
    <tr><td><?= $i + 1 ?></td><td class="fw-semibold"><?= e($r['nama']) ?></td><td><?= e($r['nim_email']) ?></td><td><?= tgl($r['created_at']) ?></td>
    <td class="text-end">
      <a href="form.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
      <form method="post" action="hapus.php" class="d-inline" onsubmit="return confirm(<?= e(json_encode($pesan)) ?>)">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="btn btn-sm btn-outline-danger">Hapus</button></form>
    </td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada anggota.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php if ($nonaktif): ?>
<div class="card mt-4"><div class="card-header">Anggota nonaktif <small class="text-muted fw-normal">(riwayat pembayarannya tetap tersimpan dan masuk saldo kas)</small></div>
<div class="table-responsive"><table class="table table-hover mb-0">
  <thead><tr><th>Nama</th><th>Email / NIM</th><th>Dinonaktifkan</th><th class="text-end"></th></tr></thead><tbody>
  <?php foreach ($nonaktif as $r): ?>
    <tr><td><?= e($r['nama']) ?></td><td><?= e($r['nim_email']) ?></td><td><?= tgl($r['dihapus_pada']) ?></td>
    <td class="text-end"><form method="post" action="pulihkan.php" class="d-inline">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <button class="btn btn-sm btn-outline-success">Pulihkan</button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php render_footer();
