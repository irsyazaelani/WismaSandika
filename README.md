# Wisma Sandika — Aplikasi Web Full PHP + MySQL (Tugas Proyek Fase 4)

Sistem informasi manajemen kost **Wisma Sandika (Dramaga, Bogor)** berbasis **PHP Native + MySQLi (Prepared Statements)** untuk dijalankan pada **XAMPP**, dengan struktur database **100% identik dengan rancangan fisik Fase 3 (Kelompok 2 P4)** dan tampilan antarmuka yang dipertahankan penuh.

---

## 1. Proses Bisnis Utama
**Pengelolaan Kamar, Penyewaan (Penempatan/Booking Penghuni), dan Pembayaran Sewa Kost Wisma Sandika.**

Entitas utama yang diimplementasikan dari skema Fase 3 (15 tabel + 1 view):
- `kamar`, `kamar_fasil`, `fasilitas_kamar`, `bangunan`, `fasilitas_bersama`
- `penghuni`, `layanan_tambahan`
- `penyewaan`
- `pembayaran`, `cicilan`, `lunas`, `notifikasi`
- `pengelola`, `petugas`, `pengelolaan`
- View: `v_ringkasan_okupansi_gedung`

---

## 2. Fitur CRUD yang Diimplementasikan
1. **Modul Kamar (`/kamar/`)**:
   - **Read**: Denah Kursi interaktif 80 kamar (4 gedung × 2 lantai), Preview Denah 3D (`Three.js`), serta tampilan **Tabel Data CRUD** lengkap dengan filter gedung/tipe & tombol aksi per baris.
   - **Create**: Form tambah kamar (`kamar/create.php` & modal `+ Tambah Kamar`) dengan validasi duplikasi & input wajib.
   - **Update**: Form ubah data kamar (`kamar/edit.php` menampilkan data lama gedung, kode, lantai, label, tipe AC/Non-AC -> simpan ke DB) serta tombol cepat ubah tipe AC/Non-AC.
   - **Delete**: Hapus kamar kosong (`kamar/delete.php`) dan kosongkan kamar terisi dengan konfirmasi popup JS `confirm()`.

2. **Modul Penghuni & Penyewaan (`/penghuni/`)**:
   - **Read**: Tabel daftar seluruh penghuni, kontak wali, kamar yang disewa, status laundry, dan status tagihan (`penghuni/index.php`).
   - **Create**: Tambah penghuni baru & penempatan kamar sewa opsional (`penghuni/create.php` & form penempatan di `kamar/index.php`, serta pendaftaran penghuni mandiri di `login.php` + onboarding 3 langkah).
   - **Update**: Form ubah profil penghuni, layanan laundry, kamar sewa, dan durasi sewa (`penghuni/edit.php`).
   - **Delete**: Hapus penghuni beserta transaksi terkait dengan konfirmasi popup JS `confirm()` (`penghuni/delete.php`).

3. **Modul Pembayaran & Tagihan (`/pembayaran/`)**:
   - **Read**: Daftar tagihan (mode Kartu & Tabel CRUD) dengan filter `Semua`, `Cicilan`, `Lunas` (`pembayaran/index.php`).
   - **Create**: Tambah tagihan pembayaran (`pembayaran/create.php` dan otomatis saat penyewaan kamar baru).
   - **Update**: Bayar cicilan bertahap / lunasi otomatis (`pembayaran/pay.php`) serta edit rincian biaya, status, dan tenggat notifikasi (`pembayaran/edit.php`).
   - **Delete**: Hapus data tagihan dengan konfirmasi popup JS `confirm()` (`pembayaran/delete.php`).

4. **Modul Fasilitas & Pengaturan (`/fasilitas/`, `/pengaturan/`)**:
   - Melihat fasilitas tipe kamar, fasilitas bersama per gedung, toggle layanan laundry penghuni ke tabel `layanan_tambahan`, serta pembaruan nomor telepon pengelola/penghuni dan tema tampilan.

---

## 3. Struktur Folder Proyek
```
/WismaSandika-main
  /config
    db.php              # Koneksi MySQLi + helper prepared statement
    auth.php            # Session auth, helper format & query context
    icons.php           # Ikon SVG inline
  /database
    wisma_sandika.sql   # Skema & seed 80 kamar + 7 penghuni (MySQL/XAMPP)
  /layout
    header.php          # Sidebar, topbar, search, notifikasi
    footer.php          # Navigasi mobile, modal tambah kamar, toast
    denah_3d_widget.php # Komponen Denah 3D
  /kamar                # CRUD Kamar (index, create, edit, delete)
  /penghuni             # CRUD Penghuni & Penyewaan (index, create, edit, delete)
  /pembayaran           # CRUD Pembayaran & Tagihan (index, create, edit, delete, pay)
  /fasilitas            # Fasilitas gedung, kamar & toggle laundry
  /pengaturan           # Profil, pengingat H-3, tema terang/gelap & aksen
  /assets               # CSS, JS (app & Denah 3D), gambar
  /supabase             # Referensi skema PostgreSQL Fase 3 asli
  index.php             # Entry point (Splash, Login/Signup, Dashboard/Onboarding)
  login.php             # Proses autentikasi & pendaftaran
  logout.php            # Keluar sesi
  README.md             # Dokumentasi singkat aplikasi
```

---

## 4. Cara Menjalankan di XAMPP
1. Salin folder proyek ini ke direktori `htdocs` XAMPP, misalnya:
   `C:\xampp\htdocs\WismaSandika-main\`
2. Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL**.
3. Buka browser dan kunjungi **`http://localhost/phpmyadmin`**.
4. Klik tab **Import** (atau buat database `wisma_sandika` terlebih dahulu), lalu pilih file:
   `database/wisma_sandika.sql` dan klik **Import / Go**.
5. Cek konfigurasi koneksi pada `config/db.php` (default XAMPP sudah siap pakai: host `127.0.0.1`, port `3306`, user `root`, password kosong `''`, database `wisma_sandika`).
6. Akses aplikasi melalui browser:
   **`http://localhost/WismaSandika-main/`**

### Akun Demo Login
- **Admin Pengelola**: Ketik `Bu Novi` (atau `admin`), kata sandi apa saja min. 4 karakter (mis. `password123`), atau klik **"Pilih Akun Penghuni / Pengelola"**.
- **Penghuni**: Contoh `irsya@wismasandika.id` / `password123`, atau pilih langsung di modal **"Pilih Akun Penghuni / Pengelola"**.
