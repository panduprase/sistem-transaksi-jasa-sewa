<?php
require __DIR__ . '/includes/init.php';
crud([
    'table' => 'barang_sewa', 'title' => 'Barang / Jasa Sewa',
    'fields' => [
        'kode' => ['label' => 'Kode', 'required' => true],
        'nama' => ['label' => 'Nama Barang', 'required' => true],
        'kategori' => ['label' => 'Kategori'],
        'harga_per_hari' => ['label' => 'Harga Sewa / Hari (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'fmt' => 'rupiah'],
        'stok' => ['label' => 'Jumlah Unit Dimiliki', 'type' => 'number', 'required' => true, 'min' => 0],
    ],
    'search' => ['kode', 'nama', 'kategori'], 'order' => 'nama ASC',
]);
