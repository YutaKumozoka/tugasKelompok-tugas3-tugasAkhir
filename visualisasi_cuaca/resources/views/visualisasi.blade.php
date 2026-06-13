<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Visualisasi Data Cuaca Global - Real Time</title>

    <!-- Pustaka Chart.js untuk visualisasi diagram -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Pustaka Tailwind CSS untuk styling -->
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }
        .kartu-gradien {
            background: linear-gradient(145deg, rgba(30,41,59,0.9), rgba(15,23,42,0.95));
            backdrop-filter: blur(10px);
        }
        .indeks-aktif {
            animation: kedip 1s infinite;
        }
        @keyframes kedip {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .teks-bercahaya {
            text-shadow: 0 0 10px rgba(59,130,246,0.5);
        }
    </style>
</head>
<body class="min-h-screen text-white p-4 md:p-8">

    <!-- Bagian Judul Aplikasi -->
    <header class="text-center mb-8">
        <h1 class="text-3xl md:text-4xl font-bold teks-bercahaya mb-2">
            Visualisasi Data Cuaca Global
        </h1>
        <p class="text-gray-400 text-sm md:text-base">
            Data dari Apache Kafka ke MariaDB
        </p>
        <div class="mt-3 flex items-center justify-center gap-2">
            <span id="tanda-sambung" class="inline-block w-3 h-3 rounded-full bg-red-500"></span>
            <span id="teks-sambung" class="text-sm text-gray-400">Terputus</span>
            <span class="text-gray-500 mx-2">|</span>
            <span id="waktu-perbarui" class="text-sm text-gray-400">Terakhir diperbarui: -</span>
        </div>
    </header>

    <!-- Panel Informasi Statistik -->
    <section class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-8">
        <div class="kartu-gradien rounded-xl p-4 border border-gray-700 text-center">
            <p class="text-gray-400 text-xs uppercase tracking-wider">Total Kota</p>
            <p id="stat-total-kota" class="text-2xl font-bold text-blue-400 mt-1">0</p>
        </div>
        <div class="kartu-gradien rounded-xl p-4 border border-gray-700 text-center">
            <p class="text-gray-400 text-xs uppercase tracking-wider">Rata-rata Suhu</p>
            <p id="stat-rata-suhu" class="text-2xl font-bold text-orange-400 mt-1">0 C</p>
        </div>
        <div class="kartu-gradien rounded-xl p-4 border border-gray-700 text-center">
            <p class="text-gray-400 text-xs uppercase tracking-wider">Suhu Tertinggi</p>
            <p id="stat-suhu-tinggi" class="text-2xl font-bold text-red-400 mt-1">0 C</p>
        </div>
        <div class="kartu-gradien rounded-xl p-4 border border-gray-700 text-center">
            <p class="text-gray-400 text-xs uppercase tracking-wider">Suhu Terendah</p>
            <p id="stat-suhu-rendah" class="text-2xl font-bold text-cyan-400 mt-1">0 C</p>
        </div>
        <div class="kartu-gradien rounded-xl p-4 border border-gray-700 text-center col-span-2 md:col-span-1">
            <p class="text-gray-400 text-xs uppercase tracking-wider">Jumlah Data</p>
            <p id="stat-jumlah-data" class="text-2xl font-bold text-green-400 mt-1">0</p>
        </div>
    </section>

    <!-- Grid Diagram Visualisasi -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">

        <!-- Diagram Batang – Perbandingan Suhu per Kota -->
        <div class="kartu-gradien rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold mb-4 text-blue-300">
                Diagram Batang – Perbandingan Suhu per Kota
            </h2>
            <div class="relative" style="height: 300px;">
                <canvas id="diagramBatang"></canvas>
            </div>
        </div>

        <!-- Diagram Garis – Tren Kelembaban -->
        <div class="kartu-gradien rounded-xl p-6 border border-gray-700">
            <h2 class="text-lg font-semibold mb-4 text-green-300">
                Diagram Garis – Tren Kelembaban per Kota
            </h2>
            <div class="relative" style="height: 300px;">
                <canvas id="diagramGaris"></canvas>
            </div>
        </div>

        <!-- Diagram Lingkaran – Proporsi Kecepatan Angin -->
        <div class="kartu-gradien rounded-xl p-6 border border-gray-700 lg:col-span-2">
            <h2 class="text-lg font-semibold mb-4 text-purple-300">
                Diagram Lingkaran – Proporsi Kecepatan Angin per Kota
            </h2>
            <div class="flex justify-center">
                <div class="relative" style="height: 350px; width: 350px;">
                    <canvas id="diagramLingkaran"></canvas>
                </div>
            </div>
        </div>

    </section>

    <!-- Tabel Data Detail -->
    <section class="kartu-gradien rounded-xl p-6 border border-gray-700 mb-8">
        <h2 class="text-lg font-semibold mb-4 text-yellow-300">
            Tabel Data Detail Cuaca Global
        </h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="text-xs text-gray-400 uppercase bg-gray-800/50">
                    <tr>
                        <th class="px-4 py-3">No</th>
                        <th class="px-4 py-3">Kota</th>
                        <th class="px-4 py-3">Sumber API</th>
                        <th class="px-4 py-3">Suhu (C)</th>
                        <th class="px-4 py-3">Kelembaban (%)</th>
                        <th class="px-4 py-3">Angin (km/h)</th>
                        <th class="px-4 py-3">Latitude</th>
                        <th class="px-4 py-3">Longitude</th>
                        <th class="px-4 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody id="tabel-data" class="divide-y divide-gray-700/50">
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                            Memuat data...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Footer Aplikasi -->
    <footer class="text-center text-gray-500 text-xs mt-8 pb-4">
        <p>Aplikasi Visualisasi Data Cuaca Global - Apache Kafka + MariaDB + Laravel</p>
    </footer>

    <!-- Skrip JavaScript untuk Visualisasi -->
    <script>
        // Variabel global untuk menyimpan instance diagram
        let diagramBatang = null;
        let diagramGaris = null;
        let diagramLingkaran = null;

        // Palet warna untuk diagram
        const WARNA_BATANG = [
            'rgba(59, 130, 246, 0.8)',
            'rgba(239, 68, 68, 0.8)',
            'rgba(34, 197, 94, 0.8)',
            'rgba(168, 85, 247, 0.8)',
            'rgba(251, 191, 36, 0.8)'
        ];
        const WARNA_GARIS = [
            'rgba(59, 130, 246, 1)',
            'rgba(239, 68, 68, 1)',
            'rgba(34, 197, 94, 1)',
            'rgba(168, 85, 247, 1)',
            'rgba(251, 191, 36, 1)'
        ];
        const WARNA_LINGKARAN = [
            'rgba(59, 130, 246, 0.7)',
            'rgba(239, 68, 68, 0.7)',
            'rgba(34, 197, 94, 0.7)',
            'rgba(168, 85, 247, 0.7)',
            'rgba(251, 191, 36, 0.7)'
        ];

        /**
         * Mengambil data terbaru dari API Laravel
         */
        async function ambilDataDariServer() {
            try {
                const respons = await fetch('/api/data-terbaru');
                const hasil = await respons.json();

                if (hasil.status === 'berhasil' && hasil.jumlah > 0) {
                    perbaruiDiagram(hasil.data);
                    perbaruiTabel(hasil.data);
                    perbaruiStatistik(hasil.data);
                    tandaSambungBerhasil();
                } else {
                    tandaSambungGagal('Tidak ada data');
                }
            } catch (kesalahan) {
                console.error('Gagal mengambil data:', kesalahan);
                tandaSambungGagal('Gagal mengambil data');
            }
        }

        /**
         * Memperbarui semua diagram dengan data terbaru
         */
        function perbaruiDiagram(data) {
            const namaKota = data.map(d => d.kota);
            const dataSuhu = data.map(d => d.nilai_suhu);
            const dataKelembaban = data.map(d => d.nilai_kelembaban);
            const dataAngin = data.map(d => d.kecepatan_angin);

            // Memperbarui Diagram Batang (Suhu)
            if (diagramBatang) {
                diagramBatang.data.labels = namaKota;
                diagramBatang.data.datasets[0].data = dataSuhu;
                diagramBatang.update('none');
            } else {
                diagramBatang = new Chart(document.getElementById('diagramBatang'), {
                    type: 'bar',
                    data: {
                        labels: namaKota,
                        datasets: [{
                            label: 'Suhu (Celsius)',
                            data: dataSuhu,
                            backgroundColor: WARNA_BATANG,
                            borderColor: WARNA_BATANG.map(w => w.replace('0.8', '1')),
                            borderWidth: 1,
                            borderRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(konteks) {
                                        return konteks.parsed.y + ' C';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: false,
                                grid: { color: 'rgba(75, 85, 99, 0.3)' },
                                ticks: { color: '#9CA3AF' }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#9CA3AF' }
                            }
                        }
                    }
                });
            }

            // Memperbarui Diagram Garis (Kelembaban)
            if (diagramGaris) {
                diagramGaris.data.labels = namaKota;
                diagramGaris.data.datasets[0].data = dataKelembaban;
                diagramGaris.update('none');
            } else {
                diagramGaris = new Chart(document.getElementById('diagramGaris'), {
                    type: 'line',
                    data: {
                        labels: namaKota,
                        datasets: [{
                            label: 'Kelembaban (%)',
                            data: dataKelembaban,
                            borderColor: 'rgba(34, 197, 94, 1)',
                            backgroundColor: 'rgba(34, 197, 94, 0.1)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointBackgroundColor: 'rgba(34, 197, 94, 1)',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(konteks) {
                                        return konteks.parsed.y + ' %';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 100,
                                grid: { color: 'rgba(75, 85, 99, 0.3)' },
                                ticks: { color: '#9CA3AF' }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: '#9CA3AF' }
                            }
                        }
                    }
                });
            }

            // Memperbarui Diagram Lingkaran (Kecepatan Angin)
            if (diagramLingkaran) {
                diagramLingkaran.data.labels = namaKota;
                diagramLingkaran.data.datasets[0].data = dataAngin;
                diagramLingkaran.update('none');
            } else {
                diagramLingkaran = new Chart(document.getElementById('diagramLingkaran'), {
                    type: 'doughnut',
                    data: {
                        labels: namaKota,
                        datasets: [{
                            label: 'Kecepatan Angin (km/h)',
                            data: dataAngin,
                            backgroundColor: WARNA_LINGKARAN,
                            borderColor: '#1e293b',
                            borderWidth: 3,
                            hoverOffset: 10
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { color: '#D1D5DB', padding: 15 }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(konteks) {
                                        return konteks.label + ': ' + konteks.parsed + ' km/h';
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }

        /**
         * Memperbarui tabel data detail
         */
        function perbaruiTabel(data) {
            const tubuhTabel = document.getElementById('tabel-data');
            let htmlTabel = '';

            data.forEach((item, indeks) => {
                htmlTabel += `
                    <tr class="hover:bg-gray-800/50 transition-colors">
                        <td class="px-4 py-3 text-gray-300">${indeks + 1}</td>
                        <td class="px-4 py-3 font-medium text-white">${item.kota || '-'}</td>
                        <td class="px-4 py-3 text-gray-400">${item.sumber_api || '-'}</td>
                        <td class="px-4 py-3 text-orange-400 font-semibold">${item.nilai_suhu} C</td>
                        <td class="px-4 py-3 text-green-400 font-semibold">${item.nilai_kelembaban} %</td>
                        <td class="px-4 py-3 text-purple-400 font-semibold">${item.kecepatan_angin} km/h</td>
                        <td class="px-4 py-3 text-gray-400">${item.koordinat_lat}</td>
                        <td class="px-4 py-3 text-gray-400">${item.koordinat_lon}</td>
                        <td class="px-4 py-3 text-gray-400 text-xs">${item.waktu || '-'}</td>
                    </tr>
                `;
            });

            if (data.length === 0) {
                htmlTabel = `
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500">
                            Belum ada data cuaca yang tersimpan di database.
                        </td>
                    </tr>
                `;
            }

            tubuhTabel.innerHTML = htmlTabel;
        }

        /**
         * Memperbarui panel statistik
         */
        function perbaruiStatistik(data) {
            if (data.length === 0) return;

            const jumlahKota = data.length;
            const rataSuhu = (data.reduce((a, b) => a + b.nilai_suhu, 0) / jumlahKota).toFixed(1);
            const suhuTertinggi = Math.max(...data.map(d => d.nilai_suhu));
            const suhuTerendah = Math.min(...data.map(d => d.nilai_suhu));
            const jumlahData = data.length;

            document.getElementById('stat-total-kota').textContent = jumlahKota;
            document.getElementById('stat-rata-suhu').textContent = rataSuhu + ' C';
            document.getElementById('stat-suhu-tinggi').textContent = suhuTertinggi + ' C';
            document.getElementById('stat-suhu-rendah').textContent = suhuTerendah + ' C';
            document.getElementById('stat-jumlah-data').textContent = jumlahData;

            // Memperbarui waktu terakhir diperbarui
            const sekarang = new Date();
            const waktuFormat = sekarang.toLocaleTimeString('id-ID', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('waktu-perbarui').textContent = 'Terakhir diperbarui: ' + waktuFormat;
        }

        /**
         * Menandai status koneksi berhasil
         */
        function tandaSambungBerhasil() {
            document.getElementById('tanda-sambung').className = 'inline-block w-3 h-3 rounded-full bg-green-500';
            document.getElementById('teks-sambung').textContent = 'Tersambung';
            document.getElementById('teks-sambung').className = 'text-sm text-green-400';
        }

        /**
         * Menandai status koneksi gagal
         */
        function tandaSambungGagal(pesan) {
            document.getElementById('tanda-sambung').className = 'inline-block w-3 h-3 rounded-full bg-red-500';
            document.getElementById('teks-sambung').textContent = pesan;
            document.getElementById('teks-sambung').className = 'text-sm text-red-400';
        }

        // Memuat data saat halaman pertama kali dibuka
        document.addEventListener('DOMContentLoaded', function() {
            ambilDataDariServer();

            // Memperbarui data setiap 5 detik (real-time)
            setInterval(ambilDataDariServer, 5000);
        });
    </script>

</body>
</html>
