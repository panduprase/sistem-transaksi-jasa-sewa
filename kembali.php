<?php
require __DIR__ . '/includes/init.php';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = row("SELECT s.*, pl.nama pelanggan FROM sewa s JOIN pelanggan pl ON pl.id=s.pelanggan_id WHERE s.id=?", [$id]);
if (!$s) { http_response_code(404); die('Transaksi tidak ditemukan.'); }
if ($s['status'] === 'selesai') { flash('Transaksi ini sudah selesai.', 'err'); redirect('nota.php?id=' . $id); }
$harian = (float)val("SELECT COALESCE(SUM(harga*qty),0) FROM sewa_item WHERE sewa_id=?", [$id]);
$tglAktual = $_POST['tgl'] ?? $_GET['tgl'] ?? date('Y-m-d');
if (!strtotime($tglAktual)) { $tglAktual = date('Y-m-d'); }
$telat = max(0, (int)round((strtotime($tglAktual) - strtotime($s['tgl_kembali_rencana'])) / 86400));
$denda = round($telat * $harian * DENDA_PERSEN / 100);
$tagihan = $s['total_sewa'] - $s['dp'] + $denda;
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bayar = (float)post('bayar');
    if ($tglAktual < $s['tgl_sewa']) { $err[] = 'Tanggal kembali tidak boleh sebelum tanggal sewa.'; }
    if ($bayar < $tagihan) { $err[] = 'Pembayaran kurang dari tagihan akhir (' . rupiah($tagihan) . ').'; }
    if (!$err) {
        try {
            $pdo->beginTransaction();
            $upd = q("UPDATE sewa SET status='selesai', tgl_kembali_aktual=?, denda=?, bayar_pelunasan=? WHERE id=? AND status='berjalan'", [$tglAktual, $denda, $bayar, $id]);
            if ($upd->rowCount() !== 1) { throw new RuntimeException('Transaksi sudah diproses sebelumnya.'); }
            $pdo->commit();
            flash('Pengembalian dicatat. Barang kembali tersedia.');
            redirect('nota.php?id=' . $id);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err[] = ($ex instanceof RuntimeException) ? $ex->getMessage() : 'Pengembalian gagal disimpan.';
        }
    }
}
$items = rows("SELECT * FROM sewa_item WHERE sewa_id=?", [$id]);
page_header('Pengembalian ' . $s['no_trx']);
if ($err) { echo '<div class="alert err">' . implode('<br>', array_map('e', $err)) . '</div>'; }
?>
<div class="card">
  <p><b><?= e($s['pelanggan']) ?></b> &middot; Sewa <?= tgl($s['tgl_sewa']) ?> &rarr; rencana kembali <?= tgl($s['tgl_kembali_rencana']) ?></p>
  <table class="tbl"><thead><tr><th>Barang</th><th class="r">Qty</th><th class="r">Hari</th><th class="r">Subtotal</th></tr></thead><tbody>
  <?php foreach ($items as $r): ?><tr><td><?= e($r['nama']) ?></td><td class="r"><?= (int)$r['qty'] ?></td><td class="r"><?= (int)$r['hari'] ?></td><td class="r"><?= rupiah($r['subtotal']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</div>
<form method="post" class="card form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="grid2"><div><label>Tanggal Dikembalikan</label><input type="date" name="tgl" value="<?= e($tglAktual) ?>" onchange="location.href='kembali.php?id=<?= $id ?>&tgl='+this.value"></div></div>
  <table class="tbl" style="margin-top:12px"><tbody>
    <tr><td>Total sewa</td><td class="r"><?= rupiah($s['total_sewa']) ?></td></tr>
    <tr><td>DP dibayar</td><td class="r">- <?= rupiah($s['dp']) ?></td></tr>
    <tr><td>Denda keterlambatan (<?= $telat ?> hari &times; <?= (int)DENDA_PERSEN ?>% tarif harian)</td><td class="r"><?= rupiah($denda) ?></td></tr>
  </tbody><tfoot><tr><td>Tagihan akhir yang harus dibayar</td><td class="r"><?= rupiah($tagihan) ?></td></tr></tfoot></table>
  <label>Jumlah Dibayar (Rp)</label><input type="number" name="bayar" min="0" step="any" value="<?= e(post('bayar', (string)$tagihan)) ?>" required>
  <div class="actions"><button class="btn">Selesaikan Pengembalian</button><a class="btn ghost" href="daftar.php">Batal</a></div>
</form>
<?php page_footer();
