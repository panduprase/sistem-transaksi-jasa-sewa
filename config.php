<?php
// Konfigurasi koneksi database - sesuaikan dengan MySQL/XAMPP Anda
const DB_HOST = 'localhost';
const DB_NAME = 'db_jasa_sewa';
const DB_USER = 'root';
const DB_PASS = '';
const APP_NAME = 'SIM Jasa Sewa';
const DENDA_PERSEN = 50;   // denda per hari keterlambatan = 50% dari tarif sewa harian seluruh item
date_default_timezone_set('Asia/Jakarta');
$MENU = ['Utama' => ['index.php' => 'Dashboard'], 'Transaksi' => ['transaksi.php' => 'Sewa Baru', 'daftar.php' => 'Daftar Sewa', 'laporan.php' => 'Laporan'], 'Master Data' => ['barang.php' => 'Barang / Jasa Sewa', 'pelanggan.php' => 'Pelanggan']];
