"""
Aplikasi Producer Kafka - Pengambil Data Cuaca Global
Mengambil data dari 5 API publik bertema cuaca dan mengirimkannya ke Apache Kafka.
Berjalan terus-menerus sampai pengguna menekan Ctrl+C.
"""

import json
import time
import logging
import requests
from kafka import KafkaProducer
from datetime import datetime

# Konfigurasi logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# Alamat broker Kafka
ALAMAT_BROKER_KAFKA = 'localhost:9092'
NAMA_TOPIK = 'data_cuaca_global'

# Interval pengulangan dalam detik (berapa lama menunggu sebelum mengambil data lagi)
INTERVAL_PENGULANGAN = 10

# Daftar 5 API publik bertema cuaca/klimat
DAFTAR_API_CUACA = [
    {
        'nama': 'Cuaca Jakarta (Open-Meteo)',
        'url': 'https://api.open-meteo.com/v1/forecast?latitude=-6.2088&longitude=106.8456&current=temperature_2m,relative_humidity_2m,wind_speed_10m&timezone=Asia/Jakarta',
        'sumber': 'open-meteo-jakarta'
    },
    {
        'nama': 'Cuaca Tokyo (Open-Meteo)',
        'url': 'https://api.open-meteo.com/v1/forecast?latitude=35.6762&longitude=139.6503&current=temperature_2m,relative_humidity_2m,wind_speed_10m&timezone=Asia/Tokyo',
        'sumber': 'open-meteo-tokyo'
    },
    {
        'nama': 'Cuaca New York (Open-Meteo)',
        'url': 'https://api.open-meteo.com/v1/forecast?latitude=40.7128&longitude=-74.0060&current=temperature_2m,relative_humidity_2m,wind_speed_10m&timezone=America/New_York',
        'sumber': 'open-meteo-newyork'
    },
    {
        'nama': 'Cuaca London (Open-Meteo)',
        'url': 'https://api.open-meteo.com/v1/forecast?latitude=51.5074&longitude=-0.1278&current=temperature_2m,relative_humidity_2m,wind_speed_10m&timezone=Europe/London',
        'sumber': 'open-meteo-london'
    },
    {
        'nama': 'Cuaca Sydney (Open-Meteo)',
        'url': 'https://api.open-meteo.com/v1/forecast?latitude=-33.8688&longitude=151.2093&current=temperature_2m,relative_humidity_2m,wind_speed_10m&timezone=Australia/Sydney',
        'sumber': 'open-meteo-sydney'
    }
]


def buat_producer_kafka():
    """
    Membuat dan mengembalikan instance KafkaProducer.
    Fungsi ini menangani error koneksi ke broker Kafka.
    """
    try:
        producer = KafkaProducer(
            bootstrap_servers=ALAMAT_BROKER_KAFKA,
            value_serializer=lambda v: json.dumps(v).encode('utf-8'),
            key_serializer=lambda k: k.encode('utf-8') if k else None,
            acks='all',
            retries=3,
            request_timeout_ms=30000,
            max_block_ms=5000
        )
        logger.info("Berhasil terhubung ke broker Kafka di %s", ALAMAT_BROKER_KAFKA)
        return producer
    except Exception as kesalahan:
        logger.error("Gagal terhubung ke broker Kafka: %s", str(kesalahan))
        return None


def ambil_data_api(api_config):
    """
    Mengambil data dari satu API publik berdasarkan konfigurasi yang diberikan.
    Mengembalikan data JSON atau None jika terjadi kesalahan.
    """
    nama_api = api_config['nama']
    url_api = api_config['url']

    try:
        logger.info("Mengambil data dari API: %s", nama_api)
        respons = requests.get(url_api, timeout=15)
        respons.raise_for_status()

        data_json = respons.json()
        logger.info("Berhasil mengambil data dari API: %s", nama_api)
        return data_json

    except requests.exceptions.Timeout:
        logger.error("Timeout saat mengambil data dari API: %s", nama_api)
        return None
    except requests.exceptions.ConnectionError:
        logger.error("Kesalahan koneksi ke API: %s", nama_api)
        return None
    except requests.exceptions.HTTPError as kesalahan:
        logger.error("Kesalahan HTTP dari API %s: %s", nama_api, str(kesalahan))
        return None
    except json.JSONDecodeError:
        logger.error("Gagal memecahkan JSON dari API: %s", nama_api)
        return None
    except Exception as kesalahan:
        logger.error("Kesalahan tak terduga saat mengambil data dari API %s: %s", nama_api, str(kesalahan))
        return None


def proses_data_cuaca(data_mentah, api_config):
    """
    Memproses data mentah dari API menjadi format yang siap dikirim ke Kafka.
    Mengekstrak informasi cuaca utama dari respons API.
    """
    try:
        data_sekarang = data_mentah.get('current', {})
        koordinat = {
            'latitude': data_mentah.get('latitude', 0),
            'longitude': data_mentah.get('longitude', 0)
        }

        suhu = data_sekarang.get('temperature_2m', 0)
        kelembaban = data_sekarang.get('relative_humidity_2m', 0)
        kecepatan_angin = data_sekarang.get('wind_speed_10m', 0)
        waktu = data_sekarang.get('time', datetime.now().isoformat())

        # Menentukan nama kota dari nama API
        nama_lengkap = api_config['nama']
        nama_kota = nama_lengkap.split('(')[0].replace('Cuaca ', '').strip()

        data_tersusun = {
            'sumber_api': api_config['sumber'],
            'judul': f"Data Cuaca {nama_kota}",
            'deskripsi': f"Data cuaca real-time untuk {nama_kota} diambil dari {nama_lengkap}",
            'nilai_suhu': float(suhu) if suhu else 0,
            'nilai_kelembaban': float(kelembaban) if kelembaban else 0,
            'kecepatan_angin': float(kecepatan_angin) if kecepatan_angin else 0,
            'koordinat_lat': koordinat['latitude'],
            'koordinat_lon': koordinat['longitude'],
            'kota': nama_kota,
            'negara': '',
            'waktu': waktu,
            'data_lengkap': data_mentah,
            'waktu_pengambilan': datetime.now().isoformat()
        }

        logger.info("Data cuaca untuk %s berhasil diproses", nama_kota)
        return data_tersusun

    except KeyError as kunci:
        logger.error("Kunci tidak ditemukan saat memproses data: %s", str(kunci))
        return None
    except Exception as kesalahan:
        logger.error("Kesalahan saat memproses data cuaca: %s", str(kesalahan))
        return None


def kirim_ke_kafka(producer, data, nama_kota):
    """
    Mengirim data yang sudah diproses ke topik Kafka.
    Menggunakan nama kota sebagai key pesan.
    """
    try:
        future = producer.send(
            topic=NAMA_TOPIK,
            key=nama_kota,
            value=data
        )
        record_metadata = future.get(timeout=10)
        logger.info(
            "Data untuk %s berhasil dikirim ke Kafka - Topic: %s, Partisi: %s, Offset: %s",
            nama_kota,
            record_metadata.topic,
            record_metadata.partition,
            record_metadata.offset
        )
        return True
    except Exception as kesalahan:
        logger.error("Gagal mengirim data ke Kafka untuk %s: %s", nama_kota, str(kesalahan))
        return False


def jalankan_producer():
    """
    Fungsi utama yang menjalankan seluruh alur producer secara berulang:
    1. Membuat koneksi ke Kafka
    2. Mengambil data dari 5 API cuaca secara berulang
    3. Memproses dan mengirim data ke Kafka
    4. Menunggu interval lalu mengulang lagi
    Berhenti hanya saat pengguna menekan Ctrl+C.
    """
    logger.info("=" * 60)
    logger.info("MEMULAI APLIKASI PRODUCER KAFKA - DATA CUACA GLOBAL")
    logger.info("Interval pengulangan: %d detik", INTERVAL_PENGULANGAN)
    logger.info("Tekan Ctrl+C untuk menghentikan aplikasi")
    logger.info("=" * 60)

    # Membuat producer Kafka
    producer = buat_producer_kafka()
    if producer is None:
        logger.error("Tidak dapat melanjutkan tanpa koneksi Kafka. Keluar dari aplikasi.")
        return

    nomor_siklus = 0

    try:
        # Loop tak terbatas - berhenti hanya saat Ctrl+C
        while True:
            nomor_siklus += 1
            jumlah_berhasil = 0
            jumlah_gagal = 0

            logger.info("")
            logger.info(">> SIKLUS KE-%d DIMULAI <<", nomor_siklus)
            logger.info("-" * 40)

            # Iterasi setiap API dan proses datanya
            for indeks, api_config in enumerate(DAFTAR_API_CUACA, start=1):
                logger.info("-" * 40)
                logger.info("Memproses API ke-%d dari %d: %s", indeks, len(DAFTAR_API_CUACA), api_config['nama'])

                # Mengambil data dari API
                data_mentah = ambil_data_api(api_config)

                if data_mentah is None:
                    logger.warning("Melewati API %s karena gagal mengambil data", api_config['nama'])
                    jumlah_gagal += 1
                    continue

                # Memproses data cuaca
                data_tersusun = proses_data_cuaca(data_mentah, api_config)

                if data_tersusun is None:
                    logger.warning("Melewati API %s karena gagal memproses data", api_config['nama'])
                    jumlah_gagal += 1
                    continue

                # Mengirim ke Kafka
                berhasil = kirim_ke_kafka(producer, data_tersusun, data_tersusun['kota'])

                if berhasil:
                    jumlah_berhasil += 1
                else:
                    jumlah_gagal += 1

                # Jeda antar pengiriman untuk memberi waktu broker memproses
                time.sleep(1)

            # Memastikan semua pesan terkirim
            producer.flush()

            # Menampilkan ringkasan siklus
            logger.info("-" * 40)
            logger.info("SIKLUS KE-%d SELESAI", nomor_siklus)
            logger.info("Berhasil: %d, Gagal: %d", jumlah_berhasil, jumlah_gagal)
            logger.info("Menunggu %d detik sebelum siklus berikutnya...", INTERVAL_PENGULANGAN)
            logger.info("-" * 40)

            # Menunggu sebelum siklus berikutnya
            time.sleep(INTERVAL_PENGULANGAN)

    except KeyboardInterrupt:
        logger.info("")
        logger.info("Producer dihentikan oleh pengguna (Ctrl+C)")
    except Exception as kesalahan:
        logger.error("Kesalahan tak terduga saat menjalankan producer: %s", str(kesalahan))
    finally:
        try:
            producer.flush()
            producer.close()
            logger.info("Koneksi ke Kafka telah ditutup")
        except Exception:
            pass

    # Menampilkan ringkasan akhir
    logger.info("=" * 60)
    logger.info("APLIKASI PRODUCER TELAH BERHENTI")
    logger.info("Total siklus yang dijalankan: %d", nomor_siklus)
    logger.info("=" * 60)


if __name__ == '__main__':
    jalankan_producer()
