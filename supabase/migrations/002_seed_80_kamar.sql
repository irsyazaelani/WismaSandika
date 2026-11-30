
INSERT INTO public.pengelola (pengelola_id, nama, no_telfon)
VALUES (1, 'Bu Novi', '081210000001')
ON CONFLICT (pengelola_id) DO UPDATE SET nama = EXCLUDED.nama, no_telfon = EXCLUDED.no_telfon;

INSERT INTO public.petugas (petugas_id, pengelola_id, nama, no_telfon) VALUES
  (1, 1, 'Mang Andri', '085610000001'),
  (2, 1, 'Istri Mang Andri', '085610000002')
ON CONFLICT (petugas_id) DO UPDATE SET nama = EXCLUDED.nama, no_telfon = EXCLUDED.no_telfon;

INSERT INTO public.bangunan (bangunan_id, alamat, nama_bangunan) VALUES
  (1, 'Kost Wisma Sandika G1 Depan, Dramaga, Bogor', 'G1 Depan'),
  (2, 'Kost Wisma Sandika G1 Belakang, Dramaga, Bogor', 'G1 Belakang'),
  (3, 'Kost Wisma Sandika G2 Depan, Dramaga, Bogor', 'G2 Depan'),
  (4, 'Kost Wisma Sandika G2 Belakang, Dramaga, Bogor', 'G2 Belakang')
ON CONFLICT (bangunan_id) DO UPDATE SET alamat = EXCLUDED.alamat, nama_bangunan = EXCLUDED.nama_bangunan;

INSERT INTO public.fasilitas_bersama (fasil_bersama_id, bangunan_id, dapur, wi_fi, kulkas, kompor, layanan_keamanan, air) VALUES
  (1, 1, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (2, 2, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (3, 3, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih'),
  (4, 4, 'Dapur Bersama', 'Wi-Fi Bersama', '1 Kulkas Bersama', '1 Kompor Bersama', 'Keamanan Bersama', 'Air Bersih')
ON CONFLICT (fasil_bersama_id) DO UPDATE SET dapur = EXCLUDED.dapur, wi_fi = EXCLUDED.wi_fi;

UPDATE public.bangunan b
SET fasilitas_bersama_id = fb.fasil_bersama_id
FROM public.fasilitas_bersama fb
WHERE fb.bangunan_id = b.bangunan_id
  AND b.fasilitas_bersama_id IS DISTINCT FROM fb.fasil_bersama_id;

INSERT INTO public.pengelolaan (petugas_id, bangunan_id) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4),
  (2, 1), (2, 2), (2, 3), (2, 4)
ON CONFLICT DO NOTHING;

INSERT INTO public.fasilitas_kamar (fasil_kamar_id, furnitur, jenis_kamar, kamar_mandi, tarif_bulanan) VALUES
  (1, 'Kasur, Lemari, Meja Belajar', 'Non-AC', 'Kamar Mandi Dalam', 1000000),
  (2, 'Kasur, Lemari, Meja Belajar, AC', 'AC', 'Kamar Mandi Dalam', 1100000)
ON CONFLICT (fasil_kamar_id) DO UPDATE SET tarif_bulanan = EXCLUDED.tarif_bulanan;

INSERT INTO public.kamar (kamar_id, bangunan_id, nomor_kamar, lantai_kamar, nama_kamar) VALUES
  (1, 3, 'B', 2, 'G2 - Atas - B'),
  (2, 3, 'D', 1, 'G2 - Bawah - D'),
  (3, 4, 'P', 1, 'G2 - Bawah - P'),
  (4, 2, 'R', 1, 'G1 - Bawah - R'),
  (5, 2, 'S', 1, 'G1 - Bawah - S'),
  (6, 3, 'I', 1, 'G2 - Bawah - I'),
  (7, 3, 'J', 2, 'G2 - Atas - J')
ON CONFLICT (kamar_id) DO UPDATE SET
  bangunan_id = EXCLUDED.bangunan_id,
  nomor_kamar = EXCLUDED.nomor_kamar,
  lantai_kamar = EXCLUDED.lantai_kamar,
  nama_kamar = EXCLUDED.nama_kamar;

INSERT INTO public.kamar_fasil (kamar_id, fasil_kamar_id) VALUES
  (1, 2), (2, 1), (3, 1), (4, 2), (5, 1), (6, 1), (7, 2)
ON CONFLICT (kamar_id) DO UPDATE SET fasil_kamar_id = EXCLUDED.fasil_kamar_id;

DO $$
DECLARE
  b_id INTEGER;
  l_num INTEGER;
  l_label TEXT;
  ltr TEXT;
  next_kid INTEGER;
  v_fasil INTEGER;
  v_nama TEXT;
  all_letters TEXT[];
BEGIN
  SELECT COALESCE(MAX(kamar_id), 0) + 1 INTO next_kid FROM public.kamar;
  FOR b_id IN 1..4 LOOP
    FOR l_num IN 1..2 LOOP
      l_label := CASE WHEN l_num = 1 THEN 'Bawah' ELSE 'Atas' END;
      all_letters := CASE
        WHEN b_id IN (1, 3) THEN ARRAY['A','B','C','D','E','F','G','H','I','J']
        ELSE ARRAY['K','L','M','N','O','P','Q','R','S','T']
      END;
      FOREACH ltr IN ARRAY all_letters LOOP
        IF NOT EXISTS (
          SELECT 1 FROM public.kamar
          WHERE bangunan_id = b_id AND lantai_kamar = l_num AND nomor_kamar = ltr
        ) THEN
          v_fasil := CASE
            WHEN l_num = 2 THEN CASE WHEN ltr IN ('M', 'N', 'O') THEN 1 ELSE 2 END
            ELSE CASE WHEN ltr IN ('R', 'E') THEN 2 ELSE 1 END
          END;
          v_nama := 'G' || CASE WHEN b_id <= 2 THEN '1' ELSE '2' END || ' - ' || l_label || ' - ' || ltr;
          INSERT INTO public.kamar (kamar_id, bangunan_id, nomor_kamar, lantai_kamar, nama_kamar)
          VALUES (next_kid, b_id, ltr, l_num, v_nama);
          INSERT INTO public.kamar_fasil (kamar_id, fasil_kamar_id) VALUES (next_kid, v_fasil);
          next_kid := next_kid + 1;
        END IF;
      END LOOP;
    END LOOP;
  END LOOP;
END $$;

INSERT INTO public.penghuni (penghuni_id, nama, asal_kota, no_telfon_orang_tua, no_telfon, email, password) VALUES
  (1, 'Muhammad Irsya Zaelani', 'Tanggerang', '0811000001', '0821000001', 'irsya@wismasandika.id', 'password123'),
  (2, 'Abid Rizqi Ananto Putro', 'Pekalongan', '0811000002', '0821000002', 'abid@wismasandika.id', 'password123'),
  (3, 'Syaikhul Akbar', 'Aceh', '0811000003', '0821000003', 'syaikhul@wismasandika.id', 'password123'),
  (4, 'Muhammad Davian Shah', 'Bekasi', '0811000004', '0821000004', 'davian@wismasandika.id', 'password123'),
  (5, 'Jonathan', 'Jakarta', '0811000005', '0821000005', 'jonathan@wismasandika.id', 'password123'),
  (6, 'Raka', 'Bekasi', '0811000006', '0821000006', 'raka@wismasandika.id', 'password123'),
  (7, 'Fazel', 'Jakarta', '0811000007', '0821000007', 'fazel@wismasandika.id', 'password123')
ON CONFLICT (penghuni_id) DO UPDATE SET nama = EXCLUDED.nama, no_telfon = EXCLUDED.no_telfon;

INSERT INTO public.layanan_tambahan (layananplus_id, penghuni_id, laundry) VALUES
  (1, 1, 'Laundry'),
  (2, 2, NULL),
  (3, 3, 'Laundry'),
  (4, 4, 'Laundry'),
  (5, 5, NULL),
  (6, 6, 'Laundry'),
  (7, 7, NULL)
ON CONFLICT (penghuni_id) DO UPDATE SET laundry = EXCLUDED.laundry;

INSERT INTO public.penyewaan (penyewaan_id, penghuni_id, kamar_id, waktu_sewa, tanggal_mulai, tanggal_berakhir) VALUES
  (1, 1, 1, '1 Tahun', '2026-06-01', '2027-06-01'),
  (2, 2, 2, '6 Bulan', '2026-08-01', '2027-02-01'),
  (3, 3, 3, '6 Bulan', '2026-08-15', '2027-02-15'),
  (4, 4, 4, '1 Tahun', '2026-05-01', '2027-05-01'),
  (5, 5, 5, '3 Bulan', '2026-09-10', '2026-12-10'),
  (6, 6, 6, '6 Bulan', '2026-07-10', '2027-01-10'),
  (7, 7, 7, '1 Tahun', '2026-04-10', '2027-04-10')
ON CONFLICT (penyewaan_id) DO UPDATE SET
  penghuni_id = EXCLUDED.penghuni_id,
  kamar_id = EXCLUDED.kamar_id,
  waktu_sewa = EXCLUDED.waktu_sewa,
  tanggal_mulai = EXCLUDED.tanggal_mulai,
  tanggal_berakhir = EXCLUDED.tanggal_berakhir;

INSERT INTO public.pembayaran (pembayaran_id, penyewaan_id, alamat_pembayaran, besar_biaya) VALUES
  (1, 1, 'Transfer Rekening Bu Novi', 1100000),
  (2, 2, 'Transfer Rekening Bu Novi', 1000000),
  (3, 3, 'Transfer Rekening Bu Novi', 1000000),
  (4, 4, 'Transfer Rekening Bu Novi', 1100000),
  (5, 5, 'Transfer Rekening Bu Novi', 1000000),
  (6, 6, 'Transfer Rekening Bu Novi', 1000000),
  (7, 7, 'Transfer Rekening Bu Novi', 1100000)
ON CONFLICT (pembayaran_id) DO UPDATE SET besar_biaya = EXCLUDED.besar_biaya;

INSERT INTO public.lunas (pembayaran_id, jumlah_lunas_bulanan) VALUES
  (1, 1100000),
  (2, 1000000),
  (3, 1000000),
  (4, 1100000)
ON CONFLICT (pembayaran_id) DO UPDATE SET jumlah_lunas_bulanan = EXCLUDED.jumlah_lunas_bulanan;

INSERT INTO public.cicilan (pembayaran_id, besar_angsuran) VALUES
  (5, 500000),
  (6, 500000),
  (7, 550000)
ON CONFLICT (pembayaran_id) DO UPDATE SET besar_angsuran = EXCLUDED.besar_angsuran;

INSERT INTO public.notifikasi (notifikasi_id, pembayaran_id, tenggat_pembayaran, besar_biaya) VALUES
  (1, 1, '2026-12-01', 1100000),
  (2, 2, '2026-12-01', 1000000),
  (3, 3, '2026-12-01', 1000000),
  (4, 4, '2026-12-01', 1100000),
  (5, 5, '2026-12-10', 1000000),
  (6, 6, '2026-12-10', 1000000),
  (7, 7, '2026-12-10', 1100000)
ON CONFLICT (pembayaran_id) DO UPDATE SET tenggat_pembayaran = EXCLUDED.tenggat_pembayaran;

SELECT setval(pg_get_serial_sequence('public.pengelola', 'pengelola_id'), COALESCE((SELECT MAX(pengelola_id) FROM public.pengelola), 1));
SELECT setval(pg_get_serial_sequence('public.petugas', 'petugas_id'), COALESCE((SELECT MAX(petugas_id) FROM public.petugas), 1));
SELECT setval(pg_get_serial_sequence('public.bangunan', 'bangunan_id'), COALESCE((SELECT MAX(bangunan_id) FROM public.bangunan), 1));
SELECT setval(pg_get_serial_sequence('public.fasilitas_bersama', 'fasil_bersama_id'), COALESCE((SELECT MAX(fasil_bersama_id) FROM public.fasilitas_bersama), 1));
SELECT setval(pg_get_serial_sequence('public.kamar', 'kamar_id'), COALESCE((SELECT MAX(kamar_id) FROM public.kamar), 1));
SELECT setval(pg_get_serial_sequence('public.fasilitas_kamar', 'fasil_kamar_id'), COALESCE((SELECT MAX(fasil_kamar_id) FROM public.fasilitas_kamar), 1));
SELECT setval(pg_get_serial_sequence('public.penghuni', 'penghuni_id'), COALESCE((SELECT MAX(penghuni_id) FROM public.penghuni), 1));
SELECT setval(pg_get_serial_sequence('public.layanan_tambahan', 'layananplus_id'), COALESCE((SELECT MAX(layananplus_id) FROM public.layanan_tambahan), 1));
SELECT setval(pg_get_serial_sequence('public.penyewaan', 'penyewaan_id'), COALESCE((SELECT MAX(penyewaan_id) FROM public.penyewaan), 1));
SELECT setval(pg_get_serial_sequence('public.pembayaran', 'pembayaran_id'), COALESCE((SELECT MAX(pembayaran_id) FROM public.pembayaran), 1));
SELECT setval(pg_get_serial_sequence('public.notifikasi', 'notifikasi_id'), COALESCE((SELECT MAX(notifikasi_id) FROM public.notifikasi), 1));
