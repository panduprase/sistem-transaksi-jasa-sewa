<?php
require __DIR__ . '/includes/init.php';
$jalan = (int)val("SELECT COUNT(*) FROM sewa WHERE status='berjalan'");
$telat = (int)val("SELECT COUNT(*) FROM sewa WHERE status='berjalan' AND tgl_kembali_rencana < CURDATE()");
$hari = val("SELECT COUNT(*) FROM sewa WHERE tgl_sewa=CURDATE()");
$bulan = val("SELECT COALESCE(SUM(total_sewa+denda),0) FROM sewa WHERE status='selesai' AND YEAR(tgl_kembali_aktual)=YEAR(CURDATE()) AND MONTH(tgl_kembali_aktual)=MONTH(CURDATE())");
$due = rows("SELECT s.id, s.no_trx, s.tgl_kembali_rencana, p.nama FROM sewa s JOIN pelanggan p ON p.id=s.pelanggan_id WHERE s.status='berjalan' ORDER BY s.tgl_kembali_rencana LIMIT 8");
page_header('Dashboard');
echo '<div class="stats">';
stat_box('Sewa berjalan', $jalan);
stat_box('Terlambat kembali', $telat);
stat_box('Sewa dimulai hari ini', $hari);
stat_box('Pendapatan selesai bulan ini', rupiah($bulan));
echo '</div><h3>Jadwal Pengembalian Terdekat</h3><div class="tblwrap"><table class="tbl"><thead><tr><th>No. Transaksi</th><th>Pelanggan</th><th>Rencana Kembali</th><th>Status</th><th></th></tr></thead><tbody>';
foreach ($due as $r) {
    $late = $r['tgl_kembali_rencana'] < date('Y-m-d');
    echo '<tr><td>' . e($r['no_trx']) . '</td><td>' . e($r['nama']) . '</td><td>' . tgl($r['tgl_kembali_rencana']) . '</td><td>' . ($late ? badge('Terlambat', 'bad') : badge('Berjalan', 'info')) . '</td><td class="r"><a class="btn sm" href="kembali.php?id=' . (int)$r['id'] . '">Pengembalian</a></td></tr>';
}
if (!$due) { echo '<tr><td colspan="5">Tidak ada sewa yang sedang berjalan.</td></tr>'; }
echo '</tbody></table></div>';
page_footer();
