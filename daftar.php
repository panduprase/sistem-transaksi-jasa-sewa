<?php
require __DIR__ . '/includes/init.php';
$st = $_GET['status'] ?? '';
$qs = trim($_GET['q'] ?? '');
$where = [];
$p = [];
if (in_array($st, ['berjalan', 'selesai'], true)) { $where[] = 's.status=?'; $p[] = $st; }
if ($qs !== '') { $where[] = '(s.no_trx LIKE ? OR pl.nama LIKE ?)'; $p[] = '%' . $qs . '%'; $p[] = '%' . $qs . '%'; }
$data = rows("SELECT s.*, pl.nama pelanggan FROM sewa s JOIN pelanggan pl ON pl.id=s.pelanggan_id" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY s.id DESC LIMIT 300", $p);
page_header('Daftar Sewa');
?>
<div class="toolbar"><form method="get"><input class="in" name="q" placeholder="Cari no. transaksi / pelanggan" value="<?= e($qs) ?>" style="width:250px">
<select class="in" name="status" style="width:150px"><option value="">Semua status</option><option value="berjalan"<?= $st === 'berjalan' ? ' selected' : '' ?>>Berjalan</option><option value="selesai"<?= $st === 'selesai' ? ' selected' : '' ?>>Selesai</option></select><button class="btn ghost">Cari</button></form><a class="btn" href="transaksi.php">+ Sewa Baru</a></div>
<div class="tblwrap"><table class="tbl"><thead><tr><th>No. Transaksi</th><th>Pelanggan</th><th>Tgl Sewa</th><th>Rencana Kembali</th><th class="r">Total</th><th>Status</th><th class="r">Aksi</th></tr></thead><tbody>
<?php foreach ($data as $r): $late = $r['status'] === 'berjalan' && $r['tgl_kembali_rencana'] < date('Y-m-d'); ?>
<tr><td><?= e($r['no_trx']) ?></td><td><?= e($r['pelanggan']) ?></td><td><?= tgl($r['tgl_sewa']) ?></td><td><?= tgl($r['tgl_kembali_rencana']) ?></td><td class="r"><?= rupiah($r['total_sewa'] + $r['denda']) ?></td>
<td><?= $r['status'] === 'selesai' ? badge('Selesai', 'ok') : ($late ? badge('Terlambat', 'bad') : badge('Berjalan', 'info')) ?></td>
<td class="r"><a class="btn sm ghost" href="nota.php?id=<?= (int)$r['id'] ?>">Nota</a> <?php if ($r['status'] === 'berjalan'): ?><a class="btn sm" href="kembali.php?id=<?= (int)$r['id'] ?>">Pengembalian</a><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$data): ?><tr><td colspan="7">Belum ada transaksi.</td></tr><?php endif; ?>
</tbody></table></div>
<?php page_footer();
