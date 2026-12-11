<?php
require __DIR__ . '/includes/init.php';
$avail = "b.stok - COALESCE((SELECT SUM(si.qty) FROM sewa_item si JOIN sewa s ON s.id=si.sewa_id WHERE si.barang_id=b.id AND s.status='berjalan'),0)";
$pelanggan = rows("SELECT id, nama, telepon FROM pelanggan ORDER BY nama");
$barang = rows("SELECT b.id, b.kode, b.nama, b.harga_per_hari AS harga, ($avail) AS tersedia FROM barang_sewa b ORDER BY b.nama");
$err = [];
$in = ['pelanggan_id' => '', 'tgl_sewa' => date('Y-m-d'), 'tgl_kembali' => date('Y-m-d', strtotime('+1 day')), 'dp' => '0', 'catatan' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($in as $k => $v) { $in[$k] = post($k, (string)$v); }
    $dp = (float)$in['dp'];
    if (!val("SELECT id FROM pelanggan WHERE id=?", [(int)$in['pelanggan_id']])) { $err[] = 'Pilih pelanggan.'; }
    if (!strtotime($in['tgl_sewa']) || !strtotime($in['tgl_kembali'])) { $err[] = 'Tanggal tidak valid.'; }
    elseif ($in['tgl_kembali'] < $in['tgl_sewa']) { $err[] = 'Tanggal kembali tidak boleh sebelum tanggal sewa.'; }
    $hari = (!$err) ? max(1, (int)round((strtotime($in['tgl_kembali']) - strtotime($in['tgl_sewa'])) / 86400)) : 1;
    $items = [];
    $need = [];
    $ids = $_POST['barang_id'] ?? [];
    $qs = $_POST['qty'] ?? [];
    foreach ($ids as $i => $bid) {
        $bid = (int)$bid;
        $n = (int)($qs[$i] ?? 0);
        if (!$bid || $n < 1) { continue; }
        $need[$bid] = ($need[$bid] ?? 0) + $n;
    }
    foreach ($need as $bid => $n) {
        $b = row("SELECT id, nama, harga_per_hari FROM barang_sewa WHERE id=?", [$bid]);
        if ($b) { $items[] = ['id' => $bid, 'nama' => $b['nama'], 'harga' => (float)$b['harga_per_hari'], 'qty' => $n]; }
    }
    if (!$items) { $err[] = 'Tambahkan minimal satu barang.'; }
    $total = 0;
    foreach ($items as $it) { $total += $it['harga'] * $it['qty'] * $hari; }
    if ($dp < 0 || $dp > $total) { $err[] = 'DP tidak boleh negatif atau melebihi total sewa.'; }
    if (!$err) {
        try {
            $pdo->beginTransaction();
            foreach ($items as $it) {
                $t = val("SELECT ($avail) FROM barang_sewa b WHERE b.id=? FOR UPDATE", [$it['id']]);
                if ($t === null || (int)$t < $it['qty']) { throw new RuntimeException('Stok tersedia tidak cukup untuk ' . $it['nama'] . ' (tersedia ' . (int)$t . ').'); }
            }
            $no = next_no('SW', 'sewa', 'no_trx');
            q("INSERT INTO sewa (no_trx, tgl_sewa, tgl_kembali_rencana, pelanggan_id, total_sewa, dp, status, catatan, user_id) VALUES (?,?,?,?,?,?,'berjalan',?,?)",
              [$no, $in['tgl_sewa'], $in['tgl_kembali'], (int)$in['pelanggan_id'], $total, $dp, $in['catatan'] ?: null, $_SESSION['user']['id']]);
            $sid = (int)$pdo->lastInsertId();
            foreach ($items as $it) {
                q("INSERT INTO sewa_item (sewa_id, barang_id, nama, harga, qty, hari, subtotal) VALUES (?,?,?,?,?,?,?)",
                  [$sid, $it['id'], $it['nama'], $it['harga'], $it['qty'], $hari, $it['harga'] * $it['qty'] * $hari]);
            }
            $pdo->commit();
            flash('Sewa ' . $no . ' berhasil dicatat.');
            redirect('nota.php?id=' . $sid);
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err[] = ($ex instanceof RuntimeException) ? $ex->getMessage() : 'Transaksi gagal disimpan.';
        }
    }
}
page_header('Transaksi Sewa Baru');
if ($err) { echo '<div class="alert err">' . implode('<br>', array_map('e', $err)) . '</div>'; }
?>
<form method="post" class="card form"><?= csrf_field() ?>
<div class="grid2">
  <div><label>Pelanggan *</label><select name="pelanggan_id" required><option value="">- pilih pelanggan -</option>
    <?php foreach ($pelanggan as $p): ?><option value="<?= (int)$p['id'] ?>"<?= (string)$in['pelanggan_id'] === (string)$p['id'] ? ' selected' : '' ?>><?= e($p['nama'] . ' (' . $p['telepon'] . ')') ?></option><?php endforeach; ?></select></div>
  <div><label>Tanggal Sewa *</label><input type="date" name="tgl_sewa" id="d1" value="<?= e($in['tgl_sewa']) ?>" required onchange="calc()"></div>
  <div><label>Rencana Kembali *</label><input type="date" name="tgl_kembali" id="d2" value="<?= e($in['tgl_kembali']) ?>" required onchange="calc()"></div>
</div>
<h3>Barang yang Disewa</h3>
<div class="tblwrap"><table class="tbl" id="tb"><thead><tr><th>Barang</th><th class="r">Harga/hari</th><th>Qty</th><th class="r">Subtotal</th><th></th></tr></thead><tbody></tbody></table></div>
<div class="actions"><button type="button" class="btn ghost" onclick="addRow()">+ Tambah Barang</button></div>
<div class="grid2"><div><label>DP / Uang Muka (Rp)</label><input type="number" min="0" step="any" name="dp" id="dp" value="<?= e($in['dp']) ?>" oninput="calc()"></div>
<div><label>Catatan</label><input name="catatan" maxlength="255" value="<?= e($in['catatan']) ?>"></div></div>
<div class="sum"><div>Lama sewa<b id="hr">1 hari</b></div><div>Total sewa<b id="tot">Rp 0</b></div><div>Sisa bayar<b id="sisa">Rp 0</b></div></div>
<div class="actions"><button class="btn">Simpan Transaksi</button></div>
</form>
<script>
var BRG = <?= json_encode($barang, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
function addRow() {
  var opts = BRG.map(function (x) { return '<option value="' + x.id + '" data-h="' + x.harga + '">' + esc(x.nama) + ' (tersedia ' + x.tersedia + ')</option>'; }).join('');
  var tr = document.createElement('tr');
  tr.innerHTML = '<td><select class="in" name="barang_id[]" onchange="calc()">' + opts + '</select></td><td class="r h">-</td>' +
    '<td><input class="in" type="number" name="qty[]" value="1" min="1" style="width:90px" oninput="calc()"></td><td class="r s">-</td>' +
    '<td><button type="button" class="btn sm danger" onclick="this.closest(\'tr\').remove();calc()">&times;</button></td>';
  document.querySelector('#tb tbody').appendChild(tr);
  calc();
}
function hari() {
  var a = new Date(document.getElementById('d1').value), b = new Date(document.getElementById('d2').value);
  var d = Math.round((b - a) / 86400000);
  return isNaN(d) ? 1 : Math.max(1, d);
}
function calc() {
  var h = hari(), t = 0;
  document.querySelectorAll('#tb tbody tr').forEach(function (tr) {
    var sel = tr.querySelector('select'), hg = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-h')) || 0;
    var q = parseInt(tr.querySelector('input[name="qty[]"]').value, 10) || 0;
    tr.querySelector('.h').textContent = rp(hg);
    tr.querySelector('.s').textContent = rp(hg * q * h);
    t += hg * q * h;
  });
  var dp = parseFloat(document.getElementById('dp').value) || 0;
  document.getElementById('hr').textContent = h + ' hari';
  document.getElementById('tot').textContent = rp(t);
  document.getElementById('sisa').textContent = rp(Math.max(0, t - dp));
}
addRow();
</script>
<?php page_footer();
