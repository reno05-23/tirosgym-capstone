<?php

namespace App\Support;

final class ActivityLabels
{
    public const ACTIONS = [
        'tambah'      => 'Tambah',
        'ubah'        => 'Ubah',
        'hapus'       => 'Hapus',
        'login'       => 'Login',
        'logout'      => 'Logout',
        'login_gagal' => 'Login gagal',
        'terkunci'    => 'Dikunci',
        'reset_sandi' => 'Lupa sandi',
    ];

    public const PILLS = [
        'tambah'      => 'ok',
        'ubah'        => 'ink',
        'hapus'       => 'warn',
        'login'       => '',
        'logout'      => '',
        'login_gagal' => 'warn',
        'terkunci'    => 'warn',
        'reset_sandi' => 'ink',
    ];

    /** Nama kolom -> label yang enak dibaca di log. */
    public const FIELDS = [
        'date' => 'Tanggal', 'client_name' => 'Nama client', 'name' => 'Nama', 'email' => 'Email', 'role' => 'Role',
        'amount' => 'Nominal', 'type' => 'Jenis', 'variant' => 'Varian', 'period' => 'Periode', 'note' => 'Keterangan',
        'payment_method' => 'Metode bayar', 'trainer_id' => 'PT (ID)', 'status' => 'Status', 'is_active' => 'Aktif',
        'phone' => 'No. HP', 'joined_at' => 'Tanggal bergabung', 'item_name' => 'Barang', 'qty' => 'Jumlah',
        'price' => 'Harga', 'total' => 'Total', 'category' => 'Kategori', 'description' => 'Keterangan', 'value' => 'Nilai',
        'password' => 'Password', 'trainer_share' => 'Bagian PT', 'gym_share' => 'Bagian gym',
        'maintenance_share' => 'Perawatan', 'electricity_share' => 'Listrik', 'management_share' => 'Tiros Mgmt',
    ];

    /** Kolom yang nilainya tidak ditulis di log (hanya dicatat "diubah"). */
    public const MASKED = ['password', 'remember_token', 'phone'];

    /** Perubahan yang bukan perbuatan pengguna, jadi tidak dicatat. */
    public const IGNORED = ['remember_token', 'updated_at', 'created_at'];
}
