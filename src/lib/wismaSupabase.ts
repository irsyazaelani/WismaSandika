import {
  BangunanItem,
  FasilitasBersamaItem,
  FasilitasKamarItem,
  INITIAL_BANGUNAN,
  KamarItem,
  PembayaranItem,
  PengelolaItem,
  PenghuniItem,
  PenyewaanItem,
  PetugasItem,
} from '../data/wismaData';
import { supabase } from './supabase';

export interface WismaSnapshot {
  pengelola: PengelolaItem[];
  petugas: PetugasItem[];
  bangunan: BangunanItem[];
  fasilitasBersama: FasilitasBersamaItem[];
  fasilitasKamar: FasilitasKamarItem[];
  kamar: KamarItem[];
  penghuni: PenghuniItem[];
  penyewaan: PenyewaanItem[];
  pembayaran: PembayaranItem[];
}

export async function fetchWismaSnapshot(): Promise<WismaSnapshot | null> {
  if (!supabase) return null;

  const [
    pengelolaRes,
    petugasRes,
    pengelolaanRes,
    bangunanRes,
    fasilBersamaRes,
    fasilKamarRes,
    kamarRes,
    kamarFasilRes,
    penghuniRes,
    layananRes,
    penyewaanRes,
    pembayaranRes,
    cicilanRes,
    lunasRes,
    notifRes,
  ] = await Promise.all([
    supabase.from('pengelola').select('*').order('pengelola_id'),
    supabase.from('petugas').select('*').order('petugas_id'),
    supabase.from('pengelolaan').select('*'),
    supabase.from('bangunan').select('*').order('bangunan_id'),
    supabase.from('fasilitas_bersama').select('*').order('fasil_bersama_id'),
    supabase.from('fasilitas_kamar').select('*').order('fasil_kamar_id'),
    supabase.from('kamar').select('*').order('kamar_id'),
    supabase.from('kamar_fasil').select('*'),
    supabase.from('penghuni').select('*').order('penghuni_id'),
    supabase.from('layanan_tambahan').select('*'),
    supabase.from('penyewaan').select('*').order('penyewaan_id'),
    supabase.from('pembayaran').select('*').order('pembayaran_id'),
    supabase.from('cicilan').select('*'),
    supabase.from('lunas').select('*'),
    supabase.from('notifikasi').select('*'),
  ]);

  const firstErr = [
    pengelolaRes.error,
    petugasRes.error,
    pengelolaanRes.error,
    bangunanRes.error,
    fasilBersamaRes.error,
    fasilKamarRes.error,
    kamarRes.error,
    kamarFasilRes.error,
    penghuniRes.error,
    layananRes.error,
    penyewaanRes.error,
    pembayaranRes.error,
    cicilanRes.error,
    lunasRes.error,
    notifRes.error,
  ].find(Boolean);

  if (firstErr) {
    throw new Error(firstErr.message);
  }

  const gedungByPetugas = new Map<number, number[]>();
  for (const row of pengelolaanRes.data ?? []) {
    const pid = Number(row.petugas_id);
    const bid = Number(row.bangunan_id);
    const arr = gedungByPetugas.get(pid) ?? [];
    arr.push(bid);
    gedungByPetugas.set(pid, arr);
  }

  const fasilByKamar = new Map<number, number>();
  for (const row of kamarFasilRes.data ?? []) {
    fasilByKamar.set(Number(row.kamar_id), Number(row.fasil_kamar_id));
  }

  const laundryByPenghuni = new Map<number, 'Laundry' | null>();
  for (const row of layananRes.data ?? []) {
    laundryByPenghuni.set(Number(row.penghuni_id), row.laundry === 'Laundry' ? 'Laundry' : null);
  }

  const cicilanByBayar = new Map<number, number>();
  for (const row of cicilanRes.data ?? []) {
    cicilanByBayar.set(Number(row.pembayaran_id), Number(row.besar_angsuran));
  }

  const lunasByBayar = new Map<number, number>();
  for (const row of lunasRes.data ?? []) {
    lunasByBayar.set(Number(row.pembayaran_id), Number(row.jumlah_lunas_bulanan));
  }

  const tenggatByBayar = new Map<number, string>();
  for (const row of notifRes.data ?? []) {
    tenggatByBayar.set(Number(row.pembayaran_id), String(row.tenggat_pembayaran));
  }

  const kamarData = kamarRes.data ?? [];
  if (kamarData.length === 0) {
    return null;
  }

  return {
    pengelola: (pengelolaRes.data ?? []).map((r) => ({
      pengelolaId: Number(r.pengelola_id),
      nama: String(r.nama),
      noTelfon: String(r.no_telfon),
    })),
    petugas: (petugasRes.data ?? []).map((r) => {
      const pid = Number(r.petugas_id);
      return {
        petugasId: pid,
        pengelolaId: Number(r.pengelola_id),
        nama: String(r.nama),
        noTelfon: String(r.no_telfon),
        gedungIds: gedungByPetugas.get(pid) ?? [1, 2, 3, 4],
      };
    }),
    bangunan: (bangunanRes.data ?? []).map((r) => {
      const bangunanId = Number(r.bangunan_id);
      const canonical = INITIAL_BANGUNAN.find((building) => building.bangunanId === bangunanId);
      return {
        bangunanId,
        fasilitasBersamaId: Number(r.fasilitas_bersama_id ?? bangunanId),
        namaBangunan: canonical?.namaBangunan ?? String(r.nama_bangunan) as BangunanItem['namaBangunan'],
        kelompokBangunan: canonical?.kelompokBangunan ?? (bangunanId <= 2 ? 'G1' : 'G2'),
        alamat: String(r.alamat),
        keteranganDoc: '20 Kamar · 10 per lantai',
      };
    }),
    fasilitasBersama: (fasilBersamaRes.data ?? []).map((r) => ({
      fasilBersamaId: Number(r.fasil_bersama_id),
      bangunanId: Number(r.bangunan_id),
      dapur: String(r.dapur),
      wifi: String(r.wi_fi),
      kulkas: String(r.kulkas),
      kompor: String(r.kompor),
      keamanan: String(r.layanan_keamanan),
      air: String(r.air ?? 'Air Bersih'),
    })),
    fasilitasKamar: (fasilKamarRes.data ?? []).map((r) => ({
      fasilKamarId: Number(r.fasil_kamar_id),
      furnitur: String(r.furnitur),
      jenisKamar: r.jenis_kamar === 'AC' ? 'AC' : 'Non-AC',
      kamarMandi: String(r.kamar_mandi),
      tarifBulanan: Number(r.tarif_bulanan),
    })),
    kamar: kamarData.map((r) => ({
      kamarId: Number(r.kamar_id),
      bangunanId: Number(r.bangunan_id),
      nomorKamar: String(r.nomor_kamar),
      lantaiKamar: Number(r.lantai_kamar),
      namaKamar: String(r.nama_kamar),
      fasilKamarId: fasilByKamar.get(Number(r.kamar_id)) ?? 1,
      image: '/assets/wisma-hotel-room.jpg',
    })),
    penghuni: (penghuniRes.data ?? []).map((r) => {
      const pid = Number(r.penghuni_id);
      return {
        penghuniId: pid,
        nama: String(r.nama),
        asalKota: String(r.asal_kota ?? 'Bogor'),
        noTelfonOrangTua: String(r.no_telfon_orang_tua),
        noTelfon: String(r.no_telfon),
        email: String(r.email),
        password: String(r.password ?? 'password123'),
        laundry: laundryByPenghuni.get(pid) ?? null,
      };
    }),
    penyewaan: (penyewaanRes.data ?? []).map((r) => ({
      penyewaanId: Number(r.penyewaan_id),
      penghuniId: Number(r.penghuni_id),
      kamarId: Number(r.kamar_id),
      waktuSewa: String(r.waktu_sewa) as PenyewaanItem['waktuSewa'],
      tanggalMulai: String(r.tanggal_mulai),
      tanggalBerakhir: String(r.tanggal_berakhir),
    })),
    pembayaran: (pembayaranRes.data ?? []).map((r) => {
      const pbid = Number(r.pembayaran_id);
      const isCicilan = cicilanByBayar.has(pbid) && !lunasByBayar.has(pbid);
      return {
        pembayaranId: pbid,
        penyewaanId: Number(r.penyewaan_id),
        alamatPembayaran: String(r.alamat_pembayaran),
        besarBiaya: Number(r.besar_biaya),
        jenis: isCicilan ? 'Cicilan' : 'Lunas',
        besarAngsuran: cicilanByBayar.get(pbid),
        jumlahLunasBulanan: lunasByBayar.get(pbid),
        tenggatPembayaran: tenggatByBayar.get(pbid) ?? '2026-12-01',
      };
    }),
  };
}

export async function sbInsertPenghuni(item: PenghuniItem): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase.from('penghuni').upsert({
    penghuni_id: item.penghuniId,
    nama: item.nama,
    asal_kota: item.asalKota,
    no_telfon_orang_tua: item.noTelfonOrangTua,
    no_telfon: item.noTelfon,
    email: item.email,
    password: item.password,
  });
  if (error) throw new Error(error.message);

  await supabase.from('layanan_tambahan').upsert(
    { penghuni_id: item.penghuniId, laundry: item.laundry },
    { onConflict: 'penghuni_id' }
  );
}

export async function sbBookKamar(params: {
  penghuniId: number;
  laundry: 'Laundry' | null;
  sewa: PenyewaanItem;
  payment: PembayaranItem;
}): Promise<void> {
  if (!supabase) return;
  const { penghuniId, laundry, sewa, payment } = params;

  await supabase
    .from('layanan_tambahan')
    .upsert({ penghuni_id: penghuniId, laundry }, { onConflict: 'penghuni_id' });

  await supabase.from('penyewaan').delete().eq('penghuni_id', penghuniId);

  const { error: sewaErr } = await supabase.from('penyewaan').upsert({
    penyewaan_id: sewa.penyewaanId,
    penghuni_id: sewa.penghuniId,
    kamar_id: sewa.kamarId,
    waktu_sewa: sewa.waktuSewa,
    tanggal_mulai: sewa.tanggalMulai,
    tanggal_berakhir: sewa.tanggalBerakhir,
  });
  if (sewaErr) throw new Error(sewaErr.message);

  const { error: payErr } = await supabase.from('pembayaran').upsert({
    pembayaran_id: payment.pembayaranId,
    penyewaan_id: payment.penyewaanId,
    alamat_pembayaran: payment.alamatPembayaran,
    besar_biaya: payment.besarBiaya,
  });
  if (payErr) throw new Error(payErr.message);

  if (payment.jenis === 'Lunas') {
    await supabase.from('cicilan').delete().eq('pembayaran_id', payment.pembayaranId);
    await supabase.from('lunas').upsert({
      pembayaran_id: payment.pembayaranId,
      jumlah_lunas_bulanan: payment.jumlahLunasBulanan ?? payment.besarBiaya,
    });
  } else {
    await supabase.from('lunas').delete().eq('pembayaran_id', payment.pembayaranId);
    await supabase.from('cicilan').upsert({
      pembayaran_id: payment.pembayaranId,
      besar_angsuran: payment.besarAngsuran ?? Math.round(payment.besarBiaya / 2),
    });
  }

  await supabase.from('notifikasi').upsert(
    {
      pembayaran_id: payment.pembayaranId,
      tenggat_pembayaran: payment.tenggatPembayaran,
      besar_biaya: payment.besarBiaya,
    },
    { onConflict: 'pembayaran_id' }
  );
}

export async function sbUpdatePembayaran(payment: PembayaranItem): Promise<void> {
  if (!supabase) return;
  if (payment.jenis === 'Lunas') {
    await supabase.from('cicilan').delete().eq('pembayaran_id', payment.pembayaranId);
    const { error } = await supabase.from('lunas').upsert({
      pembayaran_id: payment.pembayaranId,
      jumlah_lunas_bulanan: payment.jumlahLunasBulanan ?? payment.besarBiaya,
    });
    if (error) throw new Error(error.message);
  } else {
    const { error } = await supabase.from('cicilan').upsert({
      pembayaran_id: payment.pembayaranId,
      besar_angsuran: payment.besarAngsuran ?? Math.round(payment.besarBiaya / 2),
    });
    if (error) throw new Error(error.message);
  }
}

export async function sbToggleLaundry(penghuniId: number, laundry: 'Laundry' | null): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase
    .from('layanan_tambahan')
    .upsert({ penghuni_id: penghuniId, laundry }, { onConflict: 'penghuni_id' });
  if (error) throw new Error(error.message);
}

export async function sbUpdateTeleponPenghuni(
  penghuniId: number,
  noTelfon: string,
  noOrtu: string
): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase
    .from('penghuni')
    .update({ no_telfon: noTelfon, no_telfon_orang_tua: noOrtu })
    .eq('penghuni_id', penghuniId);
  if (error) throw new Error(error.message);
}

export async function sbUpdateTeleponPengelola(pengelolaId: number, noTelfon: string): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase
    .from('pengelola')
    .update({ no_telfon: noTelfon })
    .eq('pengelola_id', pengelolaId);
  if (error) throw new Error(error.message);
}

export async function sbUpdateWaktuSewa(
  penyewaanId: number,
  waktuSewa: PenyewaanItem['waktuSewa'],
  tanggalBerakhir: string
): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase
    .from('penyewaan')
    .update({ waktu_sewa: waktuSewa, tanggal_berakhir: tanggalBerakhir })
    .eq('penyewaan_id', penyewaanId);
  if (error) throw new Error(error.message);
}

export async function sbAddKamar(kamar: KamarItem): Promise<void> {
  if (!supabase) return;
  const { error: kmErr } = await supabase.from('kamar').upsert({
    kamar_id: kamar.kamarId,
    bangunan_id: kamar.bangunanId,
    nomor_kamar: kamar.nomorKamar,
    lantai_kamar: kamar.lantaiKamar,
    nama_kamar: kamar.namaKamar,
  });
  if (kmErr) throw new Error(kmErr.message);

  const { error: kfErr } = await supabase.from('kamar_fasil').upsert({
    kamar_id: kamar.kamarId,
    fasil_kamar_id: kamar.fasilKamarId,
  });
  if (kfErr) throw new Error(kfErr.message);
}

export async function sbUpdateKamarJenis(kamarId: number, fasilKamarId: number): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase
    .from('kamar_fasil')
    .upsert({ kamar_id: kamarId, fasil_kamar_id: fasilKamarId });
  if (error) throw new Error(error.message);
}

export async function sbEmptyKamar(kamarId: number): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase.from('penyewaan').delete().eq('kamar_id', kamarId);
  if (error) throw new Error(error.message);
}

export async function sbDeleteKamar(kamarId: number): Promise<void> {
  if (!supabase) return;
  const { error } = await supabase.from('kamar').delete().eq('kamar_id', kamarId);
  if (error) throw new Error(error.message);
}
