<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\DataCuacaGlobal;

/**
 * Controller VisualisasiData
 * Mengontrol alur data untuk visualisasi diagram cuaca global.
 * Menyediakan endpoint API dan halaman tampilan.
 */
class VisualisasiDataController extends Controller
{
    /**
     * Menampilkan halaman utama visualisasi data cuaca.
     */
    public function index()
    {
        try {
            return view('visualisasi');
        } catch (\Exception $kesalahan) {
            return response()->view('error', [
                'pesan' => 'Gagal memuat halaman visualisasi: ' . $kesalahan->getMessage()
            ], 500);
        }
    }

    /**
     * Mengambil data terbaru dari semua kota untuk visualisasi.
     * Mengembalikan data dalam format JSON untuk digunakan oleh Chart.js di frontend.
     */
    public function ambilDataTerbaru()
    {
        try {
            // Mengambil data terbaru untuk setiap kota (limit 1 per kota)
            $data_kota = DB::select('
                SELECT dc.* FROM data_cuaca_global dc
                INNER JOIN (
                    SELECT kota, MAX(id) as id_max
                    FROM data_cuaca_global
                    GROUP BY kota
                ) grouped ON dc.id = grouped.id_max
                ORDER BY dc.kota ASC
            ');

            // Mengubah array objek menjadi array associative
            $hasil = [];
            foreach ($data_kota as $data) {
                $hasil[] = [
                    'id' => $data->id,
                    'sumber_api' => $data->sumber_api,
                    'judul' => $data->judul,
                    'deskripsi' => $data->deskripsi,
                    'nilai_suhu' => (float) $data->nilai_suhu,
                    'nilai_kelembaban' => (float) $data->nilai_kelembaban,
                    'kecepatan_angin' => (float) $data->kecepatan_angin,
                    'koordinat_lat' => (float) $data->koordinat_lat,
                    'koordinat_lon' => (float) $data->koordinat_lon,
                    'kota' => $data->kota,
                    'negara' => $data->negara,
                    'waktu' => $data->waktu,
                ];
            }

            return response()->json([
                'status' => 'berhasil',
                'pesan' => 'Data cuaca terbaru berhasil diambil',
                'data' => $hasil,
                'jumlah' => count($hasil),
                'waktu_ambil' => now()->format('Y-m-d H:i:s')
            ]);

        } catch (\Exception $kesalahan) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Gagal mengambil data: ' . $kesalahan->getMessage(),
                'data' => [],
                'jumlah' => 0
            ], 500);
        }
    }

    /**
     * Mengambil riwayat data cuaca untuk kota tertentu.
     * Berguna untuk visualisasi tren waktu (line chart).
     */
    public function ambilRiwayatData($nama_kota)
    {
        try {
            $data_riwayat = DataCuacaGlobal::where('kota', $nama_kota)
                ->orderBy('waktu', 'desc')
                ->limit(20)
                ->get();

            return response()->json([
                'status' => 'berhasil',
                'data' => $data_riwayat,
                'jumlah' => $data_riwayat->count()
            ]);

        } catch (\Exception $kesalahan) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Gagal mengambil riwayat data: ' . $kesalahan->getMessage()
            ], 500);
        }
    }

    /**
     * Mengambil ringkasan statistik data cuaca global.
     */
    public function ambilStatistik()
    {
        try {
            $statistik = DB::select('
                SELECT
                    kota,
                    AVG(nilai_suhu) as rata_rata_suhu,
                    AVG(nilai_kelembaban) as rata_rata_kelembaban,
                    AVG(kecepatan_angin) as rata_rata_angin,
                    MAX(nilai_suhu) as suhu_tertinggi,
                    MIN(nilai_suhu) as suhu_terendah,
                    COUNT(*) as jumlah_data
                FROM data_cuaca_global
                GROUP BY kota
                ORDER BY kota ASC
            ');

            return response()->json([
                'status' => 'berhasil',
                'data' => $statistik
            ]);

        } catch (\Exception $kesalahan) {
            return response()->json([
                'status' => 'gagal',
                'pesan' => 'Gagal mengambil statistik: ' . $kesalahan->getMessage()
            ], 500);
        }
    }
}
