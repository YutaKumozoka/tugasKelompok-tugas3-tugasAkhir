<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model DataCuacaGlobal
 * Mewakili tabel data_cuaca_global di database MariaDB.
 * Digunakan untuk menyimpan data cuaca dari berbagai kota dunia.
 */
class DataCuacaGlobal extends Model
{
    // Nama tabel yang terkait dengan model ini
    protected $table = 'data_cuaca_global';

    // Mematikan timestamps bawaan karena tabel sudah punya kolom waktu sendiri
    public $timestamps = false;

    // Kolom yang boleh diisi secara massal
    protected $fillable = [
        'sumber_api',
        'judul',
        'deskripsi',
        'nilai_suhu',
        'nilai_kelembaban',
        'kecepatan_angin',
        'koordinat_lat',
        'koordinat_lon',
        'kota',
        'negara',
        'waktu',
        'data_lengkap'
    ];

    // Kolom yang disembunyikan saat serialisasi JSON
    protected $hidden = [
        'data_lengkap'
    ];

    // Tipe data untuk kolom yang memerlukan casting khusus
    protected $casts = [
        'nilai_suhu' => 'float',
        'nilai_kelembaban' => 'float',
        'kecepatan_angin' => 'float',
        'koordinat_lat' => 'float',
        'koordinat_lon' => 'float',
        'waktu' => 'datetime',
        'data_lengkap' => 'array'
    ];
}
