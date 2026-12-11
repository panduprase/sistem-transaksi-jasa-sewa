<?php
require __DIR__ . '/includes/init.php';
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$data = rows("SELECT s.*, pl.nama pelanggan FROM sewa s JOIN pelanggan pl ON pl.id=s.pelanggan_id WHERE s.tgl_sewa BETWEEN ? AND ? ORDER BY s.tgl_sewa, s.id", [$dari, $sampai]);
$sewa = 0; $denda = 0; $selesai = 0;
foreach ($data as $r) { $sewa += $r['total_sewa']; $denda += $r['denda']; if ($r['status'] === 'selesai') { $selesai++; } }
$top = rows("SELECT i.nama, SUM(i.qty) qty, SUM(i.subtotal) total FROM sewa_item i JOIN sewa s ON s.id=i.sewa_id WHERE s.tgl_sewa BETWEEN ? AND ? GROUP BY i.nama ORDER BY total DESC LIMIT 5", [$dari, $sampai]);
page_header('Laporan Sewa');
?>
<div class="toolbar"><form method="get">Dari <input class="in" type="date" name="dari" value="<?= e($dari) ?>"> sampai <input class="in" type="date" name="sampai" value="<?= e($sampai) ?>"><button class="btn">Tampilkan</button></form><button class="btn ghost" onclick="window.print()">Cetak</button></div>
<div class="stats"><?php stat_box('Jumlah transaksi', count($data)); stat_box('Sudah selesai', $selesai); stat_box('Nilai sewa', rupiah($sewa)); stat_box('Denda', rupiah($denda)); ?></div>
<div class="tblwrap"><table class="tbl"><thead><tr><th>No.</th><th>Pelanggan</th><th>Tgl Sewa</th><th>Kembali</th><th>Status</th><th class="r">Sewa</th><th class="r">Denda</th></tr></thead><tbody>
<?php foreach ($data as $r): ?><tr><td><?= e($r['no_trx']) ?></td><td><?= e($r['pelanggan']) ?></td><td><?= tgl($r['tgl_sewa']) ?></td><td><?= tgl($r['tgl_kembali_aktual'] ?: $r['tgl_kembali_rencana']) ?></td><td><?= e($r['status']) ?></td><td class="r"><?= rupiah($r['total_sewa']) ?></td><td class="r"><?= rupiah($r['denda']) ?></td></tr><?php endforeach; ?>
<?php if (!$data): ?><tr><td colspan="7">Tidak ada transaksi pada periode ini.</td></tr><?php endif; ?>
</tbody><tfoot><tr><td colspan="5" class="r">Total</td><td class="r"><?= rupiah($sewa) ?></td><td class="r"><?= rupiah($denda) ?></td></tr></tfoot></table></div>
<h3>Barang Paling Banyak Menghasilkan</h3>
<div class="tblwrap"><table class="tbl"><thead><tr><th>Barang</th><th class="r">Unit disewa</th><th class="r">Pendapatan</th></tr></thead><tbody>
<?php foreach ($top as $r): ?><tr><td><?= e($r['nama']) ?></td><td class="r"><?= (int)$r['qty'] ?></td><td class="r"><?= rupiah($r['total']) ?></td></tr><?php endforeach; ?>
<?php if (!$top): ?><tr><td colspan="3">Tidak ada data.</td></tr><?php endif; ?>
</tbody></table></div>
<?php page_footer();
