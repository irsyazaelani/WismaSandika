import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import {
  ActiveUserSession,
  BangunanItem,
  FasilitasBersamaItem,
  FasilitasKamarItem,
  INITIAL_BANGUNAN,
  INITIAL_FASILITAS_BERSAMA,
  INITIAL_FASILITAS_KAMAR,
  INITIAL_KAMAR,
  INITIAL_PEMBAYARAN,
  INITIAL_PENGELOLA,
  INITIAL_PENGHUNI,
  INITIAL_PENYEWAAN,
  INITIAL_PETUGAS,
  KamarItem,
  PembayaranItem,
  PengelolaItem,
  PenghuniItem,
  PenyewaanItem,
  PetugasItem,
  WismaTab,
  hitungTanggalBerakhir,
} from '../data/wismaData';
import { isSupabaseConfigured } from '../lib/supabase';
import {
  fetchWismaSnapshot,
  sbAddKamar,
  sbBookKamar,
  sbDeleteKamar,
  sbEmptyKamar,
  sbInsertPenghuni,
  sbToggleLaundry,
  sbUpdateKamarJenis,
  sbUpdatePembayaran,
  sbUpdateTeleponPengelola,
  sbUpdateTeleponPenghuni,
  sbUpdateWaktuSewa,
} from '../lib/wismaSupabase';

export interface PersistedWismaState {
  isAuthenticated: boolean;
  showSplash: boolean;
  rememberMe: boolean;
  session: ActiveUserSession | null;
  activeTab: WismaTab;
  pengelola: PengelolaItem[];
  petugas: PetugasItem[];
  bangunan: BangunanItem[];
  fasilitasBersama: FasilitasBersamaItem[];
  fasilitasKamar: FasilitasKamarItem[];
  kamar: KamarItem[];
  penghuni: PenghuniItem[];
  penyewaan: PenyewaanItem[];
  pembayaran: PembayaranItem[];
  reminderH3Enabled: boolean;
  theme: 'light' | 'dark';
  accent: string;
}

const STORAGE_KEY = 'wisma_sandika_db_v4';

function createInitialState(): PersistedWismaState {
  return {
    isAuthenticated: false,
    showSplash: true,
    rememberMe: true,
    session: null,
    activeTab: 'home',
    pengelola: INITIAL_PENGELOLA,
    petugas: INITIAL_PETUGAS,
    bangunan: INITIAL_BANGUNAN,
    fasilitasBersama: INITIAL_FASILITAS_BERSAMA,
    fasilitasKamar: INITIAL_FASILITAS_KAMAR,
    kamar: INITIAL_KAMAR,
    penghuni: INITIAL_PENGHUNI,
    penyewaan: INITIAL_PENYEWAAN,
    pembayaran: INITIAL_PEMBAYARAN,
    reminderH3Enabled: true,
    theme: 'light',
    accent: '#1d7347',
  };
}

function applyCanonicalDemoRoomLayout<T extends {
  kamar: KamarItem[];
  penghuni: PenghuniItem[];
  penyewaan: PenyewaanItem[];
}>(data: T): T {
  const demoNameById = new Map(INITIAL_PENGHUNI.map((resident) => [resident.penghuniId, resident.nama]));
  const demoResidentIds = new Set(
    data.penghuni
      .filter((resident) => demoNameById.get(resident.penghuniId) === resident.nama)
      .map((resident) => resident.penghuniId)
  );
  const roomByResidentId = new Map(INITIAL_PENYEWAAN.map((lease) => [lease.penghuniId, lease.kamarId]));
  const canonicalRoomIds = new Set(roomByResidentId.values());
  const desiredRooms = INITIAL_KAMAR;
  const desiredKeyToRoom = new Map(desiredRooms.map((room) => [
    `${room.bangunanId}-${room.lantaiKamar}-${room.nomorKamar}`,
    room,
  ]));
  const existingByKey = new Map(data.kamar.map((room) => [
    `${room.bangunanId}-${room.lantaiKamar}-${room.nomorKamar}`,
    room,
  ]));
  let nextId = Math.max(0, ...data.kamar.map((room) => room.kamarId), ...desiredRooms.map((room) => room.kamarId)) + 1;
  const normalizedRooms = desiredRooms.map((desired) => {
    const key = `${desired.bangunanId}-${desired.lantaiKamar}-${desired.nomorKamar}`;
    const existing = existingByKey.get(key);
    return existing
      ? { ...desired, ...existing, namaKamar: desired.namaKamar }
      : { ...desired, kamarId: nextId++ };
  });
  const canonicalIdByResidentId = new Map(INITIAL_PENYEWAAN.map((lease) => {
    const seedRoom = desiredRooms.find((room) => room.kamarId === lease.kamarId);
    const actualRoom = seedRoom
      ? normalizedRooms.find((room) => room.bangunanId === seedRoom.bangunanId && room.lantaiKamar === seedRoom.lantaiKamar && room.nomorKamar === seedRoom.nomorKamar)
      : undefined;
    return [lease.penghuniId, actualRoom?.kamarId ?? lease.kamarId] as const;
  }));
  const desiredKeys = new Set(desiredKeyToRoom.keys());
  return {
    ...data,
    kamar: [...normalizedRooms, ...data.kamar.filter((room) =>
      !desiredKeys.has(`${room.bangunanId}-${room.lantaiKamar}-${room.nomorKamar}`) &&
      !canonicalRoomIds.has(room.kamarId) &&
      !( /^G[1-4] - (Bawah|Atas) - [A-T]$/.test(room.namaKamar) &&
        !desiredKeys.has(`${room.bangunanId}-${room.lantaiKamar}-${room.nomorKamar}`) )
    )],
    penyewaan: data.penyewaan.map((lease) => {
      const canonicalRoomId = canonicalIdByResidentId.get(lease.penghuniId);
      return demoResidentIds.has(lease.penghuniId) && canonicalRoomId !== undefined
        ? { ...lease, kamarId: canonicalRoomId }
        : lease;
    }),
  };
}

function loadInitialState(): PersistedWismaState {
  const base = createInitialState();
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) return base;
    const parsed = JSON.parse(raw) as Partial<PersistedWismaState>;
    const mergeById = <T extends object, K extends keyof T>(defaults: T[], saved: T[] | undefined, idKey: K): T[] => {
      const byId = new Map<unknown, T>(defaults.map((item) => [item[idKey], item]));
      (saved ?? []).forEach((item) => byId.set(item[idKey], { ...byId.get(item[idKey]), ...item } as T));
      return [...byId.values()];
    };
    return applyCanonicalDemoRoomLayout({
      ...base,
      ...parsed,
      bangunan: mergeById(base.bangunan, parsed.bangunan, 'bangunanId').map((building) => {
        const canonical = INITIAL_BANGUNAN.find((item) => item.bangunanId === building.bangunanId);
        return canonical
          ? { ...building, namaBangunan: canonical.namaBangunan, kelompokBangunan: canonical.kelompokBangunan }
          : building;
      }),
      fasilitasBersama: mergeById(base.fasilitasBersama, parsed.fasilitasBersama, 'fasilBersamaId'),
      showSplash: parsed.isAuthenticated ? false : parsed.showSplash ?? true,
    });
  } catch {
    return base;
  }
}

export interface BookingKamarInput {
  penghuniId: number;
  kamarId: number;
  waktuSewa: PenyewaanItem['waktuSewa'];
  jenisBayar: 'Lunas' | 'Cicilan';
  laundry: boolean;
  alamatPembayaran?: string;
  besarBiaya?: number;
  besarAngsuranAwal?: number;
  tenggatPembayaran?: string;
}

export interface TambahPenghuniSewaInput {
  nama: string;
  asalKota?: string;
  noTelfon: string;
  noTelfonOrangTua?: string;
  password?: string;
  kamarId: number;
  waktuSewa: PenyewaanItem['waktuSewa'];
  jenisBayar: 'Lunas' | 'Cicilan';
  laundry: boolean;
  alamatPembayaran?: string;
  besarBiaya?: number;
  besarAngsuranAwal?: number;
  tenggatPembayaran?: string;
}

interface AppContextValue {
  state: PersistedWismaState;
  toastMessage: string | null;
  showToast: (msg: string) => void;
  dismissSplash: () => void;
  reopenSplash: () => void;
  signIn: (
    identifier: string,
    password: string,
    rememberMe: boolean
  ) => { ok: boolean; error?: string };
  signUp: (
    name: string,
    noTelfon: string,
    noOrtu: string,
    password: string
  ) => { ok: boolean; error?: string };
  signInWithAccount: (session: ActiveUserSession) => void;
  signOut: () => void;
  setActiveTab: (tab: WismaTab) => void;
  bookingKamar: (input: BookingKamarInput) => { ok: boolean; message: string };
  tambahPenghuniDanSewaKamar: (
    input: TambahPenghuniSewaInput
  ) => { ok: boolean; message: string };
  bayarCicilanAtauLunasi: (
    pembayaranId: number,
    action: 'bayar_angsuran' | 'lunasi',
    nominalBayar?: number
  ) => void;
  toggleLaundryPenghuni: (penghuniId: number) => void;
  updateTeleponPenghuni: (penghuniId: number, noTelfon: string, noOrtu: string) => void;
  updateTeleponPengelola: (noTelfon: string) => void;
  updateWaktuSewa: (penyewaanId: number, waktuSewa: PenyewaanItem['waktuSewa']) => void;
  pindahAtauTambahKamarBaru: (
    bangunanId: number,
    nomorKamar: string,
    lantaiKamar: number,
    fasilKamarId: number
  ) => void;
  ubahJenisKamarAdmin: (kamarId: number, fasilKamarId: number) => void;
  kosongkanKamarAdmin: (kamarId: number) => void;
  hapusKamar: (kamarId: number) => void;
  setReminderH3Enabled: (enabled: boolean) => void;
  setTheme: (theme: 'light' | 'dark') => void;
  setAccent: (accent: string) => void;
  dbSource: 'supabase' | 'local';
  dbSyncing: boolean;
  syncFromSupabase: () => Promise<void>;
  resetDemoData: () => void;
}

const AppContext = createContext<AppContextValue | null>(null);
const VALID_TABS: WismaTab[] = ['home', 'denah', 'tagihan', 'fasilitas', 'akun'];

export const AppProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [state, setState] = useState<PersistedWismaState>(() => loadInitialState());
  const [toastMessage, setToastMessage] = useState<string | null>(null);
  const [dbSource, setDbSource] = useState<'supabase' | 'local'>('local');
  const [dbSyncing, setDbSyncing] = useState(false);

  const showToast = useCallback((msg: string) => {
    setToastMessage(msg);
  }, []);

  const runRemote = useCallback(
    (task: () => Promise<void>) => {
      if (!isSupabaseConfigured) return;
      task().catch((err: unknown) => {
        const msg = err instanceof Error ? err.message : 'Gagal sinkronisasi';
        showToast(`Supabase: ${msg}`);
      });
    },
    [showToast]
  );

  const syncFromSupabase = useCallback(async () => {
    if (!isSupabaseConfigured) {
      setDbSource('local');
      return;
    }
    setDbSyncing(true);
    try {
      const snap = await fetchWismaSnapshot();
      if (snap) {
        const normalizedSnap = applyCanonicalDemoRoomLayout(snap);
        setState((prev) => ({
          ...prev,
          pengelola: snap.pengelola.length > 0 ? snap.pengelola : prev.pengelola,
          petugas: snap.petugas.length > 0 ? snap.petugas : prev.petugas,
          bangunan: [...new Map([...INITIAL_BANGUNAN, ...snap.bangunan].map((b) => [b.bangunanId, b])).values()].map((building) => {
            const canonical = INITIAL_BANGUNAN.find((item) => item.bangunanId === building.bangunanId);
            return canonical
              ? { ...building, namaBangunan: canonical.namaBangunan, kelompokBangunan: canonical.kelompokBangunan }
              : building;
          }),
          fasilitasBersama:
            [...new Map([...INITIAL_FASILITAS_BERSAMA, ...snap.fasilitasBersama].map((f) => [f.fasilBersamaId, f])).values()],
          fasilitasKamar:
            snap.fasilitasKamar.length > 0 ? snap.fasilitasKamar : prev.fasilitasKamar,
          kamar: normalizedSnap.kamar,
          penghuni: normalizedSnap.penghuni,
          penyewaan: normalizedSnap.penyewaan,
          pembayaran: normalizedSnap.pembayaran,
        }));
        setDbSource('supabase');
      }
    } catch (err: unknown) {
      const msg = err instanceof Error ? err.message : 'Koneksi gagal';
      showToast(`Supabase offline, mode lokal aktif (${msg})`);
      setDbSource('local');
    } finally {
      setDbSyncing(false);
    }
  }, [showToast]);

  useEffect(() => {
    void syncFromSupabase();
  }, [syncFromSupabase]);

  useEffect(() => {
    if (!toastMessage) return;
    const t = window.setTimeout(() => setToastMessage(null), 2600);
    return () => window.clearTimeout(t);
  }, [toastMessage]);

  useEffect(() => {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
    } catch {
    }
  }, [state]);

  useEffect(() => {
    const targetHash = state.showSplash
      ? '#/splash'
      : !state.isAuthenticated
      ? '#/login'
      : `#/${state.activeTab}`;
    if (window.location.hash !== targetHash) {
      window.history.replaceState(null, '', targetHash);
    }
  }, [state.showSplash, state.isAuthenticated, state.activeTab]);

  useEffect(() => {
    const onHash = () => {
      const h = window.location.hash.replace(/^#\/?/, '') as WismaTab;
      if (VALID_TABS.includes(h)) {
        setState((prev) => {
          const isResident = prev.session?.kind === 'penghuni';
          const safeTab: WismaTab =
            isResident && h !== 'home' && h !== 'akun' ? 'home' : h;
          return { ...prev, activeTab: safeTab };
        });
      }
    };
    window.addEventListener('hashchange', onHash);
    return () => window.removeEventListener('hashchange', onHash);
  }, []);

  const dismissSplash = useCallback(() => {
    setState((prev) => ({ ...prev, showSplash: false }));
  }, []);

  const reopenSplash = useCallback(() => {
    setState((prev) => ({ ...prev, showSplash: true }));
  }, []);

  const signIn = useCallback(
    (identifier: string, password: string, rememberMe: boolean) => {
      const q = identifier.trim().toLowerCase();
      if (!q) return { ok: false, error: 'Masukkan nama, email, atau no. HP.' };
      if (password.trim().length < 4) {
        return { ok: false, error: 'Password minimal 4 karakter (demo: password123).' };
      }

      if (q.includes('novi') || q === 'pengelola' || q === 'admin' || q === '081210000001') {
        setState((prev) => ({
          ...prev,
          isAuthenticated: true,
          showSplash: false,
          rememberMe,
          session: { kind: 'pengelola', pengelolaId: 1 },
          activeTab: 'home',
        }));
        showToast('Masuk sebagai Admin Pengelola (Bu Novi)');
        return { ok: true };
      }

      const found = state.penghuni.find(
        (p) =>
          p.email.toLowerCase() === q ||
          p.nama.toLowerCase().includes(q) ||
          p.noTelfon === q
      );

      if (!found) {
        return {
          ok: false,
          error: 'Akun tidak ditemukan. Periksa kembali nama, email, atau nomor HP Anda.',
        };
      }

      if (found.password !== password) {
        return { ok: false, error: 'Kata sandi salah. Silakan coba lagi atau pilih akun demo.' };
      }

      setState((prev) => ({
        ...prev,
        isAuthenticated: true,
        showSplash: false,
        rememberMe,
        session: { kind: 'penghuni', penghuniId: found.penghuniId },
        activeTab: 'home',
      }));
      showToast(`Selamat datang, ${found.nama}`);
      return { ok: true };
    },
    [state.penghuni, showToast]
  );

  const signUp = useCallback(
    (name: string, noTelfon: string, noOrtu: string, password: string) => {
      const cleanName = name.trim();
      const cleanHp = noTelfon.trim();
      if (cleanName.length < 2) {
        return { ok: false, error: 'Masukkan nama lengkap calon penghuni.' };
      }
      if (cleanHp.length < 8) {
        return { ok: false, error: 'Masukkan nomor HP aktif.' };
      }
      if (password.length < 4) {
        return { ok: false, error: 'Password minimal 4 karakter.' };
      }

      const nextPenghuniId =
        Math.max(0, ...state.penghuni.map((p) => p.penghuniId)) + 1;

      const newPenghuni: PenghuniItem = {
        penghuniId: nextPenghuniId,
        nama: cleanName,
        asalKota: 'Bogor',
        noTelfon: cleanHp,
        noTelfonOrangTua: noOrtu.trim() || '0811000099',
        email: `${cleanName.toLowerCase().split(' ')[0]}${nextPenghuniId}@wismasandika.id`,
        password,
        laundry: null,
      };

      setState((prev) => ({
        ...prev,
        isAuthenticated: true,
        showSplash: false,
        session: { kind: 'penghuni', penghuniId: nextPenghuniId },
        penghuni: [...prev.penghuni, newPenghuni],
        activeTab: 'home',
      }));
      runRemote(() => sbInsertPenghuni(newPenghuni));
      showToast(`Akun "${cleanName}" dibuat — silakan pilih gedung, kamar & pembayaran`);
      return { ok: true };
    },
    [state.penghuni, showToast, runRemote]
  );

  const signInWithAccount = useCallback(
    (session: ActiveUserSession) => {
      setState((prev) => ({
        ...prev,
        isAuthenticated: true,
        showSplash: false,
        rememberMe: true,
        session,
        activeTab: 'home',
      }));
    },
    []
  );

  const signOut = useCallback(() => {
    setState((prev) => ({
      ...prev,
      isAuthenticated: false,
      showSplash: false,
      session: null,
    }));
    showToast('Keluar dari Wisma Sandika');
  }, [showToast]);

  const setActiveTab = useCallback((tab: WismaTab) => {
    setState((prev) => {
      const isResident = prev.session?.kind === 'penghuni';
      const safeTab: WismaTab =
        isResident && tab !== 'home' && tab !== 'akun' ? 'home' : tab;
      return { ...prev, activeTab: safeTab };
    });
  }, []);

  const bookingKamar = useCallback(
    (input: BookingKamarInput): { ok: boolean; message: string } => {
      const isSelfOnboardingResident =
        state.session?.kind === 'penghuni' &&
        state.session.penghuniId === input.penghuniId &&
        !state.penyewaan.some((s) => s.penghuniId === input.penghuniId);

      if (state.session?.kind !== 'pengelola' && !isSelfOnboardingResident) {
        return { ok: false, message: 'Hanya Admin Kost atau penghuni baru yang dapat memilih kamar.' };
      }
      const targetKamar = state.kamar.find((k) => k.kamarId === input.kamarId);
      if (!targetKamar) {
        return { ok: false, message: 'Kamar tidak ditemukan.' };
      }
      const alreadyOccupied = state.penyewaan.some(
        (s) => s.kamarId === input.kamarId && s.penghuniId !== input.penghuniId
      );
      if (alreadyOccupied) {
        return { ok: false, message: `Kamar ${targetKamar.namaKamar} sudah terisi.` };
      }

      const fasil =
        state.fasilitasKamar.find((f) => f.fasilKamarId === targetKamar.fasilKamarId) ??
        state.fasilitasKamar[0];
      const tarif =
        input.besarBiaya !== undefined && input.besarBiaya > 0
          ? input.besarBiaya
          : fasil.tarifBulanan;
      const startIso = '2026-11-28';
      const endIso = hitungTanggalBerakhir(startIso, input.waktuSewa);

      const oldSewaIds = state.penyewaan
        .filter((s) => s.penghuniId === input.penghuniId)
        .map((s) => s.penyewaanId);

      const remainingSewa = state.penyewaan.filter(
        (s) => s.penghuniId !== input.penghuniId
      );
      const remainingPay = state.pembayaran.filter(
        (p) => !oldSewaIds.includes(p.penyewaanId)
      );

      const nextSewaId = Math.max(0, ...remainingSewa.map((s) => s.penyewaanId)) + 1;
      const nextPayId = Math.max(0, ...remainingPay.map((p) => p.pembayaranId)) + 1;

      const newSewa: PenyewaanItem = {
        penyewaanId: nextSewaId,
        penghuniId: input.penghuniId,
        kamarId: input.kamarId,
        waktuSewa: input.waktuSewa,
        tanggalMulai: startIso,
        tanggalBerakhir: endIso,
      };

      const dpNominal =
        input.besarAngsuranAwal !== undefined && input.besarAngsuranAwal >= 0
          ? Math.min(tarif, input.besarAngsuranAwal)
          : Math.round(tarif / 2);
      const effectiveJenis: 'Lunas' | 'Cicilan' =
        input.jenisBayar === 'Lunas' || dpNominal >= tarif ? 'Lunas' : 'Cicilan';
      const cleanAlamat =
        (input.alamatPembayaran?.trim() || 'Transfer Rekening Bu Novi').slice(0, 100);

      const newPay: PembayaranItem =
        effectiveJenis === 'Lunas'
          ? {
              pembayaranId: nextPayId,
              penyewaanId: nextSewaId,
              alamatPembayaran: cleanAlamat,
              besarBiaya: tarif,
              jenis: 'Lunas',
              jumlahLunasBulanan: tarif,
              tenggatPembayaran: input.tenggatPembayaran || '2026-12-01',
            }
          : {
              pembayaranId: nextPayId,
              penyewaanId: nextSewaId,
              alamatPembayaran: cleanAlamat,
              besarBiaya: tarif,
              jenis: 'Cicilan',
              besarAngsuran: dpNominal,
              tenggatPembayaran: input.tenggatPembayaran || '2026-12-10',
            };

      setState((prev) => ({
        ...prev,
        penghuni: prev.penghuni.map((ph) =>
          ph.penghuniId === input.penghuniId
            ? { ...ph, laundry: input.laundry ? 'Laundry' : null }
            : ph
        ),
        penyewaan: [...prev.penyewaan.filter((s) => s.penghuniId !== input.penghuniId), newSewa],
        pembayaran: [
          ...prev.pembayaran.filter((p) => !oldSewaIds.includes(p.penyewaanId)),
          newPay,
        ],
      }));

      runRemote(() =>
        sbBookKamar({
          penghuniId: input.penghuniId,
          laundry: input.laundry ? 'Laundry' : null,
          sewa: newSewa,
          payment: newPay,
        })
      );

      const msg = `Kamar ${targetKamar.namaKamar} (${fasil.jenisKamar}) berhasil disewakan (${input.waktuSewa})`;
      showToast(msg);
      return { ok: true, message: msg };
    },
    [state.session, state.kamar, state.penyewaan, state.pembayaran, state.fasilitasKamar, showToast, runRemote]
  );

  const tambahPenghuniDanSewaKamar = useCallback(
    (input: TambahPenghuniSewaInput): { ok: boolean; message: string } => {
      if (state.session?.kind !== 'pengelola') {
        return { ok: false, message: 'Hanya Admin Kost yang dapat menambah penghuni.' };
      }
      const cleanName = input.nama.trim();
      if (cleanName.length < 2) {
        showToast('Masukkan nama lengkap pengisi kost baru');
        return { ok: false, message: 'Masukkan nama lengkap pengisi kost baru.' };
      }
      const targetKamar = state.kamar.find((k) => k.kamarId === input.kamarId);
      if (!targetKamar) {
        return { ok: false, message: 'Kamar tidak ditemukan.' };
      }
      if (state.penyewaan.some((s) => s.kamarId === input.kamarId)) {
        showToast(`Kamar ${targetKamar.namaKamar} sudah terisi`);
        return { ok: false, message: `Kamar ${targetKamar.namaKamar} sudah terisi.` };
      }

      const fasil =
        state.fasilitasKamar.find((f) => f.fasilKamarId === targetKamar.fasilKamarId) ??
        state.fasilitasKamar[0];
      const tarif =
        input.besarBiaya !== undefined && input.besarBiaya > 0
          ? input.besarBiaya
          : fasil.tarifBulanan;
      const startIso = '2026-11-28';
      const endIso = hitungTanggalBerakhir(startIso, input.waktuSewa);

      const nextPenghuniId = Math.max(0, ...state.penghuni.map((p) => p.penghuniId)) + 1;
      const nextSewaId = Math.max(0, ...state.penyewaan.map((s) => s.penyewaanId)) + 1;
      const nextPayId = Math.max(0, ...state.pembayaran.map((p) => p.pembayaranId)) + 1;

      const slug = cleanName.toLowerCase().replace(/[^a-z0-9]/g, '').slice(0, 14) || 'penghuni';
      const newPenghuni: PenghuniItem = {
        penghuniId: nextPenghuniId,
        nama: cleanName,
        asalKota: input.asalKota?.trim() || 'Bogor',
        noTelfon: input.noTelfon.trim() || '0821000099',
        noTelfonOrangTua: input.noTelfonOrangTua?.trim() || '0811000099',
        email: `${slug}${nextPenghuniId}@wismasandika.id`,
        password: input.password?.trim() || 'password123',
        laundry: input.laundry ? 'Laundry' : null,
      };

      const newSewa: PenyewaanItem = {
        penyewaanId: nextSewaId,
        penghuniId: nextPenghuniId,
        kamarId: input.kamarId,
        waktuSewa: input.waktuSewa,
        tanggalMulai: startIso,
        tanggalBerakhir: endIso,
      };

      const dpNominal =
        input.besarAngsuranAwal !== undefined && input.besarAngsuranAwal >= 0
          ? Math.min(tarif, input.besarAngsuranAwal)
          : Math.round(tarif / 2);
      const effectiveJenis: 'Lunas' | 'Cicilan' =
        input.jenisBayar === 'Lunas' || dpNominal >= tarif ? 'Lunas' : 'Cicilan';
      const cleanAlamat =
        (input.alamatPembayaran?.trim() || 'Transfer Rekening Bu Novi').slice(0, 100);

      const newPay: PembayaranItem =
        effectiveJenis === 'Lunas'
          ? {
              pembayaranId: nextPayId,
              penyewaanId: nextSewaId,
              alamatPembayaran: cleanAlamat,
              besarBiaya: tarif,
              jenis: 'Lunas',
              jumlahLunasBulanan: tarif,
              tenggatPembayaran: input.tenggatPembayaran || '2026-12-01',
            }
          : {
              pembayaranId: nextPayId,
              penyewaanId: nextSewaId,
              alamatPembayaran: cleanAlamat,
              besarBiaya: tarif,
              jenis: 'Cicilan',
              besarAngsuran: dpNominal,
              tenggatPembayaran: input.tenggatPembayaran || '2026-12-10',
            };

      setState((prev) => ({
        ...prev,
        penghuni: [...prev.penghuni, newPenghuni],
        penyewaan: [...prev.penyewaan, newSewa],
        pembayaran: [...prev.pembayaran, newPay],
      }));

      runRemote(async () => {
        await sbInsertPenghuni(newPenghuni);
        await sbBookKamar({
          penghuniId: nextPenghuniId,
          laundry: newPenghuni.laundry,
          sewa: newSewa,
          payment: newPay,
        });
      });

      const msg = `${cleanName} ditambahkan ke kamar ${targetKamar.namaKamar} (${effectiveJenis})`;
      showToast(msg);
      return { ok: true, message: msg };
    },
    [state.session, state.kamar, state.penghuni, state.penyewaan, state.pembayaran, state.fasilitasKamar, showToast, runRemote]
  );

  const bayarCicilanAtauLunasi = useCallback(
    (pembayaranId: number, action: 'bayar_angsuran' | 'lunasi', nominalBayar?: number) => {
      if (state.session?.kind !== 'pengelola') return;
      const targetPm = state.pembayaran.find((pm) => pm.pembayaranId === pembayaranId);
      if (!targetPm) return;

      let updatedPm: PembayaranItem;
      if (action === 'lunasi') {
        updatedPm = {
          ...targetPm,
          jenis: 'Lunas',
          jumlahLunasBulanan: targetPm.besarBiaya,
          besarAngsuran: undefined,
        };
      } else {
        const cur = targetPm.besarAngsuran ?? 0;
        const stepAmount =
          nominalBayar !== undefined && nominalBayar > 0
            ? nominalBayar
            : Math.round(targetPm.besarBiaya / 2);
        const next = Math.min(targetPm.besarBiaya, cur + stepAmount);
        updatedPm =
          next >= targetPm.besarBiaya
            ? {
                ...targetPm,
                jenis: 'Lunas',
                jumlahLunasBulanan: targetPm.besarBiaya,
                besarAngsuran: undefined,
              }
            : { ...targetPm, besarAngsuran: next };
      }

      setState((prev) => ({
        ...prev,
        pembayaran: prev.pembayaran.map((pm) =>
          pm.pembayaranId === pembayaranId ? updatedPm : pm
        ),
      }));
      runRemote(() => sbUpdatePembayaran(updatedPm));
      showToast(
        updatedPm.jenis === 'Lunas'
          ? 'Pembayaran lunas via Transfer Rekening Bu Novi'
          : `Cicilan masuk (terbayar ${new Intl.NumberFormat('id-ID').format(updatedPm.besarAngsuran ?? 0)})`
      );
    },
    [state.session, state.pembayaran, showToast, runRemote]
  );

  const toggleLaundryPenghuni = useCallback(
    (penghuniId: number) => {
      const target = state.penghuni.find((p) => p.penghuniId === penghuniId);
      const nextLaundry: 'Laundry' | null = target?.laundry === 'Laundry' ? null : 'Laundry';
      setState((prev) => ({
        ...prev,
        penghuni: prev.penghuni.map((p) =>
          p.penghuniId === penghuniId ? { ...p, laundry: nextLaundry } : p
        ),
      }));
      runRemote(() => sbToggleLaundry(penghuniId, nextLaundry));
      showToast('Status layanan Laundry diperbarui');
    },
    [state.penghuni, showToast, runRemote]
  );

  const updateTeleponPenghuni = useCallback(
    (penghuniId: number, noTelfon: string, noOrtu: string) => {
      const target = state.penghuni.find((p) => p.penghuniId === penghuniId);
      const finalTelp = noTelfon.trim() || target?.noTelfon || '';
      const finalOrtu = noOrtu.trim() || target?.noTelfonOrangTua || '';
      setState((prev) => ({
        ...prev,
        penghuni: prev.penghuni.map((p) =>
          p.penghuniId === penghuniId
            ? { ...p, noTelfon: finalTelp, noTelfonOrangTua: finalOrtu }
            : p
        ),
      }));
      runRemote(() => sbUpdateTeleponPenghuni(penghuniId, finalTelp, finalOrtu));
      showToast('Kontak penghuni & wali berhasil disimpan');
    },
    [state.penghuni, showToast, runRemote]
  );

  const updateTeleponPengelola = useCallback(
    (noTelfon: string) => {
      if (state.session?.kind !== 'pengelola') return;
      const clean = noTelfon.trim();
      if (!clean) return;
      setState((prev) => ({
        ...prev,
        pengelola: prev.pengelola.map((pg) =>
          pg.pengelolaId === 1 ? { ...pg, noTelfon: clean } : pg
        ),
      }));
      runRemote(() => sbUpdateTeleponPengelola(1, clean));
      showToast('Nomor telepon pengelola diperbarui');
    },
    [showToast, runRemote]
  );

  const updateWaktuSewa = useCallback(
    (penyewaanId: number, waktuSewa: PenyewaanItem['waktuSewa']) => {
      const target = state.penyewaan.find((py) => py.penyewaanId === penyewaanId);
      if (!target) return;
      const newEnd = hitungTanggalBerakhir(target.tanggalMulai, waktuSewa);
      setState((prev) => ({
        ...prev,
        penyewaan: prev.penyewaan.map((py) =>
          py.penyewaanId === penyewaanId
            ? { ...py, waktuSewa, tanggalBerakhir: newEnd }
            : py
        ),
      }));
      runRemote(() => sbUpdateWaktuSewa(penyewaanId, waktuSewa, newEnd));
      showToast(`Masa sewa diperbarui menjadi ${waktuSewa}`);
    },
    [state.penyewaan, showToast, runRemote]
  );

  const pindahAtauTambahKamarBaru = useCallback(
    (
      bangunanId: number,
      nomorKamar: string,
      lantaiKamar: number,
      fasilKamarId: number
    ) => {
      if (state.session?.kind !== 'pengelola') return;
      const cleanNum = nomorKamar.trim().toUpperCase();
      if (!cleanNum) return;
      const gedungPrefix = bangunanId <= 2 ? 'G1' : 'G2';
      const lantaiLabel = lantaiKamar >= 2 ? 'Atas' : 'Bawah';
      const nextId = Math.max(0, ...state.kamar.map((k) => k.kamarId)) + 1;
      const newRoom: KamarItem = {
        kamarId: nextId,
        bangunanId,
        nomorKamar: cleanNum,
        lantaiKamar,
        namaKamar: `${gedungPrefix} - ${lantaiLabel} - ${cleanNum}`,
        fasilKamarId,
        image: '/assets/wisma-hotel-room.jpg',
      };
      setState((prev) => ({ ...prev, kamar: [...prev.kamar, newRoom] }));
      runRemote(() => sbAddKamar(newRoom));
      showToast(`Kamar ${newRoom.namaKamar} ditambahkan`);
    },
    [state.kamar, showToast, runRemote]
  );

  const ubahJenisKamarAdmin = useCallback(
    (kamarId: number, fasilKamarId: number) => {
      if (state.session?.kind !== 'pengelola') return;
      setState((prev) => {
        const fasil = prev.fasilitasKamar.find((f) => f.fasilKamarId === fasilKamarId);
        const sewa = prev.penyewaan.find((s) => s.kamarId === kamarId);
        return {
          ...prev,
          kamar: prev.kamar.map((k) =>
            k.kamarId === kamarId ? { ...k, fasilKamarId } : k
          ),
          pembayaran:
            sewa && fasil
              ? prev.pembayaran.map((pm) =>
                  pm.penyewaanId === sewa.penyewaanId
                    ? {
                        ...pm,
                        besarBiaya: fasil.tarifBulanan,
                        jumlahLunasBulanan:
                          pm.jenis === 'Lunas' ? fasil.tarifBulanan : undefined,
                        besarAngsuran:
                          pm.jenis === 'Cicilan'
                            ? Math.round(fasil.tarifBulanan / 2)
                            : undefined,
                      }
                    : pm
                )
              : prev.pembayaran,
        };
      });
      runRemote(() => sbUpdateKamarJenis(kamarId, fasilKamarId));
      showToast(`Tipe fasilitas kamar diperbarui ke ${fasilKamarId === 2 ? 'AC' : 'Non-AC'}`);
    },
    [showToast, runRemote]
  );

  const kosongkanKamarAdmin = useCallback(
    (kamarId: number) => {
      if (state.session?.kind !== 'pengelola') return;
      setState((prev) => {
        const targetSewaIds = prev.penyewaan
          .filter((s) => s.kamarId === kamarId)
          .map((s) => s.penyewaanId);
        return {
          ...prev,
          penyewaan: prev.penyewaan.filter((s) => s.kamarId !== kamarId),
          pembayaran: prev.pembayaran.filter((pm) => !targetSewaIds.includes(pm.penyewaanId)),
        };
      });
      runRemote(() => sbEmptyKamar(kamarId));
      showToast('Kamar dikosongkan dan siap di-booking kembali');
    },
    [showToast, runRemote]
  );

  const hapusKamar = useCallback(
    (kamarId: number) => {
      if (state.session?.kind !== 'pengelola') return;
      const occupied = state.penyewaan.some((s) => s.kamarId === kamarId);
      if (occupied) {
        showToast('Tidak dapat menghapus kamar yang sedang disewa penghuni');
        return;
      }
      setState((prev) => ({
        ...prev,
        kamar: prev.kamar.filter((k) => k.kamarId !== kamarId),
      }));
      runRemote(() => sbDeleteKamar(kamarId));
      showToast('Kamar kosong berhasil dihapus');
    },
    [state.penyewaan, showToast, runRemote]
  );

  const setReminderH3Enabled = useCallback((enabled: boolean) => {
    setState((prev) => ({ ...prev, reminderH3Enabled: enabled }));
  }, []);

  const setTheme = useCallback((theme: 'light' | 'dark') => {
    setState((prev) => ({ ...prev, theme }));
  }, []);

  const setAccent = useCallback((accent: string) => {
    setState((prev) => ({ ...prev, accent }));
  }, []);

  const resetDemoData = useCallback(() => {
    const fresh = createInitialState();
    setState((prev) => ({
      ...fresh,
      isAuthenticated: prev.isAuthenticated,
      showSplash: false,
      session: prev.session,
      theme: prev.theme,
      accent: prev.accent,
    }));
    showToast('Data Wisma Sandika dikembalikan ke kondisi awal');
  }, [showToast]);

  return (
    <AppContext.Provider
      value={{
        state,
        toastMessage,
        showToast,
        dismissSplash,
        reopenSplash,
        signIn,
        signUp,
        signInWithAccount,
        signOut,
        setActiveTab,
        bookingKamar,
        tambahPenghuniDanSewaKamar,
        bayarCicilanAtauLunasi,
        toggleLaundryPenghuni,
        updateTeleponPenghuni,
        updateTeleponPengelola,
        updateWaktuSewa,
        pindahAtauTambahKamarBaru,
        ubahJenisKamarAdmin,
        kosongkanKamarAdmin,
        hapusKamar,
        setReminderH3Enabled,
        setTheme,
        setAccent,
        dbSource,
        dbSyncing,
        syncFromSupabase,
        resetDemoData,
      }}
    >
      {children}
    </AppContext.Provider>
  );
};

export function useApp(): AppContextValue {
  const ctx = useContext(AppContext);
  if (!ctx) throw new Error('useApp must be used inside AppProvider');
  return ctx;
}
