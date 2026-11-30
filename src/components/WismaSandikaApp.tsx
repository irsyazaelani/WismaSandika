import React, { useEffect, useMemo, useRef, useState, type CSSProperties, type ReactNode } from 'react';
import { AnimatePresence, MotionConfig, animate, motion, useMotionValue, useReducedMotion } from 'motion/react';
import {
  ArrowUpRight,
  Banknote,
  BedDouble,
  Bell,
  Building2,
  Check,
  ChevronRight,
  Landmark,
  LayoutDashboard,
  LogOut,
  Moon,
  Phone,
  Plus,
  QrCode,
  Receipt,
  RotateCcw,
  Search,
  Settings,
  Sparkles,
  Sun,
  X,
  type LucideIcon,
} from 'lucide-react';
import {
  KamarItem,
  PenyewaanItem,
  WismaTab,
  formatRupiah,
  formatTanggalIndo,
  hitungSisaHari,
} from '../data/wismaData';
import { useApp } from '../state/appContext';
import { CinemaRoomPicker } from './CinemaRoomPicker';
import { DenahKamar3D } from './DenahKamar3D';

type SettingsSection = 'profil' | 'notifikasi' | 'tampilan';
type BillFilter = 'semua' | 'Cicilan' | 'Lunas';

const ACCENTS = [
  { name: 'Forest', value: '#1d7347' },
  { name: 'Cobalt', value: '#1f4fa8' },
  { name: 'Teal', value: '#0f766e' },
  { name: 'Terracotta', value: '#b1491d' },
] as const;

const E_OUT = [0.22, 1, 0.36, 1] as const;

const initials = (name: string) =>
  name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((w) => w[0].toUpperCase())
    .join('');

const formatShortJt = (n: number) => {
  if (n >= 1_000_000) {
    const jt = n / 1_000_000;
    return `Rp ${Number.isInteger(jt) ? jt : jt.toFixed(1).replace('.', ',')} Jt`;
  }
  return formatRupiah(n);
};

function Num({ value, prefix = '', suffix = '' }: { value: number; prefix?: string; suffix?: string }) {
  const mv = useMotionValue(value);
  const [shown, setShown] = useState(value);
  const reduced = useReducedMotion();

  useEffect(() => {
    if (reduced) {
      mv.set(value);
      setShown(value);
      return;
    }
    const ctrl = animate(mv, value, { duration: 0.45, ease: E_OUT, onUpdate: (v) => setShown(Math.round(v)) });
    return () => ctrl.stop();
  }, [mv, reduced, value]);

  return (
    <span className="tabular-nums">
      {prefix}
      {shown}
      {suffix}
    </span>
  );
}

function Switch({ on, onChange, label }: { on: boolean; onChange: (v: boolean) => void; label: string }) {
  return (
    <button
      type="button"
      role="switch"
      aria-checked={on}
      aria-label={label}
      onClick={() => onChange(!on)}
      className={`fy-focus relative inline-flex h-[26px] w-[46px] shrink-0 cursor-pointer items-center rounded-full border-0 p-[3px] transition-colors duration-200 ${
        on ? 'bg-[var(--fy-700)]' : 'bg-[var(--border)]'
      }`}
    >
      <motion.span
        animate={{ x: on ? 20 : 0 }}
        transition={{ type: 'spring', stiffness: 500, damping: 32 }}
        className="block h-5 w-5 rounded-full bg-white shadow-sm"
      />
    </button>
  );
}

function StatusPill({ tone, children }: { tone: 'ok' | 'warn' | 'muted'; children: ReactNode }) {
  const cls =
    tone === 'ok'
      ? 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]'
      : tone === 'warn'
      ? 'bg-[var(--fy-amber-bg)] text-[var(--fy-amber)]'
      : 'bg-[var(--muted)] text-[var(--muted-foreground)]';
  return (
    <span className={`inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold ${cls}`}>
      {children}
    </span>
  );
}

function Card({ children, className = '', area }: { children: ReactNode; className?: string; area?: string }) {
  return (
    <section
      style={area ? { gridArea: area } : undefined}
      className={`rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-[18px] shadow-[var(--fy-shadow)] ${className}`}
    >
      {children}
    </section>
  );
}

function StatCard({
  area,
  hero = false,
  title,
  value,
  sub,
  onClick,
}: {
  area: string;
  hero?: boolean;
  title: string;
  value: ReactNode;
  sub: string;
  onClick?: () => void;
}) {
  return (
    <motion.button
      type="button"
      onClick={onClick}
      whileHover={{ y: -2 }}
      whileTap={{ scale: 0.99 }}
      transition={{ duration: 0.16, ease: E_OUT }}
      style={{ gridArea: area }}
      className={`fy-focus group relative flex cursor-pointer flex-col justify-between overflow-hidden rounded-[20px] border p-[18px] text-left transition-colors ${
        hero
          ? 'fy-hero border-transparent'
          : 'border-[var(--border)] bg-[var(--card)] text-[var(--card-foreground)] shadow-[var(--fy-shadow)] hover:border-[color-mix(in_srgb,var(--fy-700)_35%,var(--border))]'
      }`}
    >
      <div className="flex w-full items-start justify-between gap-2">
        <span className={`text-[13.5px] font-semibold ${hero ? 'text-white/85' : 'text-[var(--muted-foreground)]'}`}>
          {title}
        </span>
        <span
          className={`grid h-7 w-7 shrink-0 place-items-center rounded-full border transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 ${
            hero ? 'border-white/20 bg-white/10 text-white' : 'border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]'
          }`}
        >
          <ArrowUpRight className="h-3.5 w-3.5" />
        </span>
      </div>
      <div className={`my-2.5 text-[clamp(24px,2.8vw,34px)] font-bold leading-none tracking-[-0.03em] tabular-nums ${hero ? 'text-white' : ''}`}>
        {value}
      </div>
      <div className={`text-[12px] font-medium ${hero ? 'text-white/80' : 'text-[var(--muted-foreground)]'}`}>{sub}</div>
    </motion.button>
  );
}



interface GedungBarData {
  bangunanId: number;
  code: string;
  label: string;
  terisi: number;
  total: number;
}

function BuildingChart({
  data,
  selectedGedungId,
  onSelectGedung,
}: {
  data: GedungBarData[];
  selectedGedungId: number;
  onSelectGedung: (id: number) => void;
}) {
  return (
    <div
      className={`mx-auto mt-3 grid gap-4 pt-2 sm:gap-6 ${
        data.length <= 2 ? 'max-w-[300px] grid-cols-2' : 'grid-cols-4'
      }`}
    >
      {data.map((g, idx) => {
        const pct = g.total > 0 ? Math.round((g.terisi / g.total) * 100) : 0;
        const active = g.bangunanId === selectedGedungId;
        const fillPct = Math.max(pct, g.terisi > 0 ? 16 : 8);
        return (
          <button
            key={g.bangunanId}
            type="button"
            onClick={() => onSelectGedung(g.bangunanId)}
            className="fy-focus group flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-0 bg-transparent p-1 text-center"
          >
            <span
              className={`rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums transition-colors ${
                active
                  ? 'bg-[var(--fy-950)] text-[#f1f8f3]'
                  : 'bg-[var(--muted)] text-[var(--muted-foreground)] group-hover:text-[var(--foreground)]'
              }`}
            >
              {g.terisi}/{g.total}
            </span>
            <div className="fy-hatch relative flex h-[156px] w-full max-w-[68px] items-end overflow-hidden rounded-[99px] p-1">
              <motion.div
                initial={{ height: 0 }}
                animate={{ height: `${fillPct}%` }}
                transition={{ duration: 0.55, delay: idx * 0.06, ease: E_OUT }}
                className="w-full rounded-[99px]"
                style={{
                  background: active
                    ? 'linear-gradient(180deg,var(--fy-600),var(--fy-950))'
                    : idx % 2 === 0
                    ? 'linear-gradient(180deg,var(--fy-700),var(--fy-800))'
                    : 'var(--fy-600)',
                }}
              />
            </div>
            <div className="text-[12.5px] font-bold tracking-tight text-[var(--foreground)]">{g.code}</div>
          </button>
        );
      })}
    </div>
  );
}

function OccupancyRing({
  percent,
  centerLabel,
  subLabel,
  rows,
}: {
  percent: number;
  centerLabel: string;
  subLabel: string;
  rows: { label: string; value: string; color: string }[];
}) {
  const r = 68;
  const c = 2 * Math.PI * r;
  const clamped = Math.max(0, Math.min(100, percent));
  const arc = (clamped / 100) * c;

  return (
    <div className="flex flex-col items-center justify-between gap-4 pt-1">
      <div className="relative flex h-[168px] w-[168px] items-center justify-center">
        <svg viewBox="0 0 168 168" className="h-full w-full -rotate-90">
          <circle cx="84" cy="84" r={r} fill="none" stroke="var(--muted)" strokeWidth="16" />
          <motion.circle
            cx="84"
            cy="84"
            r={r}
            fill="none"
            stroke="var(--fy-700)"
            strokeWidth="16"
            strokeLinecap="round"
            strokeDasharray={`${c}`}
            initial={{ strokeDashoffset: c }}
            animate={{ strokeDashoffset: c - arc }}
            transition={{ duration: 0.75, ease: E_OUT }}
          />
        </svg>
        <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
          <span className="text-[28px] font-bold leading-none tracking-[-0.03em] tabular-nums">{centerLabel}</span>
          <span className="mt-1 text-[11.5px] font-medium text-[var(--muted-foreground)]">{subLabel}</span>
        </div>
      </div>

      <div className="grid w-full grid-cols-3 gap-2 border-t border-[var(--border)] pt-3">
        {rows.map((item) => (
          <div key={item.label} className="flex flex-col items-center text-center">
            <span className="inline-flex items-center gap-1.5 text-[11px] font-medium text-[var(--muted-foreground)]">
              <i className="h-2 w-2 rounded-full" style={{ background: item.color }} />
              {item.label}
            </span>
            <span className="mt-0.5 text-[13px] font-bold tabular-nums text-[var(--foreground)]">{item.value}</span>
          </div>
        ))}
      </div>
    </div>
  );
}

function Sidebar({
  activeTab,
  isPengelola,
  kosongCount,
  cicilanCount,
  totalKamar,
  sidebarCardTitle,
  sidebarCardText,
  sidebarCardAction,
  onSelectTab,
  onCardAction,
  onSignOut,
}: {
  activeTab: WismaTab;
  isPengelola: boolean;
  kosongCount: number;
  cicilanCount: number;
  totalKamar: number;
  sidebarCardTitle: string;
  sidebarCardText: string;
  sidebarCardAction: string;
  onSelectTab: (tab: WismaTab) => void;
  onCardAction: () => void;
  onSignOut: () => void;
}) {
  const menu: { id: WismaTab; label: string; icon: LucideIcon; badge?: string | number }[] = isPengelola
    ? [
        { id: 'home', label: 'Dashboard', icon: LayoutDashboard },
        { id: 'denah', label: `${totalKamar} Kamar`, icon: Building2, badge: kosongCount },
        { id: 'tagihan', label: 'Pembayaran', icon: Receipt, badge: cicilanCount > 0 ? cicilanCount : undefined },
        { id: 'fasilitas', label: 'Fasilitas', icon: BedDouble },
      ]
    : [{ id: 'home', label: 'Kamar Saya', icon: BedDouble }];

  const general: { id: WismaTab; label: string; icon: LucideIcon }[] = [
    { id: 'akun', label: 'Pengaturan', icon: Settings },
  ];

  const renderLink = (item: { id: WismaTab; label: string; icon: LucideIcon; badge?: string | number }) => {
    const active = activeTab === item.id;
    const Icon = item.icon;
    return (
      <button
        key={item.id}
        type="button"
        onClick={() => onSelectTab(item.id)}
        aria-current={active ? 'page' : undefined}
        className={`fy-focus relative flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 px-3 py-2.5 text-left text-[13.5px] transition-colors ${
          active
            ? 'bg-[var(--card)] font-semibold text-[var(--foreground)] shadow-sm'
            : 'bg-transparent font-medium text-[var(--muted-foreground)] hover:bg-[color-mix(in_srgb,var(--card)_60%,transparent)] hover:text-[var(--foreground)]'
        }`}
      >
        {active ? (
          <motion.span
            layoutId="ws-rail"
            transition={{ type: 'spring', stiffness: 450, damping: 34 }}
            className="absolute left-0 top-2 bottom-2 w-[3.5px] rounded-r-full bg-[var(--fy-700)]"
          />
        ) : null}
        <Icon className={`h-[18px] w-[18px] shrink-0 ${active ? 'text-[var(--fy-700)]' : ''}`} />
        <span className="flex-1 truncate">{item.label}</span>
        {item.badge !== undefined ? (
          <span className="rounded-full bg-[var(--fy-950)] px-2 py-0.5 text-[11px] font-semibold tabular-nums text-[#f1f8f3]">
            {item.badge}
          </span>
        ) : null}
      </button>
    );
  };

  return (
    <aside className="hidden lg:flex lg:w-[228px] lg:shrink-0 lg:flex-col lg:gap-4 lg:rounded-[22px] lg:border lg:border-[var(--border)] lg:bg-[var(--muted)] lg:p-4">
      <div className="px-2.5 pt-0.5">
        <div className="truncate text-[15px] font-bold tracking-tight text-[var(--foreground)]">Wisma Sandika</div>
        <div className="truncate text-[11px] font-medium text-[var(--muted-foreground)]">
          {isPengelola ? 'Admin · Bu Novi' : 'Penghuni Kost'}
        </div>
      </div>

      <div className="flex flex-col gap-1">
        <div className="px-2.5 pb-1 text-[10.5px] font-bold tracking-[0.08em] text-[var(--fy-faint)] uppercase">Menu</div>
        {menu.map(renderLink)}
      </div>

      <div className="flex flex-col gap-1">
        <div className="px-2.5 pb-1 text-[10.5px] font-bold tracking-[0.08em] text-[var(--fy-faint)] uppercase">Lainnya</div>
        {general.map(renderLink)}
        <button
          type="button"
          onClick={onSignOut}
          className="fy-focus flex w-full cursor-pointer items-center gap-3 rounded-xl border-0 bg-transparent px-3 py-2.5 text-left text-[13.5px] font-medium text-[var(--muted-foreground)] transition-colors hover:bg-[var(--fy-rose-bg)] hover:text-[var(--fy-rose)]"
        >
          <LogOut className="h-[18px] w-[18px] shrink-0" />
          <span>Keluar</span>
        </button>
      </div>

      <div className="fy-swirl mt-auto rounded-[18px] p-4">
        <div className="text-[11px] font-semibold uppercase tracking-[0.06em] text-white/75">{sidebarCardTitle}</div>
        <div className="mt-1 text-[15px] font-bold leading-snug text-white">{sidebarCardText}</div>
        <button
          type="button"
          onClick={onCardAction}
          className="fy-focus mt-3.5 inline-flex w-full cursor-pointer items-center justify-center rounded-full border-0 bg-white/15 px-3 py-2 text-[12.5px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25"
        >
          {sidebarCardAction}
        </button>
      </div>
    </aside>
  );
}

function MobileTabBar({
  activeTab,
  isPengelola,
  onSelectTab,
  onSignOut,
}: {
  activeTab: WismaTab;
  isPengelola: boolean;
  onSelectTab: (tab: WismaTab) => void;
  onSignOut: () => void;
}) {
  if (!isPengelola) {
    return (
      <nav
        aria-label="Navigasi Mobile"
        className="fixed inset-x-3 bottom-2.5 z-50 grid grid-cols-3 rounded-[22px] border border-[var(--border)] bg-[var(--card)]/95 p-1.5 shadow-[var(--fy-pop)] backdrop-blur-md lg:hidden"
      >
        <button
          type="button"
          onClick={() => onSelectTab('home')}
          className={`fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors ${
            activeTab !== 'akun' ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]'
          }`}
        >
          <BedDouble className="h-[18px] w-[18px]" />
          <span>Kamar Saya</span>
        </button>
        <button
          type="button"
          onClick={() => onSelectTab('akun')}
          className={`fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors ${
            activeTab === 'akun' ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]'
          }`}
        >
          <Settings className="h-[18px] w-[18px]" />
          <span>Pengaturan</span>
        </button>
        <button
          type="button"
          onClick={onSignOut}
          className="fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 bg-transparent py-1.5 text-[10.5px] font-semibold text-[var(--fy-rose)] transition-colors"
        >
          <LogOut className="h-[18px] w-[18px]" />
          <span>Keluar</span>
        </button>
      </nav>
    );
  }

  const items: { id: WismaTab; label: string; icon: LucideIcon }[] = [
    { id: 'home', label: 'Home', icon: LayoutDashboard },
    { id: 'denah', label: 'Kamar', icon: Building2 },
    { id: 'tagihan', label: 'Bayar', icon: Receipt },
    { id: 'fasilitas', label: 'Fasilitas', icon: BedDouble },
    { id: 'akun', label: 'Atur', icon: Settings },
  ];

  return (
    <nav
      aria-label="Navigasi Mobile"
      className="fixed inset-x-3 bottom-2.5 z-50 grid grid-cols-5 rounded-[22px] border border-[var(--border)] bg-[var(--card)]/95 p-1.5 shadow-[var(--fy-pop)] backdrop-blur-md lg:hidden"
    >
      {items.map((item) => {
        const active = activeTab === item.id;
        const Icon = item.icon;
        return (
          <button
            key={item.id}
            type="button"
            onClick={() => onSelectTab(item.id)}
            className={`fy-focus relative flex cursor-pointer flex-col items-center justify-center gap-0.5 rounded-2xl border-0 py-1.5 text-[10.5px] font-semibold transition-colors ${
              active ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]' : 'bg-transparent text-[var(--muted-foreground)]'
            }`}
          >
            <Icon className="h-[18px] w-[18px]" />
            <span>{item.label}</span>
          </button>
        );
      })}
    </nav>
  );
}

export const WismaSandikaApp: React.FC = () => {
  const {
    state,
    setActiveTab,
    signOut,
    bookingKamar,
    bayarCicilanAtauLunasi,
    toggleLaundryPenghuni,
    updateTeleponPenghuni,
    updateTeleponPengelola,
    pindahAtauTambahKamarBaru,
    setReminderH3Enabled,
    setTheme,
    setAccent,
    dbSource,
    dbSyncing,
    syncFromSupabase,
    resetDemoData,
  } = useApp();

  const [searchQuery, setSearchQuery] = useState('');
  const [billFilter, setBillFilter] = useState<BillFilter>('semua');
  const [customNominalById, setCustomNominalById] = useState<Record<number, string>>({});
  const [dashPanelMode, setDashPanelMode] = useState<'chart' | '3d'>('chart');
  const [selectedGedungChart, setSelectedGedungChart] = useState<number>(1);
  const [previewKamarId, setPreviewKamarId] = useState<number | undefined>(undefined);
  const [settingsSection, setSettingsSection] = useState<SettingsSection>('profil');

  const [notifOpen, setNotifOpen] = useState(false);
  const [addKamarOpen, setAddKamarOpen] = useState(false);
  const [selectedRoomModal, setSelectedRoomModal] = useState<KamarItem | null>(null);
  const [newGedungId, setNewGedungId] = useState<number>(2);
  const [newNomorKamar, setNewNomorKamar] = useState('');
  const [newLantai, setNewLantai] = useState<number>(1);
  const [newFasilId, setNewFasilId] = useState<number>(1);

  const [obStep, setObStep] = useState<'gedung' | 'kamar' | 'bayar'>('gedung');
  const [obGedungId, setObGedungId] = useState<number | null>(null);
  const [obKamarId, setObKamarId] = useState<number | null>(null);
  const [obDurasi, setObDurasi] = useState<PenyewaanItem['waktuSewa']>('6 Bulan');
  const [obJenisBayar, setObJenisBayar] = useState<'Lunas' | 'Cicilan'>('Cicilan');
  const [obLaundry, setObLaundry] = useState(false);
  const [obMetode, setObMetode] = useState<'transfer' | 'qris' | 'tunai'>('transfer');

  const searchRef = useRef<HTMLInputElement | null>(null);

  const isPengelola = state.session?.kind === 'pengelola';
  const activePengelola = state.pengelola[0];

  const activePenghuni = useMemo(() => {
    const sess = state.session;
    if (!sess || sess.kind !== 'penghuni') return null;
    return state.penghuni.find((p) => p.penghuniId === sess.penghuniId) ?? null;
  }, [state.session, state.penghuni]);

  const mySewa = useMemo(() => {
    if (isPengelola || !activePenghuni) return null;
    return state.penyewaan.find((s) => s.penghuniId === activePenghuni.penghuniId) ?? null;
  }, [isPengelola, activePenghuni, state.penyewaan]);

  const myKamar = useMemo(() => {
    if (!mySewa) return null;
    return state.kamar.find((k) => k.kamarId === mySewa.kamarId) ?? null;
  }, [mySewa, state.kamar]);

  useEffect(() => {
    setDashPanelMode(isPengelola ? 'chart' : '3d');
  }, [isPengelola]);

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        searchRef.current?.focus();
      }
      if (e.key === 'Escape') {
        setNotifOpen(false);
        setAddKamarOpen(false);
        setSelectedRoomModal(null);
      }
    };
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, []);

  const [draftTelp, setDraftTelp] = useState('');
  const [draftOrtu, setDraftOrtu] = useState('');
  const [draftAdminTelp, setDraftAdminTelp] = useState('');

  useEffect(() => {
    setDraftTelp(activePenghuni?.noTelfon ?? '');
    setDraftOrtu(activePenghuni?.noTelfonOrangTua ?? '');
  }, [activePenghuni]);

  useEffect(() => {
    setDraftAdminTelp(activePengelola?.noTelfon ?? '');
  }, [activePengelola]);

  const fasilById = useMemo(
    () => new Map(state.fasilitasKamar.map((f) => [f.fasilKamarId, f])),
    [state.fasilitasKamar]
  );
  const sewaByKamarId = useMemo(
    () => new Map(state.penyewaan.map((s) => [s.kamarId, s])),
    [state.penyewaan]
  );
  const penghuniById = useMemo(
    () => new Map(state.penghuni.map((p) => [p.penghuniId, p])),
    [state.penghuni]
  );

  const totalKamar = state.kamar.length;
  const terisiCount = state.penyewaan.length;
  const kosongCount = totalKamar - terisiCount;

  const myFasil = myKamar ? fasilById.get(myKamar.fasilKamarId) ?? state.fasilitasKamar[0] : null;
  const myGedung = myKamar ? state.bangunan.find((b) => b.bangunanId === myKamar.bangunanId) ?? null : null;
  const myFasilBersama = myKamar
    ? state.fasilitasBersama.find((fb) => fb.bangunanId === myKamar.bangunanId) ?? null
    : null;
  const mySisaHari = mySewa ? hitungSisaHari(mySewa.tanggalBerakhir) : 0;

  const gedungBars: GedungBarData[] = useMemo(() => {
    return state.bangunan.map((b) => {
      const roomsInGedung = state.kamar.filter((k) => k.bangunanId === b.bangunanId);
      const terisi = roomsInGedung.filter((k) => sewaByKamarId.has(k.kamarId)).length;
      return {
        bangunanId: b.bangunanId,
        code: b.namaBangunan.replace(' Belakang', ' Blkg').replace(' Depan', ' Dpn'),
        label: b.namaBangunan,
        terisi,
        total: roomsInGedung.length,
      };
    });
  }, [state.bangunan, state.kamar, sewaByKamarId]);

  const totalPemasukan = useMemo(
    () =>
      state.pembayaran.reduce(
        (sum, pm) => sum + (pm.jenis === 'Lunas' ? pm.besarBiaya : pm.besarAngsuran ?? Math.round(pm.besarBiaya / 2)),
        0
      ),
    [state.pembayaran]
  );

  const cicilanBills = useMemo(
    () => state.pembayaran.filter((pm) => pm.jenis === 'Cicilan'),
    [state.pembayaran]
  );
  const lunasBills = useMemo(
    () => state.pembayaran.filter((pm) => pm.jenis === 'Lunas'),
    [state.pembayaran]
  );

  const acRoomCount = useMemo(
    () => state.kamar.filter((k) => fasilById.get(k.fasilKamarId)?.jenisKamar === 'AC').length,
    [state.kamar, fasilById]
  );

  const laundryCount = useMemo(
    () => state.penghuni.filter((p) => p.laundry === 'Laundry').length,
    [state.penghuni]
  );

  const visibleBills = useMemo(() => {
    const base = isPengelola
      ? state.pembayaran
      : mySewa
      ? state.pembayaran.filter((pm) => pm.penyewaanId === mySewa.penyewaanId)
      : [];
    return base.filter((pm) => (billFilter === 'semua' ? true : pm.jenis === billFilter));
  }, [isPengelola, state.pembayaran, mySewa, billFilter]);

  const searchResults = useMemo(() => {
    const q = searchQuery.trim().toLowerCase();
    if (!q) return [];
    return state.kamar
      .filter((k) => {
        const sewa = sewaByKamarId.get(k.kamarId);
        const pen = sewa ? penghuniById.get(sewa.penghuniId) : null;
        const fasil = fasilById.get(k.fasilKamarId);
        return (
          k.namaKamar.toLowerCase().includes(q) ||
          (fasil?.jenisKamar.toLowerCase().includes(q) ?? false) ||
          (pen?.nama.toLowerCase().includes(q) ?? false)
        );
      })
      .slice(0, 6);
  }, [searchQuery, state.kamar, sewaByKamarId, penghuniById, fasilById]);

  const featuredRoom: KamarItem = useMemo(() => {
    if (previewKamarId) {
      const found = state.kamar.find((k) => k.kamarId === previewKamarId);
      if (found) return found;
    }
    if (!isPengelola && myKamar) return myKamar;
    return state.kamar.find((k) => !sewaByKamarId.has(k.kamarId)) ?? state.kamar[0];
  }, [previewKamarId, isPengelola, myKamar, state.kamar, sewaByKamarId]);

  const featuredFasil = fasilById.get(featuredRoom.fasilKamarId) ?? state.fasilitasKamar[0];
  const featuredSewa = sewaByKamarId.get(featuredRoom.kamarId);
  const featuredOccName = featuredSewa ? penghuniById.get(featuredSewa.penghuniId)?.nama : null;

  const residentRows = useMemo(() => {
    return state.penyewaan.map((sewa) => {
      const penghuni = penghuniById.get(sewa.penghuniId);
      const kamar = state.kamar.find((k) => k.kamarId === sewa.kamarId);
      const bill = state.pembayaran.find((pm) => pm.penyewaanId === sewa.penyewaanId);
      return { sewa, penghuni, kamar, bill };
    });
  }, [state.penyewaan, penghuniById, state.kamar, state.pembayaran]);

  const notifications = useMemo(() => {
    const items: { id: string; title: string; sub: string; tab: WismaTab; warn?: boolean }[] = [];
    if (!isPengelola && state.reminderH3Enabled && mySewa) {
      const daysLeft = hitungSisaHari(mySewa.tanggalBerakhir);
      if (daysLeft >= 0 && daysLeft <= 3) {
        items.push({
          id: `lease-${mySewa.penyewaanId}`,
          title: 'Masa sewa segera berakhir',
          sub: daysLeft === 0
            ? `Berakhir hari ini · ${formatTanggalIndo(mySewa.tanggalBerakhir)}`
            : `Berakhir dalam ${daysLeft} hari · ${formatTanggalIndo(mySewa.tanggalBerakhir)}`,
          tab: 'home',
          warn: true,
        });
      }
      return items;
    }
    if (isPengelola && state.reminderH3Enabled) {
      cicilanBills.slice(0, 3).forEach((pm) => {
        const sewa = state.penyewaan.find((s) => s.penyewaanId === pm.penyewaanId);
        const p = sewa ? penghuniById.get(sewa.penghuniId) : null;
        items.push({
          id: `c-${pm.pembayaranId}`,
          title: `${p?.nama ?? 'Penghuni'} · Cicilan`,
          sub: `Tenggat ${formatTanggalIndo(pm.tenggatPembayaran)}`,
          tab: 'tagihan',
          warn: true,
        });
      });
    }
    if (isPengelola && items.length === 0) {
      items.push({
        id: 'empty-info',
        title: `${kosongCount} kamar tersedia`,
        sub: 'Kamar siap huni',
        tab: 'denah',
      });
    }
    return items;
  }, [state.reminderH3Enabled, isPengelola, mySewa, cicilanBills, state.penyewaan, penghuniById, kosongCount]);

  useEffect(() => {
    if (!isPengelola && settingsSection === 'notifikasi') {
      setSettingsSection('profil');
    }
  }, [isPengelola, settingsSection]);

  const activeUserName = isPengelola
    ? activePengelola?.nama ?? 'Bu Novi'
    : activePenghuni?.nama ?? 'Penghuni';

  const openRoomIn80Kamar = (kamarId: number) => {
    setPreviewKamarId(kamarId);
    setActiveTab('denah');
  };

  const handleAddKamarSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!newNomorKamar.trim()) return;
    pindahAtauTambahKamarBaru(newGedungId, newNomorKamar, newLantai, newFasilId);
    setNewNomorKamar('');
    setAddKamarOpen(false);
  };

  const currentView: WismaTab = isPengelola
    ? state.activeTab
    : state.activeTab === 'akun'
    ? 'akun'
    : 'home';

  const pageMeta: Record<WismaTab, { title: string; sub: string }> = {
    home: isPengelola
      ? {
          title: 'Dashboard',
          sub: `Ringkasan ${totalKamar} kamar, penghuni & pembayaran`,
        }
      : {
          title: 'Kamar Saya',
          sub: myKamar
            ? `${myKamar.namaKamar} · ${myFasil?.jenisKamar ?? ''}`
            : 'Informasi kamar pribadi',
        },
    denah: {
      title: `${totalKamar} Kamar`,
      sub: 'Pilih kamar per gedung',
    },
    tagihan: {
      title: 'Pembayaran',
      sub: 'Pembayaran sewa · Rekening Bu Novi',
    },
    fasilitas: {
      title: 'Fasilitas',
      sub: 'Tipe kamar, gedung & layanan laundry',
    },
    akun: {
      title: 'Pengaturan',
      sub: isPengelola ? 'Profil, pengingat, tema tampilan' : 'Profil pribadi & tema tampilan',
    },
  };

  return (
    <MotionConfig reducedMotion="user">
      <div
        className={`fy-root min-h-screen w-full overflow-x-clip ${state.theme === 'dark' ? 'fy-dark' : ''}`}
        style={{ '--fy-a': state.accent } as CSSProperties}
      >
        <div className="flex min-h-screen w-full gap-4 p-3 pb-24 sm:p-4 sm:pb-24 lg:p-5 lg:pb-5">
          <Sidebar
            activeTab={currentView}
            isPengelola={isPengelola}
            kosongCount={kosongCount}
            cicilanCount={cicilanBills.length}
            totalKamar={totalKamar}
            sidebarCardTitle={isPengelola ? 'Okupansi' : 'Kamar Saya'}
            sidebarCardText={
              isPengelola
                ? `${terisiCount} / ${totalKamar} terisi`
                : myKamar
                ? `${myKamar.namaKamar} · ${myFasil?.jenisKamar ?? ''}`
                : 'Belum Ada Kamar'
            }
            sidebarCardAction={isPengelola ? '+ Tambah Kamar' : 'Pengaturan'}
            onSelectTab={setActiveTab}
            onCardAction={() => (isPengelola ? setAddKamarOpen(true) : setActiveTab('akun'))}
            onSignOut={signOut}
          />

          <div className="flex min-w-0 flex-1 flex-col gap-4">
            <header className="relative z-30 flex items-center justify-between gap-2.5 rounded-[20px] border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5 sm:px-[18px]">
              {isPengelola ? (
                <div className="relative flex flex-1 max-w-[440px] items-center">
                  <Search className="pointer-events-none absolute left-3.5 h-4 w-4 text-[var(--muted-foreground)]" />
                  <input
                    ref={searchRef}
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Cari kamar, gedung, penghuni..."
                    className="fy-focus w-full rounded-full border border-[var(--border)] bg-[var(--card)] py-2 pr-14 pl-10 text-[13px] font-medium text-[var(--foreground)] placeholder:text-[var(--muted-foreground)]"
                  />
                  {searchQuery ? (
                    <button
                      type="button"
                      aria-label="Hapus pencarian"
                      onClick={() => setSearchQuery('')}
                      className="absolute right-3 cursor-pointer rounded-full border-0 bg-transparent p-1 text-[var(--muted-foreground)] hover:text-[var(--foreground)]"
                    >
                      <X className="h-3.5 w-3.5" />
                    </button>
                  ) : (
                    <kbd className="pointer-events-none absolute right-3 hidden rounded-md border border-[var(--border)] bg-[var(--muted)] px-1.5 py-0.5 text-[10.5px] font-semibold text-[var(--muted-foreground)] sm:inline-block">
                      ⌘K
                    </kbd>
                  )}

                  <AnimatePresence>
                    {searchResults.length > 0 ? (
                      <motion.div
                        initial={{ opacity: 0, y: 6 }}
                        animate={{ opacity: 1, y: 0 }}
                        exit={{ opacity: 0, y: 4 }}
                        transition={{ duration: 0.16, ease: E_OUT }}
                        className="absolute left-0 right-0 top-[calc(100%+8px)] z-50 overflow-hidden rounded-[18px] border border-[var(--border)] bg-[var(--card)] p-1.5 shadow-[var(--fy-pop)]"
                      >
                        {searchResults.map((k) => {
                          const sewa = sewaByKamarId.get(k.kamarId);
                          const occ = sewa ? penghuniById.get(sewa.penghuniId) : null;
                          const fasil = fasilById.get(k.fasilKamarId);
                          return (
                            <button
                              key={k.kamarId}
                              type="button"
                              onClick={() => {
                                setSearchQuery('');
                                openRoomIn80Kamar(k.kamarId);
                              }}
                              className="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl border-0 bg-transparent px-3 py-2 text-left transition-colors hover:bg-[var(--muted)]"
                            >
                              <div className="min-w-0">
                                <div className="truncate text-[13px] font-semibold text-[var(--foreground)]">{k.namaKamar}</div>
                                <div className="truncate text-[11.5px] text-[var(--muted-foreground)]">
                                  {fasil?.jenisKamar} · {occ ? occ.nama : 'Kosong'}
                                </div>
                              </div>
                              <StatusPill tone={occ ? 'muted' : 'ok'}>{occ ? 'Terisi' : 'Kosong'}</StatusPill>
                            </button>
                          );
                        })}
                      </motion.div>
                    ) : null}
                  </AnimatePresence>
                </div>
              ) : (
                <div className="flex items-center gap-2 min-w-0">
                  <span className="hidden h-8 w-8 shrink-0 place-items-center rounded-xl bg-[var(--fy-soft)] text-[var(--fy-text)] lg:hidden">
                    <BedDouble className="h-4 w-4" />
                  </span>
                  <div className="min-w-0">
                    <div className="truncate text-[13px] font-bold text-[var(--foreground)]">
                      {myKamar ? myKamar.namaKamar : 'Wisma Sandika'}
                    </div>
                    <div className="truncate text-[11px] text-[var(--muted-foreground)]">
                      Akses Penghuni · Kamar Pribadi
                    </div>
                  </div>
                </div>
              )}

              <div className="flex items-center gap-2">
                <button
                  type="button"
                  aria-label="Ganti Tema"
                  onClick={() => setTheme(state.theme === 'dark' ? 'light' : 'dark')}
                  className="fy-focus grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]"
                >
                  {state.theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
                </button>

                {(
                  <div className="relative">
                    <button
                      type="button"
                      aria-label="Notifikasi"
                      onClick={() => setNotifOpen((o) => !o)}
                      className="fy-focus relative grid h-9 w-9 cursor-pointer place-items-center rounded-full border border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]"
                    >
                      <Bell className="h-4 w-4" />
                      {notifications.some((n) => n.warn) ? (
                        <span className="absolute right-2 top-2 h-2 w-2 rounded-full bg-[var(--fy-amber)] ring-2 ring-[var(--card)]" />
                      ) : null}
                    </button>

                    <AnimatePresence>
                      {notifOpen ? (
                        <motion.div
                          initial={{ opacity: 0, y: 8, scale: 0.98 }}
                          animate={{ opacity: 1, y: 0, scale: 1 }}
                          exit={{ opacity: 0, y: 4, scale: 0.98 }}
                          transition={{ duration: 0.16, ease: E_OUT }}
                          className="absolute right-0 top-[calc(100%+8px)] z-50 w-[280px] rounded-[20px] border border-[var(--border)] bg-[var(--card)] p-3 shadow-[var(--fy-pop)]"
                        >
                          <div className="mb-2 flex items-center justify-between px-1">
                            <span className="text-[13px] font-bold">Notifikasi</span>
                            <button
                              type="button"
                              onClick={() => setNotifOpen(false)}
                              className="cursor-pointer border-0 bg-transparent p-1 text-[var(--muted-foreground)]"
                            >
                              <X className="h-3.5 w-3.5" />
                            </button>
                          </div>
                          <div className="flex flex-col gap-1.5">
                            {notifications.map((n) => (
                              <button
                                key={n.id}
                                type="button"
                                onClick={() => {
                                  setNotifOpen(false);
                                  setActiveTab(n.tab);
                                }}
                                className="flex w-full cursor-pointer items-center justify-between gap-2 rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-left transition-colors hover:bg-[var(--fy-soft)]"
                              >
                                <div className="min-w-0">
                                  <div className="truncate text-[12.5px] font-semibold text-[var(--foreground)]">{n.title}</div>
                                  <div className="truncate text-[11px] text-[var(--muted-foreground)]">{n.sub}</div>
                                </div>
                                <ChevronRight className="h-3.5 w-3.5 shrink-0 text-[var(--muted-foreground)]" />
                              </button>
                            ))}
                          </div>
                        </motion.div>
                      ) : null}
                    </AnimatePresence>
                  </div>
                )}

                <button
                  type="button"
                  onClick={() => setActiveTab('akun')}
                  className="fy-focus flex cursor-pointer items-center gap-2.5 rounded-full border border-[var(--border)] bg-[var(--card)] py-1 pr-3 pl-1 transition-colors hover:bg-[var(--fy-soft)]"
                >
                  <span className="grid h-7 w-7 place-items-center rounded-full bg-[var(--fy-700)] text-[11px] font-bold text-white">
                    {initials(activeUserName)}
                  </span>
                  <div className="hidden text-left sm:block">
                    <div className="text-[12.5px] font-semibold leading-tight text-[var(--foreground)]">{activeUserName}</div>
                    <div className="text-[10.5px] font-medium leading-tight text-[var(--muted-foreground)]">
                      {isPengelola ? 'Admin Kost' : myKamar?.namaKamar ?? 'Penghuni'}
                    </div>
                  </div>
                </button>
              </div>
            </header>

            <main className="flex flex-1 flex-col gap-4 rounded-[22px] border border-[var(--border)] bg-[var(--muted)] p-4 sm:p-5">
              <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h1 className="m-0 text-[22px] font-bold leading-tight tracking-[-0.025em] text-[var(--foreground)] sm:text-[26px]">
                    {pageMeta[currentView].title}
                  </h1>
                  <p className="mt-0.5 text-[13px] font-medium text-[var(--muted-foreground)]">
                    {pageMeta[currentView].sub}
                  </p>
                </div>

                {isPengelola ? (
                  <div className="flex flex-wrap items-center gap-2">
                    {currentView !== 'denah' ? (
                      <button
                        type="button"
                        onClick={() => setActiveTab('denah')}
                        className="fy-focus fy-ghost cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold transition-colors"
                      >
                        {totalKamar} Kamar
                      </button>
                    ) : null}
                    <button
                      type="button"
                      onClick={() => setAddKamarOpen(true)}
                      className="fy-focus fy-primary inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold"
                    >
                      <Plus className="h-4 w-4" />
                      Tambah Kamar
                    </button>
                  </div>
                ) : null}
              </div>

              <AnimatePresence mode="wait">
                <motion.div
                  key={currentView}
                  initial={{ opacity: 0, y: 6 }}
                  animate={{ opacity: 1, y: 0 }}
                  exit={{ opacity: 0 }}
                  transition={{ duration: 0.2, ease: E_OUT }}
                  className="flex flex-1 flex-col gap-4"
                >
                  {currentView === 'home' ? (
                    isPengelola ? (
                    <div className="fy-grid">
                      <StatCard
                        area="s1"
                        hero
                        title="Okupansi"
                        value={<Num value={terisiCount} suffix={`/${totalKamar}`} />}
                        sub={`${kosongCount} kamar kosong`}
                        onClick={() => setActiveTab('denah')}
                      />
                      <StatCard
                        area="s2"
                        title="Terkumpul"
                        value={formatShortJt(totalPemasukan)}
                        sub={`${lunasBills.length} lunas · ${cicilanBills.length} cicilan`}
                        onClick={() => setActiveTab('tagihan')}
                      />
                      <StatCard
                        area="s3"
                        title="Cicilan Aktif"
                        value={<Num value={cicilanBills.length} />}
                        sub="Menunggu pelunasan"
                        onClick={() => setActiveTab('tagihan')}
                      />
                      <StatCard
                        area="s4"
                        title="Penghuni"
                        value={<Num value={terisiCount} />}
                        sub={`${laundryCount} paket laundry`}
                        onClick={() => setActiveTab('fasilitas')}
                      />

                      <Card area="an" className="flex flex-col justify-between">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <div>
                            <h2 className="m-0 text-[15px] font-bold tracking-tight">
                              {dashPanelMode === 'chart' ? 'Okupansi Gedung' : `Denah 3D · ${featuredRoom.namaKamar}`}
                            </h2>
                            <p className="mt-0.5 text-[12px] text-[var(--muted-foreground)]">
                              {dashPanelMode === 'chart'
                                ? `${terisiCount} terisi · ${kosongCount} kosong`
                                : `${featuredFasil.jenisKamar} · ${formatRupiah(featuredFasil.tarifBulanan)}/bln`}
                            </p>
                          </div>

                          <div className="flex items-center gap-1 rounded-full border border-[var(--border)] bg-[var(--muted)] p-1">
                            <button
                              type="button"
                              onClick={() => setDashPanelMode('chart')}
                              className={`cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors ${
                                dashPanelMode === 'chart'
                                  ? 'bg-[var(--card)] text-[var(--foreground)] shadow-sm'
                                  : 'bg-transparent text-[var(--muted-foreground)]'
                              }`}
                            >
                              Semua Gedung
                            </button>
                            <button
                              type="button"
                              onClick={() => setDashPanelMode('3d')}
                              className={`cursor-pointer rounded-full border-0 px-3 py-1 text-[11.5px] font-semibold transition-colors ${
                                dashPanelMode === '3d'
                                  ? 'bg-[var(--card)] text-[var(--foreground)] shadow-sm'
                                  : 'bg-transparent text-[var(--muted-foreground)]'
                              }`}
                            >
                              3D Kamar
                            </button>
                          </div>
                        </div>

                        {dashPanelMode === 'chart' ? (
                          <BuildingChart
                            data={gedungBars}
                            selectedGedungId={selectedGedungChart}
                            onSelectGedung={(id) => {
                              setSelectedGedungChart(id);
                            }}
                          />
                        ) : (
                          <div className="mt-3 overflow-hidden rounded-[16px]">
                            <DenahKamar3D
                              roomName={featuredRoom.namaKamar}
                              jenisKamar={featuredFasil.jenisKamar}
                              tarifLabel={`${formatRupiah(featuredFasil.tarifBulanan)}/bln`}
                              statusLabel={featuredOccName ? `${featuredOccName}` : 'Kosong'}
                              height={250}
                            />
                          </div>
                        )}
                      </Card>

                      <Card area="re" className="flex flex-col justify-between gap-3">
                        <div className="flex items-center justify-between gap-2">
                          <h2 className="m-0 text-[15px] font-bold tracking-tight">Tenggat Cicilan</h2>
                          <button
                            type="button"
                            onClick={() => setActiveTab('tagihan')}
                            className="cursor-pointer border-0 bg-transparent text-[12px] font-semibold text-[var(--fy-text)]"
                          >
                            Semua
                          </button>
                        </div>

                        <div className="flex flex-col gap-2">
                          {cicilanBills.slice(0, 3).map((pm) => {
                            const sewa = state.penyewaan.find((s) => s.penyewaanId === pm.penyewaanId);
                            const pen = sewa ? penghuniById.get(sewa.penghuniId) : null;
                            const km = sewa ? state.kamar.find((k) => k.kamarId === sewa.kamarId) : null;
                            return (
                              <div
                                key={pm.pembayaranId}
                                className="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5"
                              >
                                <div className="min-w-0">
                                  <div className="truncate text-[13px] font-semibold">{pen?.nama ?? 'Penghuni'}</div>
                                  <div className="truncate text-[11px] text-[var(--muted-foreground)]">
                                    {km?.namaKamar} · {formatTanggalIndo(pm.tenggatPembayaran)}
                                  </div>
                                </div>
                                <button
                                  type="button"
                                  onClick={() => bayarCicilanAtauLunasi(pm.pembayaranId, 'lunasi')}
                                  className="fy-focus cursor-pointer rounded-full border-0 bg-[var(--fy-mark-bg)] px-2.5 py-1 text-[11px] font-semibold text-[var(--fy-strong)]"
                                >
                                  Lunasi
                                </button>
                              </div>
                            );
                          })}
                          {cicilanBills.length === 0 ? (
                            <div className="rounded-2xl bg-[var(--muted)] p-4 text-center text-[12.5px] text-[var(--muted-foreground)]">
                              Semua tagihan lunas
                            </div>
                          ) : null}
                        </div>
                      </Card>

                      <Card area="tm" className="flex flex-col justify-between gap-3">
                        <div className="flex items-center justify-between gap-2">
                          <h2 className="m-0 text-[15px] font-bold tracking-tight">Penghuni ({residentRows.length})</h2>
                          <button
                            type="button"
                            onClick={() => setActiveTab('denah')}
                            className="cursor-pointer border-0 bg-transparent text-[12px] font-semibold text-[var(--fy-text)]"
                          >
                            Denah {totalKamar}
                          </button>
                        </div>

                        <div className="flex flex-col gap-2">
                          {residentRows.slice(0, 5).map(({ sewa, penghuni, kamar, bill }) => (
                            <div
                              key={sewa.penyewaanId}
                              className="flex items-center justify-between gap-2.5 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2"
                            >
                              <div className="flex min-w-0 items-center gap-2.5">
                                <span className="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[11px] font-bold text-[var(--fy-text)]">
                                  {initials(penghuni?.nama ?? 'P')}
                                </span>
                                <div className="min-w-0">
                                  <div className="truncate text-[13px] font-semibold">{penghuni?.nama}</div>
                                  <div className="truncate text-[11px] text-[var(--muted-foreground)]">
                                    {kamar?.namaKamar} · {sewa.waktuSewa}
                                  </div>
                                </div>
                              </div>
                              <StatusPill tone={bill?.jenis === 'Cicilan' ? 'warn' : 'ok'}>
                                {bill?.jenis ?? 'Aktif'}
                              </StatusPill>
                            </div>
                          ))}
                        </div>
                      </Card>

                      <Card area="pg" className="flex flex-col justify-between gap-2">
                        <div className="flex items-center justify-between">
                          <h2 className="m-0 text-[15px] font-bold tracking-tight">Rasio Hunian</h2>
                          <span className="text-[12px] font-semibold text-[var(--muted-foreground)]">{totalKamar} Kamar</span>
                        </div>

                        <OccupancyRing
                          percent={Math.round((terisiCount / Math.max(totalKamar, 1)) * 100)}
                          centerLabel={`${terisiCount}/${totalKamar}`}
                          subLabel="Kamar terisi"
                          rows={[
                            { label: 'Kosong', value: `${kosongCount}`, color: 'var(--fy-hatch)' },
                            { label: 'AC', value: `${acRoomCount}`, color: 'var(--fy-700)' },
                            { label: 'Lunas', value: `${lunasBills.length}`, color: 'var(--fy-600)' },
                          ]}
                        />
                      </Card>

                      <div className="fy-side">
                        <Card className="flex flex-col gap-2.5">
                          <div className="flex items-center justify-between">
                            <h2 className="m-0 text-[15px] font-bold tracking-tight">Akses Cepat</h2>
                            <Sparkles className="h-4 w-4 text-[var(--fy-700)]" />
                          </div>
                          <div className="flex flex-col gap-2">
                            <button
                              type="button"
                              onClick={() => setActiveTab('denah')}
                              className="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]"
                            >
                              <span>Kursi {totalKamar} Kamar</span>
                              <ChevronRight className="h-4 w-4 text-[var(--muted-foreground)]" />
                            </button>
                            <button
                              type="button"
                              onClick={() => setDashPanelMode('3d')}
                              className="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]"
                            >
                              <span>Preview 3D AC/Non-AC</span>
                              <ChevronRight className="h-4 w-4 text-[var(--muted-foreground)]" />
                            </button>
                            <button
                              type="button"
                              onClick={() => setActiveTab('fasilitas')}
                              className="fy-focus flex w-full cursor-pointer items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2.5 text-left text-[12.5px] font-semibold transition-colors hover:bg-[var(--fy-soft)]"
                            >
                              <span>Fasilitas Semua Gedung</span>
                              <ChevronRight className="h-4 w-4 text-[var(--muted-foreground)]" />
                            </button>
                          </div>
                        </Card>

                        <section className="fy-swirl fy-grow flex flex-col justify-between rounded-[20px] p-[18px]">
                          <div>
                            <div className="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">
                              Rekening Tujuan
                            </div>
                            <div className="mt-1.5 text-[20px] font-bold leading-tight tracking-tight text-white">
                              Bu Novi
                            </div>
                            <div className="mt-1 text-[12px] text-white/80">
                              {activePengelola?.noTelfon ?? ''}
                            </div>
                          </div>

                          <div className="mt-4 flex items-center gap-2">
                            <button
                              type="button"
                              onClick={() => setActiveTab('tagihan')}
                              className="fy-focus cursor-pointer rounded-full border-0 bg-white px-4 py-2 text-[12px] font-bold text-[#0f291c] transition-opacity hover:opacity-90"
                            >
                              Cek Pembayaran
                            </button>
                          </div>
                        </section>
                      </div>
                    </div>
                    ) : myKamar && mySewa && myFasil && activePenghuni ? (
                    <div className="flex flex-col gap-4">
                      <div className="grid gap-3 md:grid-cols-3">
                        <StatCard
                          area="auto"
                          hero
                          title="Kamar Saya"
                          value={myKamar.namaKamar}
                          sub={`${myFasil.jenisKamar} · Lantai ${myKamar.lantaiKamar}`}
                        />
                        <StatCard
                          area="auto"
                          title="Sisa Masa Sewa"
                          value={<Num value={mySisaHari} suffix=" hr" />}
                          sub={`s/d ${formatTanggalIndo(mySewa.tanggalBerakhir)}`}
                        />
                        <StatCard
                          area="auto"
                          title="Periode Sewa"
                          value={mySewa.waktuSewa}
                          sub={`Mulai ${formatTanggalIndo(mySewa.tanggalMulai)}`}
                        />
                      </div>

                      <div className="grid gap-4 xl:grid-cols-12">
                        <Card className="xl:col-span-8 flex flex-col gap-3">
                          <div className="flex items-center justify-between gap-2">
                            <div>
                              <h2 className="m-0 text-[15px] font-bold tracking-tight">
                                Denah 3D · {myKamar.namaKamar}
                              </h2>
                              <p className="mt-0.5 text-[12px] text-[var(--muted-foreground)]">
                                {myFasil.jenisKamar} · {myFasil.furnitur}
                              </p>
                            </div>
                            <StatusPill tone="ok">Kamar Pribadi</StatusPill>
                          </div>
                          <DenahKamar3D
                            roomName={myKamar.namaKamar}
                            jenisKamar={myFasil.jenisKamar}
                            tarifLabel="Kamar Pribadi"
                            statusLabel={activePenghuni.nama}
                            height={320}
                          />
                        </Card>

                        <div className="xl:col-span-4 flex flex-col gap-4">
                          <Card className="flex flex-col gap-2.5 text-[12.5px]">
                            <h2 className="m-0 mb-1 text-[15px] font-bold tracking-tight">Informasi Kamar</h2>
                            <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                              <span className="text-[var(--muted-foreground)]">Gedung</span>
                              <span className="font-semibold">Gedung {myGedung?.kelompokBangunan ?? '-'}</span>
                            </div>
                            <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                              <span className="text-[var(--muted-foreground)]">Tipe Kamar</span>
                              <span className="font-semibold">{myFasil.jenisKamar}</span>
                            </div>
                            <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                              <span className="text-[var(--muted-foreground)]">Kamar Mandi</span>
                              <span className="font-semibold">{myFasil.kamarMandi}</span>
                            </div>
                            <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                              <span className="text-[var(--muted-foreground)]">Layanan Laundry</span>
                              <StatusPill tone={activePenghuni.laundry === 'Laundry' ? 'ok' : 'muted'}>
                                {activePenghuni.laundry === 'Laundry' ? 'Aktif' : 'Nonaktif'}
                              </StatusPill>
                            </div>
                            {myFasilBersama ? (
                              <div className="rounded-xl bg-[var(--muted)] px-3 py-2.5 text-[12px] text-[var(--muted-foreground)]">
                                <div className="font-semibold text-[var(--foreground)]">Fasilitas Bersama</div>
                                <div className="mt-0.5">
                                  {myFasilBersama.wifi}, {myFasilBersama.dapur}, {myFasilBersama.air}
                                </div>
                              </div>
                            ) : null}
                          </Card>

                          <section className="fy-swirl flex flex-1 flex-col justify-between rounded-[20px] p-[18px]">
                            <div>
                              <div className="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">
                                Admin Kost
                              </div>
                              <div className="mt-1.5 text-[20px] font-bold leading-tight text-white">
                                {activePengelola?.nama ?? 'Bu Novi'}
                              </div>
                              <div className="mt-1 text-[12px] text-white/80">
                                {activePengelola?.noTelfon ?? ''}
                              </div>
                            </div>
                            <button
                              type="button"
                              onClick={() => setActiveTab('akun')}
                              className="fy-focus mt-4 w-fit cursor-pointer rounded-full border-0 bg-white px-4 py-2 text-[12px] font-bold text-[#0f291c] transition-opacity hover:opacity-90"
                            >
                              Pengaturan Profil
                            </button>
                          </section>
                        </div>
                      </div>
                    </div>
                    ) : activePenghuni ? (() => {
                      const obRoomsInGedung = obGedungId
                        ? state.kamar
                            .filter((k) => k.bangunanId === obGedungId)
                            .filter((k) => !sewaByKamarId.has(k.kamarId))
                        : [];
                      const obSelectedRoom = obKamarId
                        ? state.kamar.find((k) => k.kamarId === obKamarId) ?? null
                        : null;
                      const obSelectedFasil = obSelectedRoom
                        ? fasilById.get(obSelectedRoom.fasilKamarId) ?? state.fasilitasKamar[0]
                        : null;

                      return (
                    <div className="flex flex-col gap-4">
                      <Card className="flex flex-col gap-1 p-5">
                        <div className="mb-2">
                          <div>
                            <h2 className="m-0 text-[17px] font-bold">Pilih Kamar Anda</h2>
                            <p className="m-0 text-[12.5px] text-[var(--muted-foreground)]">
                              Pilih gedung, kamar kosong, lalu atur pembayaran
                            </p>
                          </div>
                        </div>

                        <div className="flex items-center gap-2 mt-2 mb-4">
                          {(['gedung', 'kamar', 'bayar'] as const).map((s, i) => (
                            <React.Fragment key={s}>
                              {i > 0 ? (
                                <div className={`h-[2px] flex-1 rounded-full ${
                                  (['gedung', 'kamar', 'bayar'].indexOf(obStep) >= i)
                                    ? 'bg-[var(--fy-700)]'
                                    : 'bg-[var(--border)]'
                                }`} />
                              ) : null}
                              <button
                                type="button"
                                onClick={() => {
                                  if (s === 'gedung') setObStep('gedung');
                                  if (s === 'kamar' && obGedungId) setObStep('kamar');
                                  if (s === 'bayar' && obKamarId) setObStep('bayar');
                                }}
                                className={`grid h-8 w-8 shrink-0 cursor-pointer place-items-center rounded-full border-0 text-[12px] font-bold transition-colors ${
                                  obStep === s
                                    ? 'bg-[var(--fy-700)] text-white'
                                    : (['gedung', 'kamar', 'bayar'].indexOf(obStep) > i)
                                      ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]'
                                      : 'bg-[var(--muted)] text-[var(--muted-foreground)]'
                                }`}
                              >
                                {i + 1}
                              </button>
                            </React.Fragment>
                          ))}
                        </div>
                      </Card>

                      <AnimatePresence mode="wait">
                        {obStep === 'gedung' ? (
                          <motion.div
                            key="ob-gedung"
                            initial={{ opacity: 0, y: 8 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0 }}
                            transition={{ duration: 0.18, ease: E_OUT }}
                            className="flex flex-col gap-3"
                          >
                            <div className="grid gap-3 sm:grid-cols-2">
                              {state.bangunan.map((b) => {
                                const roomsHere = state.kamar.filter((k) => k.bangunanId === b.bangunanId);
                                const kosong = roomsHere.filter((k) => !sewaByKamarId.has(k.kamarId)).length;
                                const selected = obGedungId === b.bangunanId;
                                return (
                                  <button
                                    key={b.bangunanId}
                                    type="button"
                                    onClick={() => {
                                      setObGedungId(b.bangunanId);
                                      setObKamarId(null);
                                      setObStep('kamar');
                                    }}
                                    className={`fy-focus flex cursor-pointer flex-col gap-2 rounded-[18px] border-2 p-4 text-left transition-colors ${
                                      selected
                                        ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]'
                                        : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40'
                                    }`}
                                  >
                                    <div className="flex items-center justify-between">
                                      <div className="flex items-center">
                                        <div>
                                          <div className="text-[16px] font-bold text-[var(--foreground)]">Gedung {b.namaBangunan}</div>
                                          <div className="text-[12px] text-[var(--muted-foreground)]">{b.alamat.split(',').slice(-2).join(',').trim()}</div>
                                        </div>
                                      </div>
                                      {selected ? (
                                        <span className="grid h-6 w-6 place-items-center rounded-full bg-[var(--fy-700)] text-white">
                                          <Check className="h-3.5 w-3.5" />
                                        </span>
                                      ) : null}
                                    </div>
                                    <div className="flex items-center gap-2 mt-1">
                                      <StatusPill tone={kosong > 0 ? 'ok' : 'muted'}>{kosong} Kosong</StatusPill>
                                      <span className="text-[12px] text-[var(--muted-foreground)]">{roomsHere.length} kamar total</span>
                                    </div>
                                  </button>
                                );
                              })}
                            </div>
                          </motion.div>
                        ) : obStep === 'kamar' && obGedungId ? (
                          <motion.div
                            key="ob-kamar"
                            initial={{ opacity: 0, y: 8 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0 }}
                            transition={{ duration: 0.18, ease: E_OUT }}
                            className="flex flex-col gap-3"
                          >
                            <div className="flex items-center justify-between">
                              <button
                                type="button"
                                onClick={() => setObStep('gedung')}
                                className="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-3 py-1.5 text-[12px] font-semibold text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]"
                              >
                                ← Ganti Gedung
                              </button>
                              <span className="text-[13px] font-semibold text-[var(--muted-foreground)]">
                                Gedung {state.bangunan.find((b) => b.bangunanId === obGedungId)?.namaBangunan} · {obRoomsInGedung.length} kosong
                              </span>
                            </div>

                            {[2, 1].map((lantai) => {
                              const roomsOnFloor = obRoomsInGedung.filter((k) => k.lantaiKamar === lantai);
                              if (roomsOnFloor.length === 0) return null;
                              return (
                                <Card key={lantai} className="flex flex-col gap-2.5 p-4">
                                  <div className="text-[13px] font-bold text-[var(--foreground)]">
                                    Lantai {lantai} ({lantai === 2 ? 'Atas' : 'Bawah'}) — {roomsOnFloor.length} kamar kosong
                                  </div>
                                  <div className="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-6">
                                    {roomsOnFloor.map((k) => {
                                      const fasil = fasilById.get(k.fasilKamarId);
                                      const picked = obKamarId === k.kamarId;
                                      return (
                                        <button
                                          key={k.kamarId}
                                          type="button"
                                          onClick={() => {
                                            setObKamarId(k.kamarId);
                                          }}
                                          className={`fy-focus flex cursor-pointer flex-col items-center gap-1 rounded-2xl border-2 px-2 py-3 text-center transition-colors ${
                                            picked
                                              ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]'
                                              : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40'
                                          }`}
                                        >
                                          <span className="text-[14px] font-bold text-[var(--foreground)]">{k.nomorKamar}</span>
                                          <span className={`text-[10.5px] font-semibold ${
                                            fasil?.jenisKamar === 'AC' ? 'text-[var(--fy-text)]' : 'text-[var(--muted-foreground)]'
                                          }`}>
                                            {fasil?.jenisKamar ?? 'Non-AC'}
                                          </span>
                                          <span className="text-[10px] text-[var(--muted-foreground)]">
                                            {formatRupiah(fasil?.tarifBulanan ?? 0)}
                                          </span>
                                        </button>
                                      );
                                    })}
                                  </div>
                                </Card>
                              );
                            })}

                            {obKamarId && obSelectedRoom && obSelectedFasil ? (
                              <Card className="flex flex-col gap-3 border-[var(--fy-700)]/30 bg-[var(--fy-soft)]/30 p-4">
                                <div className="flex items-center justify-between">
                                  <div>
                                    <div className="text-[15px] font-bold text-[var(--foreground)]">{obSelectedRoom.namaKamar}</div>
                                    <div className="text-[12px] text-[var(--muted-foreground)]">
                                      {obSelectedFasil.jenisKamar} · {obSelectedFasil.furnitur} · {obSelectedFasil.kamarMandi}
                                    </div>
                                  </div>
                                  <div className="text-right">
                                    <div className="text-[16px] font-bold text-[var(--fy-text)]">{formatRupiah(obSelectedFasil.tarifBulanan)}</div>
                                    <div className="text-[11px] text-[var(--muted-foreground)]">/bulan</div>
                                  </div>
                                </div>
                                <button
                                  type="button"
                                  onClick={() => setObStep('bayar')}
                                  className="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-2.5 text-[13px] font-bold"
                                >
                                  Lanjut ke Pembayaran →
                                </button>
                              </Card>
                            ) : null}
                          </motion.div>
                        ) : obStep === 'bayar' && obKamarId && obSelectedRoom && obSelectedFasil && activePenghuni ? (
                          <motion.div
                            key="ob-bayar"
                            initial={{ opacity: 0, y: 8 }}
                            animate={{ opacity: 1, y: 0 }}
                            exit={{ opacity: 0 }}
                            transition={{ duration: 0.18, ease: E_OUT }}
                            className="flex flex-col gap-3"
                          >
                            <div className="flex items-center justify-between">
                              <button
                                type="button"
                                onClick={() => setObStep('kamar')}
                                className="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--card)] px-3 py-1.5 text-[12px] font-semibold text-[var(--foreground)] transition-colors hover:bg-[var(--fy-soft)]"
                              >
                                ← Ganti Kamar
                              </button>
                              <span className="text-[13px] font-semibold text-[var(--fy-text)]">
                                {obSelectedRoom.namaKamar} · {obSelectedFasil.jenisKamar}
                              </span>
                            </div>

                            <div className="grid gap-3 lg:grid-cols-12">
                              <Card className="lg:col-span-7 flex flex-col gap-4 p-5">
                                <div>
                                  <div className="text-[13px] font-bold text-[var(--foreground)] mb-2">Durasi Sewa</div>
                                  <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                    {(['1 Bulan', '3 Bulan', '6 Bulan', '1 Tahun'] as const).map((d) => (
                                      <button
                                        key={d}
                                        type="button"
                                        onClick={() => setObDurasi(d)}
                                        className={`fy-focus cursor-pointer rounded-xl border-2 px-3 py-2.5 text-[12.5px] font-semibold transition-colors ${
                                          obDurasi === d
                                            ? 'border-[var(--fy-700)] bg-[var(--fy-soft)] text-[var(--fy-text)]'
                                            : 'border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] hover:border-[var(--fy-700)]/40'
                                        }`}
                                      >
                                        {d}
                                      </button>
                                    ))}
                                  </div>
                                </div>

                                <div>
                                  <div className="text-[13px] font-bold text-[var(--foreground)] mb-2">Skema Pembayaran</div>
                                  <div className="grid grid-cols-2 gap-2">
                                    {([
                                      { val: 'Lunas' as const, label: 'Lunas', desc: 'Bayar penuh di muka' },
                                      { val: 'Cicilan' as const, label: 'Cicilan', desc: 'Bayar bertahap per bulan' },
                                    ]).map((opt) => (
                                      <button
                                        key={opt.val}
                                        type="button"
                                        onClick={() => setObJenisBayar(opt.val)}
                                        className={`fy-focus flex cursor-pointer flex-col items-start gap-1 rounded-xl border-2 px-3 py-3 text-left transition-colors ${
                                          obJenisBayar === opt.val
                                            ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]'
                                            : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40'
                                        }`}
                                      >
                                        <span className="text-[13px] font-bold text-[var(--foreground)]">{opt.label}</span>
                                        <span className="text-[11px] text-[var(--muted-foreground)]">{opt.desc}</span>
                                      </button>
                                    ))}
                                  </div>
                                </div>

                                <div>
                                  <div className="text-[13px] font-bold text-[var(--foreground)] mb-2">Metode Pembayaran</div>
                                  <div className="grid grid-cols-3 gap-2">
                                    {([
                                      { val: 'transfer' as const, label: 'Transfer Bank', icon: Landmark },
                                      { val: 'qris' as const, label: 'QRIS', icon: QrCode },
                                      { val: 'tunai' as const, label: 'Tunai', icon: Banknote },
                                    ]).map((m) => (
                                      <button
                                        key={m.val}
                                        type="button"
                                        onClick={() => setObMetode(m.val)}
                                        className={`fy-focus flex cursor-pointer flex-col items-center gap-1.5 rounded-xl border-2 px-2 py-3 text-center transition-colors ${
                                          obMetode === m.val
                                            ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]'
                                            : 'border-[var(--border)] bg-[var(--card)] hover:border-[var(--fy-700)]/40'
                                        }`}
                                      >
                                        <m.icon className={`h-5 w-5 ${obMetode === m.val ? 'text-[var(--fy-text)]' : 'text-[var(--muted-foreground)]'}`} />
                                        <span className="text-[11.5px] font-semibold text-[var(--foreground)]">{m.label}</span>
                                      </button>
                                    ))}
                                  </div>
                                  <p className="mt-2 mb-0 text-[11.5px] leading-relaxed text-[var(--muted-foreground)]">
                                    {obMetode === 'transfer'
                                      ? 'Detail rekening akan dikirim oleh admin setelah booking dikonfirmasi.'
                                      : obMetode === 'qris'
                                        ? 'Minta kode QRIS resmi kepada admin sebelum melakukan pembayaran.'
                                        : 'Pembayaran tunai dilakukan langsung kepada admin kost.'}
                                  </p>
                                </div>

                                <label className="flex cursor-pointer items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-3">
                                  <input
                                    type="checkbox"
                                    checked={obLaundry}
                                    onChange={(e) => setObLaundry(e.target.checked)}
                                    className="h-4 w-4 cursor-pointer accent-[var(--fy-700)]"
                                  />
                                  <div>
                                    <div className="text-[12.5px] font-semibold text-[var(--foreground)]">Tambah Layanan Laundry</div>
                                    <div className="text-[11px] text-[var(--muted-foreground)]">Layanan laundry bulanan (opsional)</div>
                                  </div>
                                </label>
                              </Card>

                              <div className="lg:col-span-5 flex flex-col gap-3">
                                <Card className="flex flex-col gap-3 p-5">
                                  <div className="text-[14px] font-bold text-[var(--foreground)]">Ringkasan</div>
                                  <div className="flex flex-col gap-2 text-[12.5px]">
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                                      <span className="text-[var(--muted-foreground)]">Kamar</span>
                                      <span className="font-semibold">{obSelectedRoom.namaKamar}</span>
                                    </div>
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                                      <span className="text-[var(--muted-foreground)]">Tipe</span>
                                      <span className="font-semibold">{obSelectedFasil.jenisKamar}</span>
                                    </div>
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                                      <span className="text-[var(--muted-foreground)]">Durasi</span>
                                      <span className="font-semibold">{obDurasi}</span>
                                    </div>
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                                      <span className="text-[var(--muted-foreground)]">Pembayaran</span>
                                      <span className="font-semibold">{obJenisBayar}</span>
                                    </div>
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--muted)] px-3 py-2">
                                      <span className="text-[var(--muted-foreground)]">Metode</span>
                                      <span className="font-semibold">{obMetode === 'transfer' ? 'Transfer Bank' : obMetode === 'qris' ? 'QRIS' : 'Tunai'}</span>
                                    </div>
                                    <div className="flex items-center justify-between rounded-xl bg-[var(--fy-soft)] px-3 py-2.5">
                                      <span className="font-semibold text-[var(--foreground)]">Total / Bulan</span>
                                      <span className="text-[14px] font-bold text-[var(--fy-text)]">{formatRupiah(obSelectedFasil.tarifBulanan)}</span>
                                    </div>
                                  </div>

                                  <button
                                    type="button"
                                    onClick={() => {
                                      const alamat =
                                        obMetode === 'transfer'
                                          ? 'Transfer Rekening Bu Novi'
                                          : obMetode === 'qris'
                                            ? 'QRIS Bu Novi'
                                            : 'Tunai ke Bu Novi';
                                      const res = bookingKamar({
                                        penghuniId: activePenghuni.penghuniId,
                                        kamarId: obKamarId!,
                                        waktuSewa: obDurasi,
                                        jenisBayar: obJenisBayar,
                                        laundry: obLaundry,
                                        alamatPembayaran: alamat,
                                      });
                                      if (!res.ok) {
                                        alert(res.message);
                                      }
                                    }}
                                    className="fy-focus fy-primary w-full cursor-pointer rounded-full border-0 py-3 text-[14px] font-bold"
                                  >
                                    Konfirmasi Booking Kamar
                                  </button>
                                </Card>

                                <section className="fy-swirl flex flex-col justify-between rounded-[20px] p-[18px]">
                                  <div>
                                    <div className="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/75">
                                      Hubungi Admin Kost
                                    </div>
                                    <div className="mt-1.5 text-[20px] font-bold leading-tight text-white">
                                      {activePengelola?.nama ?? 'Bu Novi'}
                                    </div>
                                    <a
                                      href={`https://wa.me/${(activePengelola?.noTelfon ?? '').replace(/\D/g, '')}`}
                                      target="_blank"
                                      rel="noreferrer"
                                      className="mt-1 inline-flex items-center gap-1.5 text-[12px] text-white/80 underline-offset-2 hover:underline"
                                    >
                                      <Phone className="h-3 w-3" />
                                      {activePengelola?.noTelfon ?? ''} · Chat WhatsApp
                                    </a>
                                  </div>
                                </section>
                              </div>
                            </div>
                          </motion.div>
                        ) : null}
                      </AnimatePresence>
                    </div>
                      );
                    })()
                    : null
                  ) : null}

                  {isPengelola && currentView === 'denah' ? (
                    <div className="flex flex-col gap-4">
                      <CinemaRoomPicker defaultKamarId={previewKamarId ?? myKamar?.kamarId} />
                    </div>
                  ) : null}

                  {isPengelola && currentView === 'tagihan' ? (
                    <div className="flex flex-col gap-4">
                      <div className="flex flex-wrap items-center gap-2">
                        {(['semua', 'Cicilan', 'Lunas'] as const).map((f) => (
                          <button
                            key={f}
                            type="button"
                            onClick={() => setBillFilter(f)}
                            className={`fy-focus cursor-pointer rounded-full border px-3.5 py-1.5 text-[12.5px] font-semibold capitalize transition-colors ${
                              billFilter === f
                                ? 'border-transparent bg-[var(--fy-700)] text-white'
                                : 'border-[var(--border)] bg-[var(--card)] text-[var(--foreground)] hover:bg-[var(--fy-soft)]'
                            }`}
                          >
                            {f}
                          </button>
                        ))}
                      </div>

                      <Card className="p-0 overflow-hidden">
                        {visibleBills.length === 0 ? (
                          <div className="p-8 text-center text-[13px] text-[var(--muted-foreground)]">
                            Belum ada tagihan pada filter ini
                          </div>
                        ) : (
                          <div className="divide-y divide-[var(--border)]">
                            {visibleBills.map((pm) => {
                              const sewa = state.penyewaan.find((s) => s.penyewaanId === pm.penyewaanId);
                              const pen = sewa ? penghuniById.get(sewa.penghuniId) : null;
                              const km = sewa ? state.kamar.find((k) => k.kamarId === sewa.kamarId) : null;
                              return (
                                <div
                                  key={pm.pembayaranId}
                                  className="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5"
                                >
                                  <div className="flex min-w-0 items-center gap-3">
                                    <span className="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-[var(--fy-soft)] text-[12px] font-bold text-[var(--fy-text)]">
                                      {initials(pen?.nama ?? 'PH')}
                                    </span>
                                    <div className="min-w-0">
                                      <div className="truncate text-[13.5px] font-bold">
                                        {pen?.nama ?? 'Penghuni'} · {km?.namaKamar ?? '-'}
                                      </div>
                                      <div className="truncate text-[12px] text-[var(--muted-foreground)]">
                                        {pm.alamatPembayaran} · Tenggat {formatTanggalIndo(pm.tenggatPembayaran)}
                                      </div>
                                    </div>
                                  </div>

                                  <div className="flex flex-wrap items-center gap-2.5">
                                    <div className="text-right">
                                      <div className="text-[14px] font-bold tabular-nums">{formatRupiah(pm.besarBiaya)}</div>
                                      <div className="text-[11px] text-[var(--muted-foreground)]">
                                        {pm.jenis === 'Cicilan'
                                          ? `Masuk ${formatRupiah(pm.besarAngsuran ?? 0)} · Sisa ${formatRupiah(
                                              Math.max(0, pm.besarBiaya - (pm.besarAngsuran ?? 0))
                                            )}`
                                          : 'Lunas'}
                                      </div>
                                    </div>

                                    <StatusPill tone={pm.jenis === 'Lunas' ? 'ok' : 'warn'}>{pm.jenis}</StatusPill>

                                    {pm.jenis === 'Cicilan' ? (
                                      <div className="flex flex-wrap items-center gap-1.5">
                                        <input
                                          type="number"
                                          min={10000}
                                          step={50000}
                                          aria-label={`Nominal cicilan ${pen?.nama ?? ''}`}
                                          placeholder={String(
                                            Math.min(
                                              Math.max(0, pm.besarBiaya - (pm.besarAngsuran ?? 0)),
                                              Math.round(pm.besarBiaya / 2)
                                            )
                                          )}
                                          value={customNominalById[pm.pembayaranId] ?? ''}
                                          onChange={(e) =>
                                            setCustomNominalById((prev) => ({
                                              ...prev,
                                              [pm.pembayaranId]: e.target.value,
                                            }))
                                          }
                                          className="fy-focus w-[112px] rounded-full border border-[var(--border)] bg-[var(--muted)] px-3 py-1 text-[12px] font-semibold tabular-nums text-[var(--foreground)]"
                                        />
                                        <button
                                          type="button"
                                          onClick={() => {
                                            const raw = Number(customNominalById[pm.pembayaranId]);
                                            bayarCicilanAtauLunasi(
                                              pm.pembayaranId,
                                              'bayar_angsuran',
                                              Number.isFinite(raw) && raw > 0 ? raw : undefined
                                            );
                                            setCustomNominalById((prev) => ({
                                              ...prev,
                                              [pm.pembayaranId]: '',
                                            }));
                                          }}
                                          className="fy-focus fy-chip cursor-pointer rounded-full border-0 bg-[var(--card)] px-3 py-1.5 text-[11.5px] font-semibold"
                                        >
                                          Bayar Cicilan
                                        </button>
                                        <button
                                          type="button"
                                          onClick={() => bayarCicilanAtauLunasi(pm.pembayaranId, 'lunasi')}
                                          className="fy-focus fy-primary cursor-pointer rounded-full border-0 px-3 py-1.5 text-[11.5px] font-semibold"
                                        >
                                          Lunasi
                                        </button>
                                      </div>
                                    ) : null}
                                  </div>
                                </div>
                              );
                            })}
                          </div>
                        )}
                      </Card>
                    </div>
                  ) : null}

                  {isPengelola && currentView === 'fasilitas' ? (
                    <div className="grid gap-4 md:grid-cols-2">
                      <Card className="flex flex-col gap-3">
                        <div className="flex items-center justify-between">
                          <h2 className="m-0 text-[15.5px] font-bold tracking-tight">Tipe Kamar</h2>
                        </div>
                        <div className="flex flex-col gap-2.5">
                          {state.fasilitasKamar.map((fk) => {
                            const sampleRoom = state.kamar.find((k) => k.fasilKamarId === fk.fasilKamarId);
                            return (
                              <div
                                key={fk.fasilKamarId}
                                className="flex items-center justify-between gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-3.5"
                              >
                                <div className="min-w-0">
                                  <div className="flex items-center gap-2">
                                    <span className="text-[14px] font-bold">{fk.jenisKamar}</span>
                                    <StatusPill tone={fk.jenisKamar === 'AC' ? 'ok' : 'muted'}>
                                      {formatRupiah(fk.tarifBulanan)}/bln
                                    </StatusPill>
                                  </div>
                                  <div className="mt-1 truncate text-[12px] text-[var(--muted-foreground)]">
                                    {fk.furnitur} · {fk.kamarMandi}
                                  </div>
                                </div>
                                {sampleRoom ? (
                                  <button
                                    type="button"
                                    onClick={() => openRoomIn80Kamar(sampleRoom.kamarId)}
                                    className="fy-focus fy-ghost shrink-0 cursor-pointer rounded-full border-0 px-3 py-1.5 text-[11.5px] font-semibold"
                                  >
                                    3D
                                  </button>
                                ) : null}
                              </div>
                            );
                          })}
                        </div>
                      </Card>

                      <Card className="flex flex-col gap-3">
                        <div className="flex items-center justify-between">
                          <h2 className="m-0 text-[15.5px] font-bold tracking-tight">Fasilitas Gedung</h2>
                        </div>
                        <div className="flex flex-col gap-2">
                          {state.fasilitasBersama.map((fb) => {
                            const bd = state.bangunan.find((b) => b.bangunanId === fb.bangunanId);
                            return (
                              <div
                                key={fb.fasilBersamaId}
                                className="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5"
                              >
                                <div className="min-w-0">
                                  <div className="text-[13px] font-bold">{bd?.namaBangunan}</div>
                                  <div className="truncate text-[11.5px] text-[var(--muted-foreground)]">
                                    {fb.wifi} · {fb.dapur} · {fb.keamanan}
                                  </div>
                                </div>
                                <StatusPill tone="ok">{fb.air}</StatusPill>
                              </div>
                            );
                          })}
                        </div>

                        <div className="border-t border-[var(--border)] pt-3">
                          <div className="mb-2 text-[13px] font-bold">Layanan Laundry Penghuni</div>
                          <div className="flex flex-col gap-2">
                            {state.penghuni.map((ph) => (
                              <div
                                key={ph.penghuniId}
                                className="flex items-center justify-between rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2"
                              >
                                <span className="text-[12.5px] font-semibold">{ph.nama}</span>
                                <Switch
                                  on={ph.laundry === 'Laundry'}
                                  onChange={() => toggleLaundryPenghuni(ph.penghuniId)}
                                  label={`Laundry ${ph.nama}`}
                                />
                              </div>
                            ))}
                          </div>
                        </div>
                      </Card>
                    </div>
                  ) : null}

                  {currentView === 'akun' ? (
                    <div className="fy-set">
                      <Card className="flex flex-col gap-1 p-2.5 self-start">
                        {(
                          (isPengelola
                            ? [
                                ['profil', 'Profil'],
                                ['notifikasi', 'Notifikasi'],
                                ['tampilan', 'Tampilan'],
                              ]
                            : [
                                ['profil', 'Profil'],
                                ['tampilan', 'Tampilan'],
                              ]) as readonly (readonly [SettingsSection, string])[]
                        ).map(([id, label]) => (
                          <button
                            key={id}
                            type="button"
                            onClick={() => setSettingsSection(id)}
                            className={`fy-focus w-full cursor-pointer rounded-xl border-0 px-3 py-2 text-left text-[13px] font-semibold transition-colors ${
                              settingsSection === id
                                ? 'bg-[var(--fy-soft)] text-[var(--fy-text)]'
                                : 'bg-transparent text-[var(--muted-foreground)] hover:bg-[var(--muted)]'
                            }`}
                          >
                            {label}
                          </button>
                        ))}
                      </Card>

                      <Card className="flex flex-col gap-4">
                        {settingsSection === 'profil' ? (
                          <>
                            <div className="flex items-center justify-between gap-3 border-b border-[var(--border)] pb-3">
                              <div className="flex items-center gap-3">
                                <span className="grid h-11 w-11 place-items-center rounded-full bg-[var(--fy-700)] text-[14px] font-bold text-white">
                                  {initials(activeUserName)}
                                </span>
                                <div>
                                  <div className="text-[15px] font-bold">{activeUserName}</div>
                                  <div className="text-[12px] text-[var(--muted-foreground)]">
                                    {isPengelola ? 'Admin Kost · Pemilik' : myKamar ? `Penghuni · ${myKamar.namaKamar}` : 'Penghuni'}
                                  </div>
                                </div>
                              </div>
                              <div className="flex flex-wrap items-center gap-1.5">
                                {isPengelola ? (
                                  <StatusPill tone={dbSource === 'supabase' ? 'ok' : 'muted'}>
                                    {dbSource === 'supabase' ? 'DB: Supabase' : 'DB: Lokal'}
                                  </StatusPill>
                                ) : null}
                                <StatusPill tone="ok">{isPengelola ? 'Admin' : 'Aktif'}</StatusPill>
                              </div>
                            </div>

                            {isPengelola && dbSource === 'supabase' ? (
                              <div className="flex items-center justify-between gap-2 rounded-2xl border border-[var(--border)] bg-[var(--muted)] px-3.5 py-2.5 text-[12px]">
                                <span className="font-medium text-[var(--muted-foreground)]">
                                  Terhubung ke PostgreSQL Supabase
                                </span>
                                <button
                                  type="button"
                                  disabled={dbSyncing}
                                  onClick={() => void syncFromSupabase()}
                                  className="fy-focus cursor-pointer rounded-full border-0 bg-[var(--fy-mark-bg)] px-3 py-1 text-[11.5px] font-semibold text-[var(--fy-strong)]"
                                >
                                  {dbSyncing ? 'Sinkron...' : 'Sinkronkan'}
                                </button>
                              </div>
                            ) : null}

                            {isPengelola ? (
                              <form
                                className="flex flex-col gap-3"
                                onSubmit={(e) => {
                                  e.preventDefault();
                                  updateTeleponPengelola(draftAdminTelp);
                                }}
                              >
                                <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                                  No. Telepon Pengelola
                                  <input
                                    type="text"
                                    value={draftAdminTelp}
                                    onChange={(e) => setDraftAdminTelp(e.target.value)}
                                    className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]"
                                  />
                                </label>
                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                  <button type="submit" className="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
                                    Simpan Kontak
                                  </button>
                                  <button
                                    type="button"
                                    onClick={resetDemoData}
                                    className="fy-focus fy-ghost inline-flex cursor-pointer items-center gap-1.5 rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold"
                                  >
                                    <RotateCcw className="h-3.5 w-3.5" />
                                    Reset Data
                                  </button>
                                  <button
                                    type="button"
                                    onClick={signOut}
                                    className="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--fy-rose-bg)] px-4 py-2 text-[12.5px] font-semibold text-[var(--fy-rose)]"
                                  >
                                    Keluar
                                  </button>
                                </div>
                              </form>
                            ) : activePenghuni ? (
                              <form
                                className="flex flex-col gap-3"
                                onSubmit={(e) => {
                                  e.preventDefault();
                                  updateTeleponPenghuni(activePenghuni.penghuniId, draftTelp, draftOrtu);
                                }}
                              >
                                <div className="grid gap-3 sm:grid-cols-2">
                                  <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                                    No. Telepon Penghuni
                                    <input
                                      type="text"
                                      value={draftTelp}
                                      onChange={(e) => setDraftTelp(e.target.value)}
                                      className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]"
                                    />
                                  </label>
                                  <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                                    No. Telepon Wali / Ortu
                                    <input
                                      type="text"
                                      value={draftOrtu}
                                      onChange={(e) => setDraftOrtu(e.target.value)}
                                      className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13.5px] text-[var(--foreground)]"
                                    />
                                  </label>
                                </div>
                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                  <button type="submit" className="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold">
                                    Simpan
                                  </button>
                                  <button
                                    type="button"
                                    onClick={signOut}
                                    className="fy-focus cursor-pointer rounded-full border border-[var(--border)] bg-[var(--fy-rose-bg)] px-4 py-2 text-[12.5px] font-semibold text-[var(--fy-rose)]"
                                  >
                                    Keluar
                                  </button>
                                </div>
                              </form>
                            ) : null}
                          </>
                        ) : null}

                        {settingsSection === 'notifikasi' ? (
                          <div className="flex flex-col gap-3">
                            <h2 className="m-0 text-[15px] font-bold">Pengingat Tagihan</h2>
                            <div className="flex items-center justify-between gap-3 rounded-2xl border border-[var(--border)] bg-[var(--muted)] p-3.5">
                              <div>
                                <div className="text-[13.5px] font-semibold">Pengingat H-3 Tenggat</div>
                                <div className="text-[12px] text-[var(--muted-foreground)]">Tampilkan status jatuh tempo</div>
                              </div>
                              <Switch
                                on={state.reminderH3Enabled}
                                onChange={setReminderH3Enabled}
                                label="Pengingat H-3"
                              />
                            </div>
                          </div>
                        ) : null}

                        {settingsSection === 'tampilan' ? (
                          <div className="flex flex-col gap-4">
                            <div>
                              <h2 className="m-0 text-[15px] font-bold">Tema</h2>
                              <div className="mt-2.5 grid grid-cols-2 gap-2.5">
                                {(
                                  [
                                    ['light', 'Terang', Sun],
                                    ['dark', 'Gelap', Moon],
                                  ] as const
                                ).map(([id, label, Icon]) => {
                                  const active = state.theme === id;
                                  return (
                                    <button
                                      key={id}
                                      type="button"
                                      onClick={() => setTheme(id)}
                                      className={`fy-focus flex cursor-pointer items-center justify-center gap-2 rounded-2xl border p-3 text-[13px] font-semibold transition-colors ${
                                        active
                                          ? 'border-[var(--fy-700)] bg-[var(--fy-soft)] text-[var(--fy-text)]'
                                          : 'border-[var(--border)] bg-[var(--muted)] text-[var(--foreground)]'
                                      }`}
                                    >
                                      <Icon className="h-4 w-4" />
                                      {label}
                                    </button>
                                  );
                                })}
                              </div>
                            </div>

                            <div>
                              <h2 className="m-0 text-[15px] font-bold">Aksen Warna</h2>
                              <div className="mt-2.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                {ACCENTS.map((item) => {
                                  const active = state.accent === item.value;
                                  return (
                                    <button
                                      key={item.value}
                                      type="button"
                                      onClick={() => setAccent(item.value)}
                                      className={`fy-focus flex cursor-pointer items-center gap-2 rounded-2xl border px-3 py-2.5 text-[12.5px] font-semibold transition-colors ${
                                        active
                                          ? 'border-[var(--fy-700)] bg-[var(--fy-soft)]'
                                          : 'border-[var(--border)] bg-[var(--muted)]'
                                      }`}
                                    >
                                      <span
                                        className="grid h-5 w-5 shrink-0 place-items-center rounded-full text-white"
                                        style={{ background: item.value }}
                                      >
                                        {active ? <Check className="h-3 w-3" /> : null}
                                      </span>
                                      <span className="truncate">{item.name}</span>
                                    </button>
                                  );
                                })}
                              </div>
                            </div>
                          </div>
                        ) : null}
                      </Card>
                    </div>
                  ) : null}
                </motion.div>
              </AnimatePresence>
            </main>
          </div>
        </div>

        <MobileTabBar
          activeTab={currentView}
          isPengelola={isPengelola}
          onSelectTab={setActiveTab}
          onSignOut={signOut}
        />

        <AnimatePresence>
          {addKamarOpen ? (
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="fixed inset-0 z-[70] grid place-items-center bg-black/45 p-4 backdrop-blur-sm"
              onClick={() => setAddKamarOpen(false)}
            >
              <motion.form
                initial={{ opacity: 0, y: 12, scale: 0.98 }}
                animate={{ opacity: 1, y: 0, scale: 1 }}
                exit={{ opacity: 0, y: 8 }}
                transition={{ duration: 0.18, ease: E_OUT }}
                onClick={(e) => e.stopPropagation()}
                onSubmit={handleAddKamarSubmit}
                className="w-full max-w-[420px] rounded-[22px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-pop)]"
              >
                <div className="flex items-center justify-between">
                  <h3 className="m-0 text-[16px] font-bold">Tambah Kamar Baru</h3>
                  <button
                    type="button"
                    onClick={() => setAddKamarOpen(false)}
                    className="cursor-pointer border-0 bg-transparent p-1 text-[var(--muted-foreground)]"
                  >
                    <X className="h-4 w-4" />
                  </button>
                </div>

                <div className="mt-4 flex flex-col gap-3">
                  <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                    Gedung
                    <select
                      value={newGedungId}
                      onChange={(e) => setNewGedungId(Number(e.target.value))}
                      className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]"
                    >
                      {state.bangunan.map((b) => (
                        <option key={b.bangunanId} value={b.bangunanId}>
                          {b.namaBangunan}
                        </option>
                      ))}
                    </select>
                  </label>

                  <div className="grid grid-cols-2 gap-3">
                    <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                      Kode Kamar
                      <input
                        type="text"
                        required
                        placeholder="Misal: U"
                        value={newNomorKamar}
                        onChange={(e) => setNewNomorKamar(e.target.value)}
                        className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]"
                      />
                    </label>

                    <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                      Lantai
                      <select
                        value={newLantai}
                        onChange={(e) => setNewLantai(Number(e.target.value))}
                        className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]"
                      >
                        <option value={1}>1 (Bawah)</option>
                        <option value={2}>2 (Atas)</option>
                      </select>
                    </label>
                  </div>

                  <label className="flex flex-col gap-1 text-[12px] font-semibold text-[var(--muted-foreground)]">
                    Tipe Fasilitas
                    <select
                      value={newFasilId}
                      onChange={(e) => setNewFasilId(Number(e.target.value))}
                      className="fy-focus rounded-xl border border-[var(--border)] bg-[var(--muted)] px-3 py-2 text-[13px] text-[var(--foreground)]"
                    >
                      {state.fasilitasKamar.map((f) => (
                        <option key={f.fasilKamarId} value={f.fasilKamarId}>
                          {f.jenisKamar} ({formatRupiah(f.tarifBulanan)})
                        </option>
                      ))}
                    </select>
                  </label>
                </div>

                <div className="mt-5 flex justify-end gap-2">
                  <button
                    type="button"
                    onClick={() => setAddKamarOpen(false)}
                    className="fy-focus fy-ghost cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold"
                  >
                    Batal
                  </button>
                  <button
                    type="submit"
                    className="fy-focus fy-primary cursor-pointer rounded-full border-0 px-4 py-2 text-[12.5px] font-semibold"
                  >
                    Simpan
                  </button>
                </div>
              </motion.form>
            </motion.div>
          ) : null}
        </AnimatePresence>

        <AnimatePresence>
          {selectedRoomModal ? (
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              className="fixed inset-0 z-[70] grid place-items-center bg-black/45 p-4 backdrop-blur-sm"
              onClick={() => setSelectedRoomModal(null)}
            >
              <div
                onClick={(e) => e.stopPropagation()}
                className="w-full max-w-[420px] rounded-[22px] border border-[var(--border)] bg-[var(--card)] p-5 shadow-[var(--fy-pop)]"
              >
                <div className="flex items-center justify-between">
                  <h3 className="m-0 text-[16px] font-bold">{selectedRoomModal.namaKamar}</h3>
                  <button
                    type="button"
                    onClick={() => setSelectedRoomModal(null)}
                    className="cursor-pointer border-0 bg-transparent p-1 text-[var(--muted-foreground)]"
                  >
                    <X className="h-4 w-4" />
                  </button>
                </div>
                <button
                  type="button"
                  onClick={() => {
                    const id = selectedRoomModal.kamarId;
                    setSelectedRoomModal(null);
                    openRoomIn80Kamar(id);
                  }}
                  className="fy-primary mt-4 w-full cursor-pointer rounded-full border-0 py-2.5 text-[13px] font-semibold"
                >
                  Buka di {totalKamar} Kamar
                </button>
              </div>
            </motion.div>
          ) : null}
        </AnimatePresence>
      </div>
    </MotionConfig>
  );
};
