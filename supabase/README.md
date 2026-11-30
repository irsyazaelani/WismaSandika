# Setup Database Supabase — Wisma Sandika

Skema PostgreSQL ini mengimplementasikan rancangan fisik **Kelompok 2 P4 (Fase 3)** beserta seluruh **80 kamar: grup G1/G2, masing-masing blok Depan/Belakang berisi 20 kamar (10 tiap lantai)** dan **7 data penghuni awal**.

## Langkah Cepat (Supabase Dashboard)

1. Buka [Supabase Dashboard](https://supabase.com/dashboard) dan buat proyek baru (mis. `wisma-sandika`).
2. Masuk ke menu **SQL Editor** -> **New Query**.
3. Salin dan jalankan seluruh isi file **`ALL_IN_ONE_SETUP.sql`** (`supabase/ALL_IN_ONE_SETUP.sql`), atau jalankan berurutan:
   - `supabase/migrations/001_wisma_sandika_schema.sql`
   - `supabase/migrations/002_seed_80_kamar.sql`
4. Masuk ke **Project Settings** -> **API** lalu salin **Project URL** dan **anon public key**.
5. Di folder `web/`, salin `.env.example` menjadi `.env.local`:
   ```env
   VITE_SUPABASE_URL=https://PROJECT_ID.supabase.co
   VITE_SUPABASE_ANON_KEY=eyJ...
   ```
6. Jalankan ulang `npm run dev` atau `npm run build`. Portal otomatis membaca dan menulis ke tabel PostgreSQL Supabase (`pengelola`, `petugas`, `bangunan`, `pengelolaan`, `fasilitas_bersama`, `kamar`, `fasilitas_kamar`, `kamar_fasil`, `penghuni`, `layanan_tambahan`, `penyewaan`, `pembayaran`, `cicilan`, `lunas`, `notifikasi`).
