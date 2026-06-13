# Dokumentasi Sistem Visualisasi Data Cuaca Global

## Arsitektur Sistem

Sistem ini terdiri dari 3 aplikasi utama yang saling terhubung melalui Apache Kafka:

```
[5 API Cuaca Publik] --> [Producer Python] --> [Apache Kafka] --> [Consumer Python] --> [MariaDB] --> [Laravel Web App]
```

Data cuaca dari 5 kota dunia (Jakarta, Tokyo, New York, London, Sydney) diambil secara real-time dari API Open-Meteo, dikirim ke Apache Kafka, diterima oleh consumer, disimpan ke MariaDB, dan divisualisasikan secara real-time di web Laravel.

---

## Komponen Sistem

### 1. Apache Kafka

Apache Kafka berfungsi sebagai message broker yang menghubungkan producer dan consumer.

- Lokasi instalasi: `/var/home/hafizhtux/Downloads/kafka_2.13-4.3.0/`
- Topic: `data_cuaca_global`

**Cara Menjalankan Kafka:**

```bash
# Terminal 1 - Start Zookeeper
/var/home/hafizhtux/Downloads/kafka_2.13-4.3.0/bin/zookeeper-server-start.sh \
  /var/home/hafizhtux/Downloads/kafka_2.13-4.3.0/config/zookeeper.properties

# Terminal 2 - Start Kafka Broker
/var/home/hafizhtux/Downloads/kafka_2.13-4.3.0/bin/kafka-server-start.sh \
  /var/home/hafizhtux/Downloads/kafka_2.13-4.3.0/config/server.properties
```

---

### 2. Producer (Python)

Producer berfungsi mengambil data dari 5 API publik dan mengirimkannya ke Apache Kafka.

- File: `producer/producer_cuaca.py`
- Bahasa: Python
- Library: kafka-python-ng, requests

**API yang Digunakan (Tema Cuaca Global):**

| No | Kota | API Endpoint |
|----|------|-------------|
| 1 | Jakarta | api.open-meteo.com (latitude=-6.2088, longitude=106.8456) |
| 2 | Tokyo | api.open-meteo.com (latitude=35.6762, longitude=139.6503) |
| 3 | New York | api.open-meteo.com (latitude=40.7128, longitude=-74.0060) |
| 4 | London | api.open-meteo.com (latitude=51.5074, longitude=-0.1278) |
| 5 | Sydney | api.open-meteo.com (latitude=-33.8688, longitude=151.2093) |

**Data yang Diambil:**
- Suhu (temperature_2m)
- Kelembaban (relative_humidity_2m)
- Kecepatan angin (wind_speed_10m)
- Koordinat latitude dan longitude
- Waktu pengambilan data

**Cara Menjalankan:**

```bash
python3 /var/home/hafizhtux/Belajar/big\ data/tugasKelompok-tugas3-tugasAkhir/producer/producer_cuaca.py
```

**Fitur:**
- Berjalan terus-menerus (loop) sampai Ctrl+C ditekan
- Interval pengulangan 10 detik antar siklus
- Error handling untuk setiap API
- Logging lengkap untuk monitoring

---

### 3. Consumer (Python)

Consumer berfungsi menerima data dari Apache Kafka dan menyimpannya ke database MariaDB.

- File: `konsumen/konsumen_cuaca.py`
- Bahasa: Python
- Library: kafka-python-ng, mysql-connector-python

**Cara Menjalankan:**

```bash
python3 /var/home/hafizhtux/Belajar/big\ data/tugasKelompok-tugas3-tugasAkhir/konsumen/konsumen_cuaca.py
```

**Fitur:**
- Berjalan terus-menerus (loop) sampai Ctrl+C ditekan
- Menggunakan poll() untuk mendengarkan pesan baru secara real-time
- Auto-commit offset setiap 5 detik
- Error handling untuk koneksi database dan Kafka
- Logging lengkap untuk monitoring

---

### 4. Database MariaDB

MariaDB berfungsi sebagai penyimpanan data cuaca.

- Host: localhost
- Port: 3306
- Database: db_cuaca
- Username: hafizhtux
- Password: 123

**Struktur Tabel:**

**Tabel data_cuaca_global:**

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT AUTO_INCREMENT | Primary key |
| sumber_api | VARCHAR(100) | Sumber API pengambil data |
| judul | VARCHAR(255) | Judul data cuaca |
| deskripsi | TEXT | Deskripsi data |
| nilai_suhu | DECIMAL(10,2) | Suhu dalam Celcius |
| nilai_kelembaban | DECIMAL(10,2) | Kelembaban dalam persen |
| kecepatan_angin | DECIMAL(10,2) | Kecepatan angin km/jam |
| koordinat_lat | DECIMAL(10,6) | Latitude |
| koordinat_lon | DECIMAL(10,6) | Longitude |
| kota | VARCHAR(100) | Nama kota |
| negara | VARCHAR(100) | Nama negara |
| waktu | TIMESTAMP | Waktu penyimpanan |
| data_lengkap | JSON | Data mentah dari API |

**Tabel log_pengiriman:**

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | INT AUTO_INCREMENT | Primary key |
| tipe_pengiriman | VARCHAR(50) | Tipe pengiriman data |
| jumlah_data | INT | Jumlah data yang dikirim |
| status | VARCHAR(20) | Status pengiriman |
| waktu | TIMESTAMP | Waktu pencatatan |

**Tabel sessions:**

| Kolom | Tipe | Keterangan |
|-------|------|------------|
| id | VARCHAR(255) | Primary key |
| user_id | BIGINT UNSIGNED | ID pengguna |
| ip_address | VARCHAR(45) | Alamat IP |
| user_agent | TEXT | User agent browser |
| payload | LONGTEXT | Data session |
| last_activity | INT | Aktivitas terakhir |

---

### 5. Laravel Web Application

Laravel berfungsi sebagai tampilan visualisasi data cuaca secara real-time.

- Folder: `visualisasi_cuaca/`
- Framework: Laravel 13
- PHP: 8.5.6
- Port: 8000

**Cara Menjalankan:**

```bash
cd /var/home/hafizhtux/Belajar/big\ data/tugasKelompok-tugas3-tugasAkhir/visualisasi_cuaca
php artisan serve
```

**Akses Aplikasi:**
- URL: http://localhost:8000

**Fitur Visualisasi:**

1. **Diagram Batang (Bar Chart)**
   - Perbandingan suhu antar 5 kota
   - Warna berbeda untuk setiap kota

2. **Diagram Garis (Line Chart)**
   - Tren kelembaban antar 5 kota
   - Menunjukkan pola perubahan kelembaban

3. **Diagram Lingkaran (Doughnut Chart)**
   - Proporsi kecepatan angin antar 5 kota
   - Menunjukkan perbandingan distribusi angin

4. **Tabel Data Detail**
   - Menampilkan semua data cuaca secara detail
   - Informasi kota, suhu, kelembaban, angin, koordinat, dan waktu

5. **Panel Statistik**
   - Total kota
   - Rata-rata suhu global
   - Suhu tertinggi dan terendah
   - Jumlah data tersimpan

6. **Auto-Refresh Real-Time**
   - Data diperbarui setiap 5 detik secara otomatis
   - Indikator status koneksi (hijau = tersambung, merah = terputus)

**Rute API:**

| Rute | Method | Keterangan |
|------|--------|------------|
| `/` | GET | Halaman utama visualisasi |
| `/api/data-terbaru` | GET | Mengambil data cuaca terbaru |
| `/api/riwayat/{kota}` | GET | Mengambil riwayat data per kota |
| `/api/statistik` | GET | Mengambil statistik data |

---

## Tampilan Aplikasi

### Tampilan Producer dan Consumer di Terminal

Producer berjalan di terminal kiri, mengambil data dari 5 API dan mengirimkannya ke Kafka secara berulang. Consumer berjalan di terminal bawah, menerima data dari Kafka dan menyimpannya ke MariaDB.

![Tampilan Producer dan Consumer](terminal-producer-consumer.jpg)

### Tampilan Laravel di Browser

Halaman utama menampilkan judul, status koneksi real-time, panel statistik, dan tiga jenis diagram visualisasi.

![Tampilan Atas Laravel](laravel-tampilan-atas.jpg)

### Tampilan Diagram Lingkaran dan Tabel Data

Bagian bawah halaman menampilkan diagram lingkaran proporsi kecepatan angin dan tabel data detail lengkap untuk semua kota.

![Tampilan Bawah Laravel](laravel-tampilan-bawah.jpg)

---

## Urutan Menjalankan Sistem

1. **Start Apache Kafka**
   - Jalankan Zookeeper di terminal 1
   - Jalankan Kafka Broker di terminal 2

2. **Start MariaDB**
   ```bash
   sudo systemctl start mariadb
   ```

3. **Start Producer** (terminal 3)
   ```bash
   python3 producer/producer_cuaca.py
   ```

4. **Start Consumer** (terminal 4)
   ```bash
   python3 konsumen/konsumen_cuaca.py
   ```

5. **Start Laravel** (terminal 5)
   ```bash
   cd visualisasi_cuaca
   php artisan serve
   ```

6. **Buka Browser**
   - Akses http://localhost:8000

---

## Dependency / Library yang Digunakan

### Python Producer
- kafka-python-ng (2.2.3)
- requests (2.32.5)

### Python Consumer
- kafka-python-ng (2.2.3)
- mysql-connector-python (8.1.0)

### Laravel
- Laravel Framework 13.14.0
- PHP 8.5.6
- Chart.js 4.4.0 (via CDN)
- Tailwind CSS (via CDN)

---

## Troubleshooting

### Error: Kafka broker tidak bisa terhubung
- Pastikan Zookeeper sudah berjalan terlebih dahulu
- Pastikan Kafka broker sudah berjalan
- Periksa port 9092 masih tersedia

### Error: Koneksi database gagal
- Pastikan MariaDB service sudah berjalan: `sudo systemctl start mariadb`
- Pastikan username dan password sudah benar
- Pastikan database `db_cuaca` sudah dibuat

### Error: Tabel tidak ditemukan di MariaDB
- Jalankan perintah berikut untuk membuat tabel yang diperlukan:
  ```sql
  CREATE DATABASE IF NOT EXISTS db_cuaca;
  USE db_cuaca;
  -- jalankan SQL pembuatan tabel sesuai struktur di atas
  ```

### Laravel menampilkan error 500
- Pastikan database MariaDB sudah terhubung
- Pastikan tabel `sessions` sudah ada di database
- Jalankan: `php artisan config:clear`
