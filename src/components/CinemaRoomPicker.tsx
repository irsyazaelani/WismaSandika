import React, { useEffect, useMemo, useState } from 'react';
import {
  KamarItem,
  PenyewaanItem,
  FLOOR_ROOM_LAYOUTS,
  formatRupiah,
  formatTanggalIndo,
} from '../data/wismaData';
import { useApp } from '../state/appContext';
import { DenahKamar3D } from './DenahKamar3D';

interface CinemaRoomPickerProps {
  defaultKamarId?: number;
}

export const CinemaRoomPicker: React.FC<CinemaRoomPickerProps> = ({ defaultKamarId }) => {
  const {
    state,
    bookingKamar,
    tambahPenghuniDanSewaKamar,
    kosongkanKamarAdmin,
    ubahJenisKamarAdmin,
    hapusKamar,
  } = useApp();

  const isAdmin = state.session?.kind === 'pengelola';

  const [selectedBangunanId, setSelectedBangunanId] = useState<number>(1);
  const [filterTipe, setFilterTipe] = useState<'semua' | 'kosong' | 'AC' | 'Non-AC'>('semua');

  const firstAvailableRoom = useMemo(() => {
    const occupiedSet = new Set(state.penyewaan.map((s) => s.kamarId));
    if (defaultKamarId && state.kamar.some((k) => k.kamarId === defaultKamarId)) {
      return defaultKamarId;
    }
    const emptyInG1 = state.kamar.find(
      (k) => k.bangunanId === 1 && !occupiedSet.has(k.kamarId)
    );
    return emptyInG1?.kamarId ?? state.kamar[0]?.kamarId ?? 1;
  }, [defaultKamarId, state.kamar, state.penyewaan]);

  const [selectedKamarId, setSelectedKamarId] = useState<number>(firstAvailableRoom);

  const [assignMode, setAssignMode] = useState<'new' | 'existing'>('new');
  const [assignPenghuniId, setAssignPenghuniId] = useState<number>(
    state.penghuni[0]?.penghuniId ?? 1
  );
  const [newNama, setNewNama] = useState('');
  const [newAsal, setNewAsal] = useState('Bogor');
  const [newHp, setNewHp] = useState('');
  const [newOrtu, setNewOrtu] = useState('');

  const [waktuSewa, setWaktuSewa] = useState<PenyewaanItem['waktuSewa']>('1 Bulan');
  const [jenisBayar, setJenisBayar] = useState<'Lunas' | 'Cicilan'>('Cicilan');
  const [customBiaya, setCustomBiaya] = useState<string>('1000000');
  const [cicilanAwal, setCicilanAwal] = useState<string>('500000');
  const [tenggatBayar, setTenggatBayar] = useState<string>('2026-12-10');
  const [includeLaundry, setIncludeLaundry] = useState(false);

  const occupancyByKamarId = useMemo(() => {
    const map = new Map<number, { sewa: PenyewaanItem; namaPenghuni: string }>();
    for (const s of state.penyewaan) {
      const p = state.penghuni.find((x) => x.penghuniId === s.penghuniId);
      map.set(s.kamarId, { sewa: s, namaPenghuni: p?.nama ?? `Penghuni #${s.penghuniId}` });
    }
    return map;
  }, [state.penyewaan, state.penghuni]);

  const selectedKamar: KamarItem =
    state.kamar.find((k) => k.kamarId === selectedKamarId) ?? state.kamar[0];

  const selectedFasil =
    state.fasilitasKamar.find((f) => f.fasilKamarId === selectedKamar?.fasilKamarId) ??
    state.fasilitasKamar[0];

  useEffect(() => {
    const baseTarif = selectedFasil?.tarifBulanan ?? 1000000;
    setCustomBiaya(String(baseTarif));
    setCicilanAwal(String(Math.round(baseTarif / 2)));
  }, [selectedKamar?.kamarId, selectedFasil?.tarifBulanan]);
  const selectedBangunan =
    state.bangunan.find((b) => b.bangunanId === selectedKamar?.bangunanId) ??
    state.bangunan[0];
  const selectedFasilBersama = state.fasilitasBersama.find(
    (fb) => fb.bangunanId === selectedBangunan?.bangunanId
  );

  const selectedOcc = selectedKamar ? occupancyByKamarId.get(selectedKamar.kamarId) : undefined;

  const totalKamar = state.kamar.length;
  const totalTerisi = state.penyewaan.length;
  const totalKosong = Math.max(0, totalKamar - totalTerisi);

  const gedungRooms = useMemo(
    () => state.kamar.filter((k) => k.bangunanId === selectedBangunanId),
    [state.kamar, selectedBangunanId]
  );

  const lantai2Rooms = useMemo(
    () =>
      gedungRooms
        .filter((k) => k.lantaiKamar >= 2)
        .sort((a, b) => a.nomorKamar.localeCompare(b.nomorKamar)),
    [gedungRooms]
  );

  const lantai1Rooms = useMemo(
    () =>
      gedungRooms
        .filter((k) => k.lantaiKamar < 2)
        .sort((a, b) => a.nomorKamar.localeCompare(b.nomorKamar)),
    [gedungRooms]
  );

  if (!isAdmin) return null;

  const floorLayout = selectedBangunanId % 2 === 1 ? FLOOR_ROOM_LAYOUTS.front : FLOOR_ROOM_LAYOUTS.back;
  const getFloorRows = (rooms: KamarItem[]) => {
    const roomsByLetter = new Map(rooms.map((room) => [room.nomorKamar, room]));
    return [
      { leftLetters: floorLayout.row1Left, rightLetters: floorLayout.row1Right },
      { leftLetters: floorLayout.row2Left, rightLetters: floorLayout.row2Right },
    ].map((row) => ({
      ...row,
      left: row.leftLetters.map((letter) => roomsByLetter.get(letter)),
      right: row.rightLetters.map((letter) => roomsByLetter.get(letter)),
    }));
  };

  const matchesFilter = (room: KamarItem | undefined) => {
    if (!room) return false;
    const isOcc = occupancyByKamarId.has(room.kamarId);
    const isAC = room.fasilKamarId === 2;
    if (filterTipe === 'kosong' && isOcc) return false;
    if (filterTipe === 'AC' && !isAC) return false;
    if (filterTipe === 'Non-AC' && isAC) return false;
    return true;
  };

  const renderSeatButton = (room: KamarItem | undefined, fallbackLetter: string) => {
    if (!room) {
      return (
        <div key={`missing-${fallbackLetter}`} className="cinema-seat is-missing">
          {fallbackLetter}
        </div>
      );
    }
    const occ = occupancyByKamarId.get(room.kamarId);
    const isOccupied = Boolean(occ);
    const isSelected = room.kamarId === selectedKamar?.kamarId;
    const isAC = room.fasilKamarId === 2;
    const dimmed = !matchesFilter(room);

    const statusClass = isOccupied ? 'is-occupied' : 'is-available';

    return (
      <button
        key={room.kamarId}
        type="button"
        className={`cinema-seat ${statusClass} ${isSelected ? 'is-selected' : ''} ${
          dimmed ? 'is-dimmed' : ''
        }`}
        onClick={() => setSelectedKamarId(room.kamarId)}
        title={
          isOccupied
            ? `${room.namaKamar} · ${isAC ? 'AC' : 'Non-AC'} · Terisi (${occ?.namaPenghuni})`
            : `${room.namaKamar} · ${isAC ? 'AC Rp 1,1 Jt' : 'Non-AC Rp 1 Jt'} · Kosong`
        }
      >
        <span className="cinema-seat-code">{room.nomorKamar}</span>
        <span className="cinema-seat-tag">{isAC ? 'AC' : 'Non'}</span>
      </button>
    );
  };

  return (
    <div className="cinema-workspace">
      <section className="wisma-card cinema-map-card">
        <div className="cinema-head-row">
          <div>
            <h2 className="wisma-section-title" style={{ marginBottom: 2 }}>
              Denah Kamar
            </h2>
            <p className="wisma-section-sub" style={{ marginBottom: 0 }}>
              Pilih kamar untuk melihat detail dan statusnya.
            </p>
          </div>
          <div className="cinema-stats-pill">
            {totalKosong}/{totalKamar} Kosong
          </div>
        </div>

        <div className="cinema-gedung-tabs" role="tablist" aria-label="Pilih Gedung">
          {state.bangunan.map((b) => {
            const bRooms = state.kamar.filter((k) => k.bangunanId === b.bangunanId);
            const bOcc = bRooms.filter((k) => occupancyByKamarId.has(k.kamarId)).length;
            const bFree = Math.max(0, bRooms.length - bOcc);
            return (
              <button
                key={b.bangunanId}
                type="button"
                role="tab"
                aria-selected={selectedBangunanId === b.bangunanId}
                className={`cinema-gedung-tab ${
                  selectedBangunanId === b.bangunanId ? 'is-active' : ''
                }`}
                onClick={() => {
                  setSelectedBangunanId(b.bangunanId);
                  const nextRoom =
                    bRooms.find((k) => !occupancyByKamarId.has(k.kamarId)) ?? bRooms[0];
                  if (nextRoom) setSelectedKamarId(nextRoom.kamarId);
                }}
              >
                <span className="cinema-gedung-name">Gedung {b.namaBangunan}</span>
                <span className="cinema-gedung-count">{bFree}/{bRooms.length} Kosong</span>
              </button>
            );
          })}
        </div>

        <div className="wisma-chips-row" style={{ marginTop: 10 }}>
          {(
            [
              ['semua', 'Semua Tipe'],
              ['kosong', 'Hanya Kosong'],
              ['AC', 'AC (Rp 1,1 Jt)'],
              ['Non-AC', 'Non-AC (Rp 1 Jt)'],
            ] as const
          ).map(([id, label]) => (
            <button
              key={id}
              type="button"
              className={`wisma-chip-btn ${filterTipe === id ? 'is-active' : ''}`}
              onClick={() => setFilterTipe(id)}
            >
              {label}
            </button>
          ))}
        </div>

        <div className="cinema-floor-block">
          <div className="cinema-floor-label">
            <span>Lantai 2 (Atas) — {lantai2Rooms.length} Kamar</span>
            <span className="cinema-floor-hint">Pilih kamar</span>
          </div>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
            {getFloorRows(lantai2Rooms).map((row, idx) => (
              <div key={`l2-row-${idx}`} className="cinema-row-grid">
                <div className={`cinema-wing-group ${row.left.length === 2 ? 'is-two-left' : ''}`}>
                  {row.left.map((r, roomIndex) => renderSeatButton(r, row.leftLetters[roomIndex]))}
                </div>
                <div className="cinema-aisle">LORONG</div>
                <div className="cinema-wing-group">
                  {row.right.map((r, roomIndex) => renderSeatButton(r, row.rightLetters[roomIndex]))}
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="cinema-floor-block">
          <div className="cinema-floor-label">
            <span>Lantai 1 (Bawah) — {lantai1Rooms.length} Kamar</span>
            <span className="cinema-floor-hint">Pilih kamar</span>
          </div>
          <div style={{ display: 'flex', flexDirection: 'column', gap: 8 }}>
            {getFloorRows(lantai1Rooms).map((row, idx) => (
              <div key={`l1-row-${idx}`} className="cinema-row-grid">
                <div className={`cinema-wing-group ${row.left.length === 2 ? 'is-two-left' : ''}`}>
                  {row.left.map((r, roomIndex) => renderSeatButton(r, row.leftLetters[roomIndex]))}
                </div>
                <div className="cinema-aisle">LORONG</div>
                <div className="cinema-wing-group">
                  {row.right.map((r, roomIndex) => renderSeatButton(r, row.rightLetters[roomIndex]))}
                </div>
              </div>
            ))}
          </div>
        </div>

        <div className="cinema-legend">
          <span className="cinema-legend-item">
            <i className="cinema-dot is-available" /> Kosong (Bisa Booking)
          </span>
          <span className="cinema-legend-item">
            <i className="cinema-dot is-selected" /> Dipilih
          </span>
          <span className="cinema-legend-item">
            <i className="cinema-dot is-occupied" /> Terisi Penghuni
          </span>
        </div>
      </section>

      {selectedKamar && (
        <section className="wisma-card cinema-detail-card">
          <div className="cinema-detail-header">
            <div>
              <span className="cinema-detail-badge">
                {selectedBangunan?.namaBangunan} · Lantai {selectedKamar.lantaiKamar} (
                {selectedKamar.lantaiKamar >= 2 ? 'Atas' : 'Bawah'})
              </span>
              <h3 className="wisma-section-title" style={{ marginTop: 4, marginBottom: 2 }}>
                {selectedKamar.namaKamar}
              </h3>
              <p className="wisma-section-sub" style={{ marginBottom: 0 }}>
                {selectedFasil.jenisKamar} · {selectedFasil.furnitur} · {selectedFasil.kamarMandi}
              </p>
            </div>
            <div className="cinema-price-tag">
              <span>{formatRupiah(selectedFasil.tarifBulanan)}</span>
              <small>/bulan</small>
            </div>
          </div>

          <DenahKamar3D
            roomName={selectedKamar.namaKamar}
            jenisKamar={selectedFasil.jenisKamar}
            tarifLabel={`${formatRupiah(selectedFasil.tarifBulanan)}/bln`}
            statusLabel={
              selectedOcc
                ? `Terisi (${selectedOcc.namaPenghuni})`
                : 'Kosong · Siap Huni'
            }
          />

          {selectedFasilBersama && (
            <div className="cinema-shared-strip" style={{ marginTop: 12 }}>
              <strong>{selectedBangunan?.namaBangunan}:</strong>{' '}
              {selectedFasilBersama.wifi}, {selectedFasilBersama.dapur},{' '}
              {selectedFasilBersama.kulkas}, {selectedFasilBersama.keamanan}
            </div>
          )}

          {isAdmin ? (
            <div className="cinema-role-box is-admin">
              <div className="cinema-role-title">Pengelolaan Kamar · Bu Novi</div>
              {selectedOcc ? (
                <div className="cinema-admin-occ">
                  <p>
                    Ditempati oleh <strong>{selectedOcc.namaPenghuni}</strong> · Sewa{' '}
                    <strong>{selectedOcc.sewa.waktuSewa}</strong> (habis{' '}
                    {formatTanggalIndo(selectedOcc.sewa.tanggalBerakhir)})
                  </p>
                  <div className="cinema-btn-row">
                    <button
                      type="button"
                      className="wisma-btn-outline"
                      onClick={() =>
                        ubahJenisKamarAdmin(
                          selectedKamar.kamarId,
                          selectedKamar.fasilKamarId === 2 ? 1 : 2
                        )
                      }
                    >
                      Ubah ke {selectedKamar.fasilKamarId === 2 ? 'Non-AC' : 'AC'}
                    </button>
                    <button
                      type="button"
                      className="wisma-btn-danger"
                      onClick={() => kosongkanKamarAdmin(selectedKamar.kamarId)}
                    >
                      Kosongkan Kamar
                    </button>
                  </div>
                </div>
              ) : (
                <div className="cinema-admin-occ" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
                  <p style={{ margin: 0 }}>Status kamar saat ini <strong>Kosong (Siap Sewa)</strong>.</p>
                  <div className="cinema-btn-row">
                    <button
                      type="button"
                      className="wisma-btn-outline"
                      onClick={() =>
                        ubahJenisKamarAdmin(
                          selectedKamar.kamarId,
                          selectedKamar.fasilKamarId === 2 ? 1 : 2
                        )
                      }
                    >
                      Ubah Tipe ke {selectedKamar.fasilKamarId === 2 ? 'Non-AC (1 Jt)' : 'AC (1,1 Jt)'}
                    </button>
                    <button
                      type="button"
                      className="wisma-btn-danger"
                      onClick={() => hapusKamar(selectedKamar.kamarId)}
                    >
                      Hapus Kamar
                    </button>
                  </div>

                  <form
                    style={{ borderTop: '1px solid var(--border)', paddingTop: 10 }}
                    onSubmit={(e) => {
                      e.preventDefault();
                      const parsedBiaya = Math.max(0, Number(customBiaya) || selectedFasil.tarifBulanan);
                      const parsedDp = Math.max(0, Number(cicilanAwal) || 0);
                      if (assignMode === 'new') {
                        const res = tambahPenghuniDanSewaKamar({
                          nama: newNama,
                          asalKota: newAsal,
                          noTelfon: newHp,
                          noTelfonOrangTua: newOrtu,
                          kamarId: selectedKamar.kamarId,
                          waktuSewa,
                          jenisBayar,
                          laundry: includeLaundry,
                          besarBiaya: parsedBiaya,
                          besarAngsuranAwal: jenisBayar === 'Cicilan' ? parsedDp : parsedBiaya,
                          tenggatPembayaran: tenggatBayar,
                        });
                        if (res.ok) {
                          setNewNama('');
                          setNewHp('');
                          setNewOrtu('');
                        }
                      } else {
                        bookingKamar({
                          penghuniId: assignPenghuniId,
                          kamarId: selectedKamar.kamarId,
                          waktuSewa,
                          jenisBayar,
                          laundry: includeLaundry,
                          besarBiaya: parsedBiaya,
                          besarAngsuranAwal: jenisBayar === 'Cicilan' ? parsedDp : parsedBiaya,
                          tenggatPembayaran: tenggatBayar,
                        });
                      }
                    }}
                  >
                    <div className="cinema-role-title">Tempatkan Penghuni di {selectedKamar.namaKamar}</div>

                    <div className="wisma-chips-row" style={{ marginBottom: 10 }}>
                      <button
                        type="button"
                        className={`wisma-chip-btn ${assignMode === 'new' ? 'is-active' : ''}`}
                        onClick={() => setAssignMode('new')}
                      >
                        + Pengisi Baru
                      </button>
                      <button
                        type="button"
                        className={`wisma-chip-btn ${assignMode === 'existing' ? 'is-active' : ''}`}
                        onClick={() => setAssignMode('existing')}
                      >
                        Penghuni Ada
                      </button>
                    </div>

                    {assignMode === 'new' ? (
                      <div className="cinema-form-grid">
                        <div>
                          <label className="wisma-label" htmlFor="new-resident-name">
                            Nama Pengisi Kost
                          </label>
                          <input
                            id="new-resident-name"
                            type="text"
                            required
                            placeholder="Nama lengkap"
                            className="wisma-select"
                            value={newNama}
                            onChange={(e) => setNewNama(e.target.value)}
                          />
                        </div>
                        <div>
                          <label className="wisma-label" htmlFor="new-resident-hp">
                            No. HP Aktif
                          </label>
                          <input
                            id="new-resident-hp"
                            type="text"
                            placeholder="0821..."
                            className="wisma-select"
                            value={newHp}
                            onChange={(e) => setNewHp(e.target.value)}
                          />
                        </div>
                        <div>
                          <label className="wisma-label" htmlFor="new-resident-asal">
                            Asal Kota
                          </label>
                          <input
                            id="new-resident-asal"
                            type="text"
                            placeholder="Bogor"
                            className="wisma-select"
                            value={newAsal}
                            onChange={(e) => setNewAsal(e.target.value)}
                          />
                        </div>
                        <div>
                          <label className="wisma-label" htmlFor="new-resident-ortu">
                            No. HP Wali / Ortu
                          </label>
                          <input
                            id="new-resident-ortu"
                            type="text"
                            placeholder="0811..."
                            className="wisma-select"
                            value={newOrtu}
                            onChange={(e) => setNewOrtu(e.target.value)}
                          />
                        </div>
                      </div>
                    ) : (
                      <div style={{ marginBottom: 10 }}>
                        <label className="wisma-label" htmlFor="assign-penghuni">
                          Pilih Penghuni
                        </label>
                        <select
                          id="assign-penghuni"
                          className="wisma-select"
                          value={assignPenghuniId}
                          onChange={(e) => setAssignPenghuniId(Number(e.target.value))}
                        >
                          {state.penghuni.map((ph) => {
                            const sewa = state.penyewaan.find((s) => s.penghuniId === ph.penghuniId);
                            const km = sewa ? state.kamar.find((k) => k.kamarId === sewa.kamarId) : null;
                            return (
                              <option key={ph.penghuniId} value={ph.penghuniId}>
                                {ph.nama} ({km ? km.namaKamar : 'Belum ada kamar'})
                              </option>
                            );
                          })}
                        </select>
                      </div>
                    )}

                    <div className="cinema-form-grid">
                      <div>
                        <label className="wisma-label" htmlFor="book-durasi">
                          Durasi Sewa
                        </label>
                        <select
                          id="book-durasi"
                          className="wisma-select"
                          value={waktuSewa}
                          onChange={(e) =>
                            setWaktuSewa(e.target.value as PenyewaanItem['waktuSewa'])
                          }
                        >
                          <option value="1 Bulan">1 Bulan (Bulanan)</option>
                          <option value="3 Bulan">3 Bulan</option>
                          <option value="6 Bulan">6 Bulan</option>
                          <option value="1 Tahun">1 Tahun</option>
                        </select>
                      </div>

                      <div>
                        <label className="wisma-label" htmlFor="book-bayar">
                          Skema Pembayaran
                        </label>
                        <select
                          id="book-bayar"
                          className="wisma-select"
                          value={jenisBayar}
                          onChange={(e) => setJenisBayar(e.target.value as 'Lunas' | 'Cicilan')}
                        >
                          <option value="Cicilan">Cicil Bulanan / Bebas</option>
                          <option value="Lunas">Lunas Penuh</option>
                        </select>
                      </div>
                    </div>

                    <div className="cinema-form-grid">
                      <div>
                        <label className="wisma-label" htmlFor="book-total-biaya">
                          Total Tagihan (Rp)
                        </label>
                        <input
                          id="book-total-biaya"
                          type="number"
                          min={0}
                          step={50000}
                          className="wisma-select"
                          value={customBiaya}
                          onChange={(e) => setCustomBiaya(e.target.value)}
                        />
                      </div>

                      <div>
                        <label className="wisma-label" htmlFor="book-tenggat">
                          Tenggat Pembayaran
                        </label>
                        <input
                          id="book-tenggat"
                          type="date"
                          className="wisma-select"
                          value={tenggatBayar}
                          onChange={(e) => setTenggatBayar(e.target.value)}
                        />
                      </div>
                    </div>

                    {jenisBayar === 'Cicilan' && (
                      <div style={{ marginBottom: 10 }}>
                        <label className="wisma-label" htmlFor="book-cicilan-awal">
                          Cicilan Awal / DP Bebas (Rp)
                        </label>
                        <div style={{ display: 'flex', gap: 6, flexWrap: 'wrap', alignItems: 'center' }}>
                          <input
                            id="book-cicilan-awal"
                            type="number"
                            min={0}
                            step={50000}
                            className="wisma-select"
                            style={{ flex: '1 1 140px' }}
                            value={cicilanAwal}
                            onChange={(e) => setCicilanAwal(e.target.value)}
                          />
                          <button
                            type="button"
                            className="wisma-chip-btn"
                            onClick={() => setCicilanAwal('0')}
                          >
                            DP 0
                          </button>
                          <button
                            type="button"
                            className="wisma-chip-btn"
                            onClick={() => setCicilanAwal('300000')}
                          >
                            300rb
                          </button>
                          <button
                            type="button"
                            className="wisma-chip-btn"
                            onClick={() =>
                              setCicilanAwal(
                                String(Math.round((Number(customBiaya) || selectedFasil.tarifBulanan) / 2))
                              )
                            }
                          >
                            50%
                          </button>
                        </div>
                      </div>
                    )}

                    <label className="cinema-laundry-check">
                      <input
                        type="checkbox"
                        checked={includeLaundry}
                        onChange={(e) => setIncludeLaundry(e.target.checked)}
                      />
                      <span>Layanan Laundry bulanan</span>
                    </label>

                    <button type="submit" className="wisma-btn-primary" style={{ width: '100%' }}>
                      {assignMode === 'new'
                        ? `Tambah & Tempatkan di ${selectedKamar.namaKamar}`
                        : `Tempatkan di ${selectedKamar.namaKamar}`}
                    </button>
                  </form>
                </div>
              )}
            </div>
          ) : null}
        </section>
      )}
    </div>
  );
};
