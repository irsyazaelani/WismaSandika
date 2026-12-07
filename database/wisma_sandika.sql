CREATE DATABASE IF NOT EXISTS wisma_sandika
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE wisma_sandika;

SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS v_ringkasan_okupansi_gedung;
DROP TABLE IF EXISTS notifikasi;
DROP TABLE IF EXISTS lunas;
DROP TABLE IF EXISTS cicilan;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS penyewaan;
DROP TABLE IF EXISTS layanan_tambahan;
DROP TABLE IF EXISTS penghuni;
DROP TABLE IF EXISTS kamar_fasil;
DROP TABLE IF EXISTS fasilitas_kamar;
DROP TABLE IF EXISTS kamar;
DROP TABLE IF EXISTS fasilitas_bersama;
DROP TABLE IF EXISTS pengelolaan;
DROP TABLE IF EXISTS bangunan;
DROP TABLE IF EXISTS petugas;
DROP TABLE IF EXISTS pengelola;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE pengelola (
  pengelola_id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  no_telfon VARCHAR(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE petugas (
  petugas_id INT AUTO_INCREMENT PRIMARY KEY,
  pengelola_id INT NOT NULL,
  nama VARCHAR(100) NOT NULL,
  no_telfon VARCHAR(15) NOT NULL,
  INDEX idx_petugas_pengelola (pengelola_id),
  CONSTRAINT fk_petugas_pengelola
    FOREIGN KEY (pengelola_id) REFERENCES pengelola(pengelola_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bangunan (
  bangunan_id INT AUTO_INCREMENT PRIMARY KEY,
  fasilitas_bersama_id INT NULL UNIQUE,
  alamat TEXT NOT NULL,
  nama_bangunan VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengelolaan (
  petugas_id INT NOT NULL,
  bangunan_id INT NOT NULL,
  PRIMARY KEY (petugas_id, bangunan_id),
  INDEX idx_pengelolaan_bangunan (bangunan_id),
  CONSTRAINT fk_pengelolaan_petugas
    FOREIGN KEY (petugas_id) REFERENCES petugas(petugas_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pengelolaan_bangunan
    FOREIGN KEY (bangunan_id) REFERENCES bangunan(bangunan_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fasilitas_bersama (
  fasil_bersama_id INT AUTO_INCREMENT PRIMARY KEY,
  bangunan_id INT NOT NULL UNIQUE,
  dapur VARCHAR(50) NOT NULL,
  wi_fi VARCHAR(50) NOT NULL,
  kulkas VARCHAR(50) NOT NULL,
  kompor VARCHAR(50) NOT NULL,
  layanan_keamanan VARCHAR(50) NOT NULL,
  air VARCHAR(50) NULL,
  CONSTRAINT fk_fasil_bersama_bangunan
    FOREIGN KEY (bangunan_id) REFERENCES bangunan(bangunan_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kamar (
  kamar_id INT AUTO_INCREMENT PRIMARY KEY,
  bangunan_id INT NOT NULL,
  nomor_kamar VARCHAR(10) NOT NULL,
  lantai_kamar INT NOT NULL CHECK (lantai_kamar IN (1, 2)),
  nama_kamar VARCHAR(50) NOT NULL,
  UNIQUE KEY uq_kamar_gedung_lantai_nomor (bangunan_id, lantai_kamar, nomor_kamar),
  INDEX idx_kamar_bangunan (bangunan_id),
  CONSTRAINT fk_kamar_bangunan
    FOREIGN KEY (bangunan_id) REFERENCES bangunan(bangunan_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fasilitas_kamar (
  fasil_kamar_id INT AUTO_INCREMENT PRIMARY KEY,
  furnitur VARCHAR(100) NOT NULL,
  jenis_kamar VARCHAR(50) NOT NULL CHECK (jenis_kamar IN ('AC', 'Non-AC')),
  kamar_mandi VARCHAR(50) NOT NULL,
  tarif_bulanan INT NOT NULL CHECK (tarif_bulanan > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kamar_fasil (
  kamar_id INT PRIMARY KEY,
  fasil_kamar_id INT NOT NULL,
  INDEX idx_kamar_fasil_type (fasil_kamar_id),
  CONSTRAINT fk_kamar_fasil_kamar
    FOREIGN KEY (kamar_id) REFERENCES kamar(kamar_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_kamar_fasil_jenis
    FOREIGN KEY (fasil_kamar_id) REFERENCES fasilitas_kamar(fasil_kamar_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penghuni (
  penghuni_id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  asal_kota VARCHAR(80) NOT NULL DEFAULT 'Bogor',
  no_telfon_orang_tua VARCHAR(15) NOT NULL,
  no_telfon VARCHAR(15) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(120) NOT NULL DEFAULT 'password123'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE layanan_tambahan (
  layananplus_id INT AUTO_INCREMENT PRIMARY KEY,
  penghuni_id INT NOT NULL UNIQUE,
  laundry VARCHAR(50) NULL,
  CONSTRAINT fk_layanan_penghuni
    FOREIGN KEY (penghuni_id) REFERENCES penghuni(penghuni_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penyewaan (
  penyewaan_id INT AUTO_INCREMENT PRIMARY KEY,
  penghuni_id INT NOT NULL,
  kamar_id INT NOT NULL UNIQUE,
  waktu_sewa VARCHAR(50) NOT NULL CHECK (waktu_sewa IN ('1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun')),
  tanggal_mulai DATE NOT NULL,
  tanggal_berakhir DATE NOT NULL,
  INDEX idx_penyewaan_penghuni (penghuni_id),
  CONSTRAINT fk_penyewaan_penghuni
    FOREIGN KEY (penghuni_id) REFERENCES penghuni(penghuni_id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_penyewaan_kamar
    FOREIGN KEY (kamar_id) REFERENCES kamar(kamar_id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pembayaran (
  pembayaran_id INT AUTO_INCREMENT PRIMARY KEY,
  penyewaan_id INT NOT NULL,
  alamat_pembayaran VARCHAR(100) NOT NULL,
  besar_biaya DECIMAL(12, 2) NOT NULL CHECK (besar_biaya >= 0),
  INDEX idx_pembayaran_penyewaan (penyewaan_id),
  CONSTRAINT fk_pembayaran_penyewaan
    FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(penyewaan_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cicilan (
  pembayaran_id INT PRIMARY KEY,
  besar_angsuran DECIMAL(12, 2) NOT NULL CHECK (besar_angsuran >= 0),
  CONSTRAINT fk_cicilan_pembayaran
    FOREIGN KEY (pembayaran_id) REFERENCES pembayaran(pembayaran_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lunas (
  pembayaran_id INT PRIMARY KEY,
  jumlah_lunas_bulanan DECIMAL(12, 2) NOT NULL CHECK (jumlah_lunas_bulanan >= 0),
  CONSTRAINT fk_lunas_pembayaran
    FOREIGN KEY (pembayaran_id) REFERENCES pembayaran(pembayaran_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifikasi (
  notifikasi_id INT AUTO_INCREMENT PRIMARY KEY,
  pembayaran_id INT NOT NULL UNIQUE,
  tenggat_pembayaran DATE NOT NULL,
  besar_biaya DECIMAL(12, 2) NOT NULL CHECK (besar_biaya >= 0),
  INDEX idx_notifikasi_tenggat (tenggat_pembayaran),
  CONSTRAINT fk_notifikasi_pembayaran
    FOREIGN KEY (pembayaran_id) REFERENCES pembayaran(pembayaran_id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE OR REPLACE VIEW v_ringkasan_okupansi_gedung AS
SELECT
  b.bangunan_id,
  b.nama_bangunan,
  COUNT(k.kamar_id) AS total_kamar,
  COUNT(s.penyewaan_id) AS terisi,
  COUNT(k.kamar_id) - COUNT(s.penyewaan_id) AS kosong
FROM bangunan b
LEFT JOIN kamar k ON k.bangunan_id = b.bangunan_id
LEFT JOIN penyewaan s ON s.kamar_id = k.kamar_id
GROUP BY b.bangunan_id, b.nama_bangunan
ORDER BY b.bangunan_id;

INSERT INTO pengelola (pengelola_id, nama, no_telfon) VALUES
  (1, 'Bu Novi', '081210000001');

INSERT INTO petugas (petugas_id, pengelola_id, nama, no_telfon) VALUES
  (1, 1, 'Mang Andri', '085610000001'),
  (2, 1, 'Istri Mang Andri', '085610000002');

INSERT INTO bangunan (bangunan_id, alamat, nama_bangunan) VALUES
  (1, 'Kost Wisma Sandika G1 Depan, Dramaga, Bogor', 'G1 Depan'),
  (2, 'Kost Wisma Sandika G1 Belakang, Dramaga, Bogor', 'G1 Belakang'),
  (3, 'Kost Wisma Sandika G2 Depan, Dramaga, Bogor', 'G2 Depan'),
  (4, 'Kost Wisma Sandika G2 Belakang, Dramaga, Bogor', 'G2 Belakang');

INSERT INTO fasilitas_bersama (fasil_bersama_id, bangunan_id, dapur, wi_fi, kulkas, kompor, layanan_keamanan, air) VALUES
  (1, 1, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (2, 2, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (3, 3, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (4, 4, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih');

UPDATE bangunan b
INNER JOIN fasilitas_bersama fb ON fb.bangunan_id = b.bangunan_id
SET b.fasilitas_bersama_id = fb.fasil_bersama_id;

ALTER TABLE bangunan
  ADD CONSTRAINT fk_bangunan_fasil_bersama
  FOREIGN KEY (fasilitas_bersama_id) REFERENCES fasilitas_bersama(fasil_bersama_id)
  ON UPDATE CASCADE ON DELETE SET NULL;

INSERT INTO pengelolaan (petugas_id, bangunan_id) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 1), (2, 2), (2, 3), (2, 4);

INSERT INTO fasilitas_kamar (fasil_kamar_id, furnitur, jenis_kamar, kamar_mandi, tarif_bulanan) VALUES
  (1, 'Kasur, Lemari, Meja Belajar', 'Non-AC', 'Kamar Mandi Dalam', 1000000),
  (2, 'Kasur, Lemari, Meja Belajar, AC', 'AC', 'Kamar Mandi Dalam', 1100000);

INSERT INTO kamar (kamar_id, bangunan_id, nomor_kamar, lantai_kamar, nama_kamar) VALUES
  (1, 3, 'B', 2, 'G2 - Atas - B'),
  (2, 3, 'D', 1, 'G2 - Bawah - D'),
  (3, 4, 'P', 1, 'G2 - Bawah - P'),
  (4, 2, 'R', 1, 'G1 - Bawah - R'),
  (5, 2, 'S', 1, 'G1 - Bawah - S'),
  (6, 3, 'I', 1, 'G2 - Bawah - I'),
  (7, 3, 'J', 2, 'G2 - Atas - J'),
  (8, 1, 'A', 1, 'G1 - Bawah - A'),
  (9, 1, 'B', 1, 'G1 - Bawah - B'),
  (10, 1, 'C', 1, 'G1 - Bawah - C'),
  (11, 1, 'D', 1, 'G1 - Bawah - D'),
  (12, 1, 'E', 1, 'G1 - Bawah - E'),
  (13, 1, 'F', 1, 'G1 - Bawah - F'),
  (14, 1, 'G', 1, 'G1 - Bawah - G'),
  (15, 1, 'H', 1, 'G1 - Bawah - H'),
  (16, 1, 'I', 1, 'G1 - Bawah - I'),
  (17, 1, 'J', 1, 'G1 - Bawah - J'),
  (18, 1, 'A', 2, 'G1 - Atas - A'),
  (19, 1, 'B', 2, 'G1 - Atas - B'),
  (20, 1, 'C', 2, 'G1 - Atas - C'),
  (21, 1, 'D', 2, 'G1 - Atas - D'),
  (22, 1, 'E', 2, 'G1 - Atas - E'),
  (23, 1, 'F', 2, 'G1 - Atas - F'),
  (24, 1, 'G', 2, 'G1 - Atas - G'),
  (25, 1, 'H', 2, 'G1 - Atas - H'),
  (26, 1, 'I', 2, 'G1 - Atas - I'),
  (27, 1, 'J', 2, 'G1 - Atas - J'),
  (28, 2, 'K', 1, 'G1 - Bawah - K'),
  (29, 2, 'L', 1, 'G1 - Bawah - L'),
  (30, 2, 'M', 1, 'G1 - Bawah - M'),
  (31, 2, 'N', 1, 'G1 - Bawah - N'),
  (32, 2, 'O', 1, 'G1 - Bawah - O'),
  (33, 2, 'P', 1, 'G1 - Bawah - P'),
  (34, 2, 'Q', 1, 'G1 - Bawah - Q'),
  (35, 2, 'T', 1, 'G1 - Bawah - T'),
  (36, 2, 'K', 2, 'G1 - Atas - K'),
  (37, 2, 'L', 2, 'G1 - Atas - L'),
  (38, 2, 'M', 2, 'G1 - Atas - M'),
  (39, 2, 'N', 2, 'G1 - Atas - N'),
  (40, 2, 'O', 2, 'G1 - Atas - O'),
  (41, 2, 'P', 2, 'G1 - Atas - P'),
  (42, 2, 'Q', 2, 'G1 - Atas - Q'),
  (43, 2, 'R', 2, 'G1 - Atas - R'),
  (44, 2, 'S', 2, 'G1 - Atas - S'),
  (45, 2, 'T', 2, 'G1 - Atas - T'),
  (46, 3, 'A', 1, 'G2 - Bawah - A'),
  (47, 3, 'B', 1, 'G2 - Bawah - B'),
  (48, 3, 'C', 1, 'G2 - Bawah - C'),
  (49, 3, 'E', 1, 'G2 - Bawah - E'),
  (50, 3, 'F', 1, 'G2 - Bawah - F'),
  (51, 3, 'G', 1, 'G2 - Bawah - G'),
  (52, 3, 'H', 1, 'G2 - Bawah - H'),
  (53, 3, 'J', 1, 'G2 - Bawah - J'),
  (54, 3, 'A', 2, 'G2 - Atas - A'),
  (55, 3, 'C', 2, 'G2 - Atas - C'),
  (56, 3, 'D', 2, 'G2 - Atas - D'),
  (57, 3, 'E', 2, 'G2 - Atas - E'),
  (58, 3, 'F', 2, 'G2 - Atas - F'),
  (59, 3, 'G', 2, 'G2 - Atas - G'),
  (60, 3, 'H', 2, 'G2 - Atas - H'),
  (61, 3, 'I', 2, 'G2 - Atas - I'),
  (62, 4, 'K', 1, 'G2 - Bawah - K'),
  (63, 4, 'L', 1, 'G2 - Bawah - L'),
  (64, 4, 'M', 1, 'G2 - Bawah - M'),
  (65, 4, 'N', 1, 'G2 - Bawah - N'),
  (66, 4, 'O', 1, 'G2 - Bawah - O'),
  (67, 4, 'Q', 1, 'G2 - Bawah - Q'),
  (68, 4, 'R', 1, 'G2 - Bawah - R'),
  (69, 4, 'S', 1, 'G2 - Bawah - S'),
  (70, 4, 'T', 1, 'G2 - Bawah - T'),
  (71, 4, 'K', 2, 'G2 - Atas - K'),
  (72, 4, 'L', 2, 'G2 - Atas - L'),
  (73, 4, 'M', 2, 'G2 - Atas - M'),
  (74, 4, 'N', 2, 'G2 - Atas - N'),
  (75, 4, 'O', 2, 'G2 - Atas - O'),
  (76, 4, 'P', 2, 'G2 - Atas - P'),
  (77, 4, 'Q', 2, 'G2 - Atas - Q'),
  (78, 4, 'R', 2, 'G2 - Atas - R'),
  (79, 4, 'S', 2, 'G2 - Atas - S'),
  (80, 4, 'T', 2, 'G2 - Atas - T');

INSERT INTO kamar_fasil (kamar_id, fasil_kamar_id) VALUES
  (1, 2),
  (2, 1),
  (3, 1),
  (4, 2),
  (5, 1),
  (6, 1),
  (7, 2),
  (8, 1),
  (9, 1),
  (10, 1),
  (11, 1),
  (12, 2),
  (13, 1),
  (14, 1),
  (15, 1),
  (16, 1),
  (17, 1),
  (18, 2),
  (19, 2),
  (20, 2),
  (21, 2),
  (22, 2),
  (23, 2),
  (24, 2),
  (25, 2),
  (26, 2),
  (27, 2),
  (28, 1),
  (29, 1),
  (30, 1),
  (31, 1),
  (32, 1),
  (33, 1),
  (34, 1),
  (35, 1),
  (36, 2),
  (37, 2),
  (38, 1),
  (39, 1),
  (40, 1),
  (41, 2),
  (42, 2),
  (43, 2),
  (44, 2),
  (45, 2),
  (46, 1),
  (47, 1),
  (48, 1),
  (49, 2),
  (50, 1),
  (51, 1),
  (52, 1),
  (53, 1),
  (54, 2),
  (55, 2),
  (56, 2),
  (57, 2),
  (58, 2),
  (59, 2),
  (60, 2),
  (61, 2),
  (62, 1),
  (63, 1),
  (64, 1),
  (65, 1),
  (66, 1),
  (67, 1),
  (68, 2),
  (69, 1),
  (70, 1),
  (71, 2),
  (72, 2),
  (73, 1),
  (74, 1),
  (75, 1),
  (76, 2),
  (77, 2),
  (78, 2),
  (79, 2),
  (80, 2);

INSERT INTO penghuni (penghuni_id, nama, asal_kota, no_telfon_orang_tua, no_telfon, email, password) VALUES
  (1, 'Muhammad Irsya Zaelani', 'Tanggerang', '0811000001', '0821000001', 'irsya@wismasandika.id', 'password123'),
  (2, 'Abid Rizqi Ananto Putro', 'Pekalongan', '0811000002', '0821000002', 'abid@wismasandika.id', 'password123'),
  (3, 'Syaikhul Akbar', 'Aceh', '0811000003', '0821000003', 'syaikhul@wismasandika.id', 'password123'),
  (4, 'Muhammad Davian Shah', 'Bekasi', '0811000004', '0821000004', 'davian@wismasandika.id', 'password123'),
  (5, 'Jonathan', 'Jakarta', '0811000005', '0821000005', 'jonathan@wismasandika.id', 'password123'),
  (6, 'Raka', 'Bekasi', '0811000006', '0821000006', 'raka@wismasandika.id', 'password123'),
  (7, 'Fazel', 'Jakarta', '0811000007', '0821000007', 'fazel@wismasandika.id', 'password123');

INSERT INTO layanan_tambahan (layananplus_id, penghuni_id, laundry) VALUES
  (1, 1, 'Laundry'),
  (2, 2, NULL),
  (3, 3, 'Laundry'),
  (4, 4, 'Laundry'),
  (5, 5, NULL),
  (6, 6, 'Laundry'),
  (7, 7, NULL);

INSERT INTO penyewaan (penyewaan_id, penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir) VALUES
  (1, 1, 1, '1 Tahun', '2026-06-01', '2027-06-01'),
  (2, 2, 2, '6 Bulan', '2026-08-01', '2027-02-01'),
  (3, 3, 3, '6 Bulan', '2026-08-15', '2027-02-15'),
  (4, 4, 4, '1 Tahun', '2026-05-01', '2027-05-01'),
  (5, 5, 5, '3 Bulan', '2026-09-10', '2026-12-10'),
  (6, 6, 6, '6 Bulan', '2026-07-10', '2027-01-10'),
  (7, 7, 7, '1 Tahun', '2026-04-10', '2027-04-10');

INSERT INTO pembayaran (pembayaran_id, penyewaan_id, alamat_pembayaran, besar_biaya) VALUES
  (1, 1, 'Transfer Rekening Bu Novi', 1100000),
  (2, 2, 'Transfer Rekening Bu Novi', 1000000),
  (3, 3, 'Transfer Rekening Bu Novi', 1000000),
  (4, 4, 'Transfer Rekening Bu Novi', 1100000),
  (5, 5, 'Transfer Rekening Bu Novi', 1000000),
  (6, 6, 'Transfer Rekening Bu Novi', 1000000),
  (7, 7, 'Transfer Rekening Bu Novi', 1100000);

INSERT INTO lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES
  (1, 1100000),
  (2, 1000000),
  (3, 1000000),
  (4, 1100000);

INSERT INTO cicilan (pembayaran_id, besar_angsuran) VALUES
  (5, 500000),
  (6, 500000),
  (7, 550000);

INSERT INTO notifikasi (notifikasi_id, pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES
  (1, 1, '2026-12-01', 1100000),
  (2, 2, '2026-12-01', 1000000),
  (3, 3, '2026-12-01', 1000000),
  (4, 4, '2026-12-01', 1100000),
  (5, 5, '2026-12-10', 1000000),
  (6, 6, '2026-12-10', 1000000),
  (7, 7, '2026-12-10', 1100000);
