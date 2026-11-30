export type WismaTab = 'home' | 'denah' | 'tagihan' | 'fasilitas' | 'akun';

export interface PengelolaItem {
  pengelolaId: number;
  nama: string;
  noTelfon: string;
}

export interface PetugasItem {
  petugasId: number;
  pengelolaId: number;
  nama: string;
  noTelfon: string;
  gedungIds: number[];
}

export interface FasilitasBersamaItem {
  fasilBersamaId: number;
  bangunanId: number;
  dapur: string;
  wifi: string;
  kulkas: string;
  kompor: string;
  keamanan: string;
  air: string;
}

export interface BangunanItem {
  bangunanId: number;
  namaBangunan: 'G1 Depan' | 'G1 Belakang' | 'G2 Depan' | 'G2 Belakang';
  kelompokBangunan: 'G1' | 'G2';
  alamat: string;
  fasilitasBersamaId: number;
  keteranganDoc: string;
}

export interface FasilitasKamarItem {
  fasilKamarId: number;
  furnitur: string;
  jenisKamar: 'AC' | 'Non-AC';
  kamarMandi: string;
  tarifBulanan: number;
}

export interface KamarItem {
  kamarId: number;
  bangunanId: number;
  nomorKamar: string;
  lantaiKamar: number;
  namaKamar: string;
  fasilKamarId: number;
  image: string;
}

export interface PenghuniItem {
  penghuniId: number;
  nama: string;
  asalKota: string;
  noTelfonOrangTua: string;
  noTelfon: string;
  email: string;
  password: string;
  laundry: 'Laundry' | null;
}

export interface PenyewaanItem {
  penyewaanId: number;
  penghuniId: number;
  kamarId: number;
  waktuSewa: '1 Bulan' | '3 Bulan' | '6 Bulan' | '1 Tahun';
  tanggalMulai: string;
  tanggalBerakhir: string;
}

export interface PembayaranItem {
  pembayaranId: number;
  penyewaanId: number;
  alamatPembayaran: string;
  besarBiaya: number;
  jenis: 'Lunas' | 'Cicilan';
  besarAngsuran?: number;
  jumlahLunasBulanan?: number;
  tenggatPembayaran: string;
}

export type ActiveUserSession =
  | { kind: 'penghuni'; penghuniId: number }
  | { kind: 'pengelola'; pengelolaId: number };

export const INITIAL_PENGELOLA: PengelolaItem[] = [
  { pengelolaId: 1, nama: 'Bu Novi', noTelfon: '081210000001' },
];

export const INITIAL_PETUGAS: PetugasItem[] = [
  {
    petugasId: 1,
    pengelolaId: 1,
    nama: 'Mang Andri',
    noTelfon: '085610000001',
    gedungIds: [1, 2, 3, 4],
  },
  {
    petugasId: 2,
    pengelolaId: 1,
    nama: 'Istri Mang Andri',
    noTelfon: '085610000002',
    gedungIds: [1, 2, 3, 4],
  },
];

export const INITIAL_BANGUNAN: BangunanItem[] = [
  {
    bangunanId: 1,
    fasilitasBersamaId: 1,
    namaBangunan: 'G1 Depan',
    kelompokBangunan: 'G1',
    alamat: 'Kost Wisma Sandika G1 Depan, Dramaga, Bogor',
    keteranganDoc: '20 Kamar · 10 per lantai',
  },
  {
    bangunanId: 2,
    fasilitasBersamaId: 2,
    namaBangunan: 'G1 Belakang',
    kelompokBangunan: 'G1',
    alamat: 'Kost Wisma Sandika G1 Belakang, Dramaga, Bogor',
    keteranganDoc: '20 Kamar · 10 per lantai',
  },
  {
    bangunanId: 3,
    fasilitasBersamaId: 3,
    namaBangunan: 'G2 Depan',
    kelompokBangunan: 'G2',
    alamat: 'Kost Wisma Sandika G2 Depan, Dramaga, Bogor',
    keteranganDoc: '20 Kamar · 10 per lantai',
  },
  {
    bangunanId: 4,
    fasilitasBersamaId: 4,
    namaBangunan: 'G2 Belakang',
    kelompokBangunan: 'G2',
    alamat: 'Kost Wisma Sandika G2 Belakang, Dramaga, Bogor',
    keteranganDoc: '20 Kamar · 10 per lantai',
  },
];

export const INITIAL_FASILITAS_BERSAMA: FasilitasBersamaItem[] = [1, 2, 3, 4].map((bid) => ({
  fasilBersamaId: bid,
  bangunanId: bid,
  dapur: 'Dapur Bersama',
  wifi: 'Wi-Fi Bersama',
  kulkas: '1 Kulkas Bersama',
  kompor: '1 Kompor Bersama',
  keamanan: 'Keamanan Bersama',
  air: 'Air Bersih',
}));

export const INITIAL_FASILITAS_KAMAR: FasilitasKamarItem[] = [
  {
    fasilKamarId: 1,
    furnitur: 'Kasur, Lemari, Meja Belajar',
    jenisKamar: 'Non-AC',
    kamarMandi: 'Kamar Mandi Dalam',
    tarifBulanan: 1000000,
  },
  {
    fasilKamarId: 2,
    furnitur: 'Kasur, Lemari, Meja Belajar, AC',
    jenisKamar: 'AC',
    kamarMandi: 'Kamar Mandi Dalam',
    tarifBulanan: 1100000,
  },
];

export const FLOOR_ROOM_LAYOUTS = {
  front: {
    row1Left: ['F', 'G'],
    row1Right: ['H', 'I', 'J'],
    row2Left: ['A', 'B'],
    row2Right: ['C', 'D', 'E'],
  },
  back: {
    row1Left: ['P', 'Q'],
    row1Right: ['R', 'S', 'T'],
    row2Left: ['K', 'L'],
    row2Right: ['M', 'N', 'O'],
  },
} as const;

const ROOM_LETTERS_BY_BUILDING: Record<number, readonly string[]> = {
  1: [...FLOOR_ROOM_LAYOUTS.front.row1Left, ...FLOOR_ROOM_LAYOUTS.front.row1Right, ...FLOOR_ROOM_LAYOUTS.front.row2Left, ...FLOOR_ROOM_LAYOUTS.front.row2Right],
  2: [...FLOOR_ROOM_LAYOUTS.back.row1Left, ...FLOOR_ROOM_LAYOUTS.back.row1Right, ...FLOOR_ROOM_LAYOUTS.back.row2Left, ...FLOOR_ROOM_LAYOUTS.back.row2Right],
  3: [...FLOOR_ROOM_LAYOUTS.front.row1Left, ...FLOOR_ROOM_LAYOUTS.front.row1Right, ...FLOOR_ROOM_LAYOUTS.front.row2Left, ...FLOOR_ROOM_LAYOUTS.front.row2Right],
  4: [...FLOOR_ROOM_LAYOUTS.back.row1Left, ...FLOOR_ROOM_LAYOUTS.back.row1Right, ...FLOOR_ROOM_LAYOUTS.back.row2Left, ...FLOOR_ROOM_LAYOUTS.back.row2Right],
};

function groupNameForBuilding(bangunanId: number): 'G1' | 'G2' {
  return bangunanId <= 2 ? 'G1' : 'G2';
}

const SEEDED_SQL_KAMAR: KamarItem[] = [
  {
    kamarId: 1,
    bangunanId: 3,
    nomorKamar: 'B',
    lantaiKamar: 2,
    namaKamar: 'G2 - Atas - B',
    fasilKamarId: 2,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 2,
    bangunanId: 3,
    nomorKamar: 'D',
    lantaiKamar: 1,
    namaKamar: 'G2 - Bawah - D',
    fasilKamarId: 1,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 3,
    bangunanId: 4,
    nomorKamar: 'P',
    lantaiKamar: 1,
    namaKamar: 'G2 - Bawah - P',
    fasilKamarId: 1,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 4,
    bangunanId: 2,
    nomorKamar: 'R',
    lantaiKamar: 1,
    namaKamar: 'G1 - Bawah - R',
    fasilKamarId: 2,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 5,
    bangunanId: 2,
    nomorKamar: 'S',
    lantaiKamar: 1,
    namaKamar: 'G1 - Bawah - S',
    fasilKamarId: 1,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 6,
    bangunanId: 3,
    nomorKamar: 'I',
    lantaiKamar: 1,
    namaKamar: 'G2 - Bawah - I',
    fasilKamarId: 1,
    image: '/assets/wisma-hotel-room.jpg',
  },
  {
    kamarId: 7,
    bangunanId: 3,
    nomorKamar: 'J',
    lantaiKamar: 2,
    namaKamar: 'G2 - Atas - J',
    fasilKamarId: 2,
    image: '/assets/wisma-hotel-room.jpg',
  },
];

function buildAllRoomLayouts(): KamarItem[] {
  const result: KamarItem[] = [...SEEDED_SQL_KAMAR];
  const existingKey = new Set(
    SEEDED_SQL_KAMAR.map((k) => `${k.bangunanId}-${k.lantaiKamar}-${k.nomorKamar}`)
  );

  let nextId = 8;
  for (const bangunanId of [1, 2, 3, 4]) {
    const gedung = groupNameForBuilding(bangunanId);
    for (const lantai of [1, 2]) {
      const lantaiLabel = lantai === 1 ? 'Bawah' : 'Atas';
      const allLetters = ROOM_LETTERS_BY_BUILDING[bangunanId];
      for (const letter of allLetters) {
        const key = `${bangunanId}-${lantai}-${letter}`;
        if (existingKey.has(key)) continue;
        const fasilKamarId =
          lantai === 2
            ? ['M', 'N', 'O'].includes(letter)
              ? 1
              : 2
            : letter === 'R' || letter === 'E'
            ? 2
            : 1;
        result.push({
          kamarId: nextId++,
          bangunanId,
          nomorKamar: letter,
          lantaiKamar: lantai,
          namaKamar: `${gedung} - ${lantaiLabel} - ${letter}`,
          fasilKamarId,
          image: '/assets/wisma-hotel-room.jpg',
        });
      }
    }
  }

  return result;
}

export const INITIAL_KAMAR: KamarItem[] = buildAllRoomLayouts();

export const INITIAL_PENGHUNI: PenghuniItem[] = [
  {
    penghuniId: 1,
    nama: 'Muhammad Irsya Zaelani',
    asalKota: 'Tanggerang',
    noTelfonOrangTua: '0811000001',
    noTelfon: '0821000001',
    email: 'irsya@wismasandika.id',
    password: 'password123',
    laundry: 'Laundry',
  },
  {
    penghuniId: 2,
    nama: 'Abid Rizqi Ananto Putro',
    asalKota: 'Pekalongan',
    noTelfonOrangTua: '0811000002',
    noTelfon: '0821000002',
    email: 'abid@wismasandika.id',
    password: 'password123',
    laundry: null,
  },
  {
    penghuniId: 3,
    nama: 'Syaikhul Akbar',
    asalKota: 'Aceh',
    noTelfonOrangTua: '0811000003',
    noTelfon: '0821000003',
    email: 'syaikhul@wismasandika.id',
    password: 'password123',
    laundry: 'Laundry',
  },
  {
    penghuniId: 4,
    nama: 'Muhammad Davian Shah',
    asalKota: 'Bekasi',
    noTelfonOrangTua: '0811000004',
    noTelfon: '0821000004',
    email: 'davian@wismasandika.id',
    password: 'password123',
    laundry: 'Laundry',
  },
  {
    penghuniId: 5,
    nama: 'Jonathan',
    asalKota: 'Jakarta',
    noTelfonOrangTua: '0811000005',
    noTelfon: '0821000005',
    email: 'jonathan@wismasandika.id',
    password: 'password123',
    laundry: null,
  },
  {
    penghuniId: 6,
    nama: 'Raka',
    asalKota: 'Bekasi',
    noTelfonOrangTua: '0811000006',
    noTelfon: '0821000006',
    email: 'raka@wismasandika.id',
    password: 'password123',
    laundry: 'Laundry',
  },
  {
    penghuniId: 7,
    nama: 'Fazel',
    asalKota: 'Jakarta',
    noTelfonOrangTua: '0811000007',
    noTelfon: '0821000007',
    email: 'fazel@wismasandika.id',
    password: 'password123',
    laundry: null,
  },
];

export const INITIAL_PENYEWAAN: PenyewaanItem[] = [
  {
    penyewaanId: 1,
    penghuniId: 1,
    kamarId: 1,
    waktuSewa: '1 Tahun',
    tanggalMulai: '2026-06-01',
    tanggalBerakhir: '2027-06-01',
  },
  {
    penyewaanId: 2,
    penghuniId: 2,
    kamarId: 2,
    waktuSewa: '6 Bulan',
    tanggalMulai: '2026-08-01',
    tanggalBerakhir: '2027-02-01',
  },
  {
    penyewaanId: 3,
    penghuniId: 3,
    kamarId: 3,
    waktuSewa: '6 Bulan',
    tanggalMulai: '2026-08-15',
    tanggalBerakhir: '2027-02-15',
  },
  {
    penyewaanId: 4,
    penghuniId: 4,
    kamarId: 4,
    waktuSewa: '1 Tahun',
    tanggalMulai: '2026-05-01',
    tanggalBerakhir: '2027-05-01',
  },
  {
    penyewaanId: 5,
    penghuniId: 5,
    kamarId: 5,
    waktuSewa: '3 Bulan',
    tanggalMulai: '2026-09-10',
    tanggalBerakhir: '2026-12-10',
  },
  {
    penyewaanId: 6,
    penghuniId: 6,
    kamarId: 6,
    waktuSewa: '6 Bulan',
    tanggalMulai: '2026-07-10',
    tanggalBerakhir: '2027-01-10',
  },
  {
    penyewaanId: 7,
    penghuniId: 7,
    kamarId: 7,
    waktuSewa: '1 Tahun',
    tanggalMulai: '2026-04-10',
    tanggalBerakhir: '2027-04-10',
  },
];

export const INITIAL_PEMBAYARAN: PembayaranItem[] = [
  {
    pembayaranId: 1,
    penyewaanId: 1,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1100000,
    jenis: 'Lunas',
    jumlahLunasBulanan: 1100000,
    tenggatPembayaran: '2026-12-01',
  },
  {
    pembayaranId: 2,
    penyewaanId: 2,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1000000,
    jenis: 'Lunas',
    jumlahLunasBulanan: 1000000,
    tenggatPembayaran: '2026-12-01',
  },
  {
    pembayaranId: 3,
    penyewaanId: 3,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1000000,
    jenis: 'Lunas',
    jumlahLunasBulanan: 1000000,
    tenggatPembayaran: '2026-12-01',
  },
  {
    pembayaranId: 4,
    penyewaanId: 4,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1100000,
    jenis: 'Lunas',
    jumlahLunasBulanan: 1100000,
    tenggatPembayaran: '2026-12-01',
  },
  {
    pembayaranId: 5,
    penyewaanId: 5,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1000000,
    jenis: 'Cicilan',
    besarAngsuran: 500000,
    tenggatPembayaran: '2026-12-10',
  },
  {
    pembayaranId: 6,
    penyewaanId: 6,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1000000,
    jenis: 'Cicilan',
    besarAngsuran: 500000,
    tenggatPembayaran: '2026-12-10',
  },
  {
    pembayaranId: 7,
    penyewaanId: 7,
    alamatPembayaran: 'Transfer Rekening Bu Novi',
    besarBiaya: 1100000,
    jenis: 'Cicilan',
    besarAngsuran: 550000,
    tenggatPembayaran: '2026-12-10',
  },
];

export function formatRupiah(amount: number): string {
  return 'Rp ' + amount.toLocaleString('id-ID');
}

export function formatTanggalIndo(isoDate: string): string {
  const months = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
  ];
  const parts = isoDate.split('-').map(Number);
  if (parts.length !== 3 || parts.some(Number.isNaN)) return isoDate;
  const [y, m, d] = parts;
  return `${String(d).padStart(2, '0')} ${months[(m - 1) % 12]} ${y}`;
}

export function hitungSisaHari(targetIso: string, refIso?: string): number {
  const today = new Date();
  const todayIso = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
  const [targetYear, targetMonth, targetDay] = targetIso.split('-').map(Number);
  const [refYear, refMonth, refDay] = (refIso ?? todayIso).split('-').map(Number);
  const target = Date.UTC(targetYear, targetMonth - 1, targetDay);
  const reference = Date.UTC(refYear, refMonth - 1, refDay);
  return Math.round((target - reference) / (1000 * 60 * 60 * 24));
}

export function hitungTanggalBerakhir(
  tanggalMulai: string,
  waktuSewa: PenyewaanItem['waktuSewa']
): string {
  const addMonths =
    waktuSewa === '1 Tahun'
      ? 12
      : waktuSewa === '6 Bulan'
      ? 6
      : waktuSewa === '3 Bulan'
      ? 3
      : 1;
  const d = new Date(`${tanggalMulai}T00:00:00`);
  d.setMonth(d.getMonth() + addMonths);
  return d.toISOString().slice(0, 10);
}
