"""
Aplikasi Consumer Kafka - Penerima Data Cuaca Global
Menerima data dari Apache Kafka dan menyimpannya ke database MariaDB.
Berjalan terus-menerus sampai pengguna menekan Ctrl+C.
"""

import json
import time
import logging
import mysql.connector
from kafka import KafkaConsumer
from datetime import datetime

# Konfigurasi logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# Konfigurasi Kafka
ALAMAT_BROKER_KAFKA = 'localhost:9092'
NAMA_TOPIK = 'data_cuaca_global'
NAMA_KONSUMER = 'konsumen_cuaca_group'

# Konfigurasi Database MariaDB
KONFIGURASI_DB = {
    'host': 'localhost',
    'user': 'hafizhtux',
    'password': '123',
    'database': 'db_cuaca',
    'autocommit': True,
    'charset': 'utf8mb4'
}


def buat_koneksi_database():
    """
    Membuat koneksi ke database MariaDB.
    Mengembalikan objek koneksi atau None jika gagal.
    """
    try:
        koneksi = mysql.connector.connect(**KONFIGURASI_DB)
        logger.info("Berhasil terhubung ke database MariaDB")
        return koneksi
    except mysql.connector.Error as kesalahan:
        logger.error("Gagal terhubung ke database MariaDB: %s", str(kesalahan))
        return None


def buat_konsumer_kafka():
    """
    Membuat dan mengembalikan instance KafkaConsumer.
    Consumer ini mendengarkan topik data cuaca global tanpa batas waktu.
    """
    try:
        konsumer = KafkaConsumer(
            NAMA_TOPIK,
            bootstrap_servers=ALAMAT_BROKER_KAFKA,
            group_id=NAMA_KONSUMER,
            value_deserializer=lambda v: json.loads(v.decode('utf-8')),
            key_deserializer=lambda k: k.decode('utf-8') if k else None,
            auto_offset_reset='earliest',
            enable_auto_commit=True,
            auto_commit_interval_ms=5000,
            # consumer_timeout_ms tidak diset agar consumer terus mendengarkan
            # request_timeout_ms harus lebih besar dari session_timeout_ms
            request_timeout_ms=40000,
            session_timeout_ms=30000,
            heartbeat_interval_ms=10000
        )
        logger.info("Berhasil terhubung ke broker Kafka dan mendengarkan topik: %s", NAMA_TOPIK)
        return konsumer
    except Exception as kesalahan:
        logger.error("Gagal terhubung ke broker Kafka: %s", str(kesalahan))
        return None


def simpan_ke_database(koneksi, data_cuaca):
    """
    Menyimpan data cuaca yang diterima dari Kafka ke dalam database MariaDB.
    Mengembalikan True jika berhasil, False jika gagal.
    """
    try:
        kueri_insert = """
            INSERT INTO data_cuaca_global
            (sumber_api, judul, deskripsi, nilai_suhu, nilai_kelembaban,
             kecepatan_angin, koordinat_lat, koordinat_lon, kota, negara, data_lengkap)
            VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s, %s)
        """

        nilai_data = (
            data_cuaca.get('sumber_api', ''),
            data_cuaca.get('judul', ''),
            data_cuaca.get('deskripsi', ''),
            data_cuaca.get('nilai_suhu', 0),
            data_cuaca.get('nilai_kelembaban', 0),
            data_cuaca.get('kecepatan_angin', 0),
            data_cuaca.get('koordinat_lat', 0),
            data_cuaca.get('koordinat_lon', 0),
            data_cuaca.get('kota', ''),
            data_cuaca.get('negara', ''),
            json.dumps(data_cuaca.get('data_lengkap', {}))
        )

        kursor = koneksi.cursor()
        kursor.execute(kueri_insert, nilai_data)
        id_baru = kursor.lastrowid
        kursor.close()

        logger.info(
            "Data cuaca untuk %s berhasil disimpan ke database (ID: %s)",
            data_cuaca.get('kota', 'Tidak Diketahui'),
            str(id_baru)
        )
        return True

    except mysql.connector.Error as kesalahan:
        logger.error("Gagal menyimpan data ke database: %s", str(kesalahan))
        return False
    except Exception as kesalahan:
        logger.error("Kesalahan tak terduga saat menyimpan data: %s", str(kesalahan))
        return False


def catat_log_pengiriman(koneksi, tipe, jumlah, status):
    """
    Mencatat log pengiriman data ke database.
    Digunakan untuk melacak riwayat pengiriman data.
    """
    try:
        kueri_log = """
            INSERT INTO log_pengiriman (tipe_pengiriman, jumlah_data, status)
            VALUES (%s, %s, %s)
        """
        kursor = koneksi.cursor()
        kursor.execute(kueri_log, (tipe, jumlah, status))
        kursor.close()
    except mysql.connector.Error as kesalahan:
        logger.error("Gagal mencatat log pengiriman: %s", str(kesalahan))


def jalankan_konsumer():
    """
    Fungsi utama yang menjalankan seluruh alur konsumer secara berulang:
    1. Membuat koneksi ke MariaDB
    2. Membuat koneksi ke Kafka
    3. Menerima data dari Kafka secara terus-menerus
    4. Menyimpan data ke MariaDB
    Berhenti hanya saat pengguna menekan Ctrl+C.
    """
    logger.info("=" * 60)
    logger.info("MEMULAI APLIKASI KONSUMER KAFKA - PENERIMA DATA CUACA")
    logger.info("Tekan Ctrl+C untuk menghentikan aplikasi")
    logger.info("=" * 60)

    # Membuat koneksi database
    koneksi_db = buat_koneksi_database()
    if koneksi_db is None:
        logger.error("Tidak dapat melanjutkan tanpa koneksi database. Keluar dari aplikasi.")
        return

    # Membuat konsumer Kafka
    konsumer = buat_konsumer_kafka()
    if konsumer is None:
        logger.error("Tidak dapat melanjutkan tanpa koneksi Kafka. Keluar dari aplikasi.")
        return

    jumlah_diterima = 0
    jumlah_berhasil = 0
    jumlah_gagal = 0

    try:
        logger.info("Menunggu pesan dari topik %s...", NAMA_TOPIK)
        logger.info("(Consumer akan terus mendengarkan sampai Ctrl+C ditekan)")

        # Loop tak terbatas - konsumer akan terus mendengarkan pesan baru
        while True:
            # poll() dengan timeout - akan terus menunggu pesan baru
            # timeout_ms=1000 artinya menunggu maks 1 detik per poll
            hasil_poll = konsumer.poll(timeout_ms=1000)

            if not hasil_poll:
                # Tidak ada pesan baru, lanjutkan loop
                continue

            # Proses semua pesan yang diterima
            for topik_partition, daftar_pesan in hasil_poll.items():
                for pesan in daftar_pesan:
                    try:
                        jumlah_diterima += 1
                        data_cuaca = pesan.value

                        logger.info("-" * 40)
                        logger.info(
                            "Pesan ke-%d diterima - Key: %s, Partisi: %d, Offset: %d",
                            jumlah_diterima,
                            pesan.key,
                            pesan.partition,
                            pesan.offset
                        )
                        logger.info("Sumber API: %s", data_cuaca.get('sumber_api', 'Tidak Diketahui'))
                        logger.info("Kota: %s", data_cuaca.get('kota', 'Tidak Diketahui'))
                        logger.info("Suhu: %s derajat Celcius", data_cuaca.get('nilai_suhu', 0))
                        logger.info("Kelembaban: %s persen", data_cuaca.get('nilai_kelembaban', 0))

                        # Menyimpan ke database
                        berhasil = simpan_ke_database(koneksi_db, data_cuaca)

                        if berhasil:
                            jumlah_berhasil += 1
                        else:
                            jumlah_gagal += 1

                    except json.JSONDecodeError:
                        logger.error("Gagal memecahkan pesan JSON dari Kafka")
                        jumlah_gagal += 1
                    except Exception as pesan_error:
                        logger.error("Error saat memproses pesan: %s", str(pesan_error))
                        jumlah_gagal += 1

    except KeyboardInterrupt:
        logger.info("")
        logger.info("Konsumer dihentikan oleh pengguna (Ctrl+C)")
    except Exception as kesalahan:
        logger.error("Kesalahan tak terduga saat menjalankan konsumer: %s", str(kesalahan))
    finally:
        # Mencatat log pengiriman
        try:
            catat_log_pengiriman(
                koneksi_db,
                'kafka_ke_mariadb',
                jumlah_diterima,
                'berhasil' if jumlah_gagal == 0 else 'sebagian_berhasil'
            )
        except Exception:
            pass

        # Menutup koneksi
        try:
            konsumer.close()
            logger.info("Koneksi ke Kafka telah ditutup")
        except Exception:
            pass

        try:
            koneksi_db.close()
            logger.info("Koneksi ke MariaDB telah ditutup")
        except Exception:
            pass

    # Menampilkan ringkasan
    logger.info("=" * 60)
    logger.info("APLIKASI KONSUMER TELAH BERHENTI")
    logger.info("Total pesan diterima: %d", jumlah_diterima)
    logger.info("Berhasil disimpan: %d", jumlah_berhasil)
    logger.info("Gagal: %d", jumlah_gagal)
    logger.info("=" * 60)


if __name__ == '__main__':
    jalankan_konsumer()
