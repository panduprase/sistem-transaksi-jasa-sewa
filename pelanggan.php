<?php
require __DIR__ . '/includes/init.php';
crud([
    'table' => 'pelanggan', 'title' => 'Data Pelanggan',
    'fields' => [
        'nama' => ['label' => 'Nama Pelanggan', 'required' => true],
        'telepon' => ['label' => 'Telepon', 'required' => true],
        'no_identitas' => ['label' => 'No. Identitas (KTP)'],
        'alamat' => ['label' => 'Alamat', 'type' => 'textarea'],
    ],
    'list' => ['nama', 'telepon', 'no_identitas', 'alamat'], 'search' => ['nama', 'telepon'], 'order' => 'nama ASC',
]);
