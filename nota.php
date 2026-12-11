<?php
require __DIR__ . '/includes/init.php';
$id = (int)($_GET['id'] ?? 0);
$s = row("SELECT s.*, pl.nama pelanggan, pl.telepon, pl.alamat FROM sewa s JOIN pelanggan pl ON pl.id=s.pelanggan_id WHERE s.id=?", [$id]);
if (!$s) { http_response_code(404); die('Nota tidak ditemukan.'); }
$it = rows("SELECT * FROM sewa_item WHERE sewa_id=? ORDER BY id", [$id]);
$tagihan = $s['total_sewa'] + $s['denda'];
page_header('Nota ' . $s['no_trx']);
?>
<div class="nota">
  <div class="head"><h2>NOTA SEWA</h2><div class="muted"><?= e(APP_NAME) ?></div></div>
  <div class="meta"><div>No. Transaksi: <b><?= e($s['no_trx']) ?></b></div><div>Status: <?= $s['status'] === 'selesai' ? badge('Selesai', 'ok') : badge('Berjalan', 'info') ?></div>
  <div>Pelanggan: <b><?= e($s['pelanggan']) ?></b></div><div>Telepon: <?= e($s['telepon']) ?></div>
  <div>Tanggal sewa: <?= tgl($s['tgl_sewa']) ?></div><div>Rencana kembali: <?= tgl($s['tgl_kembali_rencana']) ?></div>
  <?php if ($s['tgl_kembali_aktual']): ?><div>Dikembalikan: <?= tgl($s['tgl_kembali_aktual']) ?></div><?php endif; ?></div>
  <table class="tbl"><thead><tr><th>Barang</th><th class="r">Harga/hari</th><th class="r">Qty</th><th class="r">Hari</th><th class="r">Subtotal</th></tr></thead><tbody>
  <?php foreach ($it as $r): ?><tr><td><?= e($r['nama']) ?></td><td class="r"><?= rupiah($r['harga']) ?></td><td class="r"><?= (int)$r['qty'] ?></td><td class="r"><?= (int)$r['hari'] ?></td><td class="r"><?= rupiah($r['subtotal']) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot>
    <tr><td colspan="4" class="r">Total sewa</td><td class="r"><?= rupiah($s['total_sewa']) ?></td></tr>
    <?php if ($s['denda'] > 0): ?><tr><td colspan="4" class="r">Denda keterlambatan</td><td class="r"><?= rupiah($s['denda']) ?></td></tr><?php endif; ?>
    <tr><td colspan="4" class="r">DP dibayar</td><td class="r"><?= rupiah($s['dp']) ?></td></tr>
    <?php if ($s['status'] === 'selesai'): ?><tr><td colspan="4" class="r">Pelunasan dibayar</td><td class="r"><?= rupiah($s['bayar_pelunasan']) ?></td></tr>
    <?php else: ?><tr><td colspan="4" class="r">Sisa yang harus dibayar saat pengembalian</td><td class="r"><?= rupiah($s['total_sewa'] - $s['dp']) ?></td></tr><?php endif; ?>
  </tfoot></table>
  <?php if ($s['catatan']): ?><p class="muted">Catatan: <?= e($s['catatan']) ?></p><?php endif; ?>
  <div class="meta" style="margin-top:26px;text-align:center"><div>Penyewa<br><br><br>( <?= e($s['pelanggan']) ?> )</div><div>Petugas<br><br><br>( <?= e($_SESSION['user']['nama']) ?> )</div></div>
</div>
<div class="actions noprint" style="justify-content:center"><button class="btn" onclick="window.print()">Cetak Nota</button><?php if ($s['status'] === 'berjalan'): ?><a class="btn" href="kembali.php?id=<?= $id ?>">Proses Pengembalian</a><?php endif; ?><a class="btn ghost" href="daftar.php">Daftar Sewa</a></div>
<?php page_footer();
