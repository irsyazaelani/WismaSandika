import React, { useState } from 'react';
import { motion } from 'motion/react';
import { useApp } from '../state/appContext';
import { EyeIcon, EyeOffIcon, PeopleIcon } from './Icons';

const LOGIN_EASE: [number, number, number, number] = [0.22, 1, 0.36, 1];

export const LoginPage: React.FC = () => {
  const {
    state,
    signIn,
    signUp,
    signInWithAccount,
    showToast,
    reopenSplash,
  } = useApp();

  const [mode, setMode] = useState<'signin' | 'signup'>('signin');
  const [fullName, setFullName] = useState('');
  const [noHp, setNoHp] = useState('');
  const [noOrtu, setNoOrtu] = useState('');
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [rememberMe, setRememberMe] = useState(state.rememberMe);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const [showAccountModal, setShowAccountModal] = useState(false);
  const [showForgotModal, setShowForgotModal] = useState(false);
  const [resetEmail, setResetEmail] = useState('');

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    setErrorMsg(null);
    if (mode === 'signin') {
      const res = signIn(identifier, password, rememberMe);
      if (!res.ok) setErrorMsg(res.error ?? 'Gagal masuk ke akun.');
    } else {
      const res = signUp(fullName, noHp, noOrtu, password);
      if (!res.ok) setErrorMsg(res.error ?? 'Gagal mendaftarkan akun.');
    }
  };

  const handleForgotSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!resetEmail.trim()) return;
    showToast(
      `Hubungi pengelola (Bu Novi: ${state.pengelola[0]?.noTelfon ?? '081210000001'}) untuk bantuan kata sandi.`
    );
    setShowForgotModal(false);
    setResetEmail('');
  };

  return (
    <div className="login-shell">
      <div className="login-hero-pane" aria-hidden="true">
        <motion.img
          src="/assets/login-hero.jpg"
          alt="Kost Wisma Sandika Dramaga Bogor"
          className="login-hero-img"
          initial={{ scale: 1.045, opacity: 0.85 }}
          animate={{ scale: state.showSplash ? 1.045 : 1, opacity: state.showSplash ? 0.85 : 1 }}
          transition={{ duration: 0.8, ease: LOGIN_EASE }}
        />
        <motion.div
          className="login-hero-credit"
          initial={{ opacity: 0, y: 6 }}
          animate={{ opacity: state.showSplash ? 0 : 1, y: state.showSplash ? 6 : 0 }}
          transition={{ duration: 0.5, delay: 0.18, ease: LOGIN_EASE }}
        >
          Kost Wisma Sandika · Dramaga, Bogor
        </motion.div>
      </div>

      <main className="login-form-pane">
        <motion.div
          className="login-panel-inner"
          initial={{ opacity: 0, y: 20 }}
          animate={{ opacity: state.showSplash ? 0 : 1, y: state.showSplash ? 20 : 0 }}
          transition={{ duration: 0.55, delay: 0.1, ease: LOGIN_EASE }}
        >
          <div className="login-brand-row login-brand-desktop-top">
            <span className="login-brand-wordmark">Wisma Sandika</span>
          </div>

          <h1 className="login-heading">
            {mode === 'signin' ? 'Masuk ke Portal Kost' : 'Daftar Penghuni Baru'}
          </h1>

          <form className="login-form" onSubmit={handleSubmit} noValidate>
            {mode === 'signup' ? (
              <>
                <div className="login-field-group">
                  <label className="login-field-label" htmlFor="login-fullname">
                    Nama Lengkap
                  </label>
                  <div className="login-input-wrap">
                    <input
                      id="login-fullname"
                      type="text"
                      className="login-input"
                      placeholder="Masukkan nama lengkap"
                      value={fullName}
                      onChange={(e) => setFullName(e.target.value)}
                    />
                  </div>
                </div>
                <div className="login-field-group">
                  <label className="login-field-label" htmlFor="login-hp">
                    Nomor HP Aktif
                  </label>
                  <div className="login-input-wrap">
                    <input
                      id="login-hp"
                      type="text"
                      className="login-input"
                      placeholder="Contoh: 0821000008"
                      value={noHp}
                      onChange={(e) => setNoHp(e.target.value)}
                    />
                  </div>
                </div>
                <div className="login-field-group">
                  <label className="login-field-label" htmlFor="login-ortu">
                    Nomor HP Orang Tua / Wali
                  </label>
                  <div className="login-input-wrap">
                    <input
                      id="login-ortu"
                      type="text"
                      className="login-input"
                      placeholder="Contoh: 0811000008"
                      value={noOrtu}
                      onChange={(e) => setNoOrtu(e.target.value)}
                    />
                  </div>
                </div>
              </>
            ) : (
              <div className="login-field-group">
                <label className="login-field-label" htmlFor="login-identifier">
                  Nama, Email, atau Nomor HP
                </label>
                <div className="login-input-wrap">
                  <input
                    id="login-identifier"
                    type="text"
                    className="login-input"
                    placeholder="Nama penghuni, email, atau nomor HP"
                    value={identifier}
                    onChange={(e) => setIdentifier(e.target.value)}
                    autoComplete="username"
                  />
                </div>
              </div>
            )}

            <div className="login-field-group">
              <label className="login-field-label" htmlFor="login-password">
                Kata Sandi
              </label>
              <div className="login-input-wrap">
                <input
                  id="login-password"
                  type={showPassword ? 'text' : 'password'}
                  className="login-input has-icon-right"
                  placeholder="Masukkan kata sandi"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  autoComplete={mode === 'signin' ? 'current-password' : 'new-password'}
                />
                <button
                  type="button"
                  className="login-eye-btn"
                  onClick={() => setShowPassword((prev) => !prev)}
                  aria-label={showPassword ? 'Sembunyikan sandi' : 'Lihat sandi'}
                >
                  {showPassword ? (
                    <EyeOffIcon className="login-eye-icon" />
                  ) : (
                    <EyeIcon className="login-eye-icon" />
                  )}
                </button>
              </div>
            </div>

            <div className="login-options-row">
              <label className="login-remember-label">
                <input
                  type="checkbox"
                  checked={rememberMe}
                  onChange={(e) => setRememberMe(e.target.checked)}
                  style={{ position: 'absolute', opacity: 0, pointerEvents: 'none' }}
                />
                <span
                  className={`login-switch ${rememberMe ? 'is-checked' : ''}`}
                  aria-hidden="true"
                >
                  <span className="login-switch-thumb" />
                </span>
                <span>Ingat saya</span>
              </label>

              <button
                type="button"
                className="login-link-btn"
                onClick={() => setShowForgotModal(true)}
              >
                Lupa kata sandi?
              </button>
            </div>

            {errorMsg && (
              <div className="login-error-box" role="alert">
                {errorMsg}
              </div>
            )}

            <button type="submit" className="login-primary-btn">
              {mode === 'signin' ? 'Masuk' : 'Daftar & Pilih Kamar'}
            </button>
          </form>

          <div className="login-divider" />

          <button
            type="button"
            className="login-google-btn"
            onClick={() => setShowAccountModal(true)}
          >
            <PeopleIcon className="login-google-icon" />
            <span>Pilih Akun Penghuni / Pengelola</span>
          </button>

          <div className="login-switch-auth-row">
            <span>
              {mode === 'signin'
                ? 'Calon penghuni baru atau belum punya kamar?'
                : 'Sudah memiliki akun penghuni?'}
            </span>
            <button
              type="button"
              className="login-link-btn"
              onClick={() => {
                setMode((prev) => (prev === 'signin' ? 'signup' : 'signin'));
                setErrorMsg(null);
              }}
            >
              {mode === 'signin' ? 'Daftar sekarang' : 'Masuk'}
            </button>
          </div>

          <div className="login-brand-mobile-center">
            <span className="login-brand-wordmark">Wisma Sandika</span>
          </div>
        </motion.div>

        <footer className="login-footer">
          <span>Wisma Sandika · Dramaga, Bogor</span>
          <button type="button" className="login-link-btn" onClick={reopenSplash}>
            Halaman Awal
          </button>
        </footer>
      </main>

      {showAccountModal && (
        <div
          className="login-modal-backdrop"
          role="dialog"
          aria-modal="true"
          aria-label="Pilih Akun Wisma Sandika"
          onClick={() => setShowAccountModal(false)}
        >
          <div
            className="login-modal-card"
            style={{ maxHeight: '84vh', overflowY: 'auto' }}
            onClick={(e) => e.stopPropagation()}
          >
            <div className="login-modal-head">
              <h2 className="login-modal-title">Pilih Akun Portal</h2>
              <button
                type="button"
                className="login-modal-close"
                onClick={() => setShowAccountModal(false)}
                aria-label="Tutup"
              >
                ×
              </button>
            </div>
            <p className="login-modal-sub">
              Masuk sebagai pengelola kost atau salah satu penghuni terdaftar:
            </p>
            <div className="google-account-list">
              {state.pengelola.map((pg) => (
                <button
                  key={`pg-${pg.pengelolaId}`}
                  type="button"
                  className="google-account-row"
                  onClick={() => {
                    signInWithAccount({ kind: 'pengelola', pengelolaId: pg.pengelolaId });
                    setShowAccountModal(false);
                  }}
                >
                  <div>
                    <div className="google-account-name">{pg.nama} · Admin Kost</div>
                    <div className="google-account-email">
                      Akses penuh kelola kamar, penghuni &amp; pembayaran
                    </div>
                  </div>
                </button>
              ))}
              {state.penghuni.map((p) => {
                const sewa = state.penyewaan.find((s) => s.penghuniId === p.penghuniId);
                const km = state.kamar.find((k) => k.kamarId === sewa?.kamarId);
                return (
                  <button
                    key={p.penghuniId}
                    type="button"
                    className="google-account-row"
                    onClick={() => {
                      signInWithAccount({ kind: 'penghuni', penghuniId: p.penghuniId });
                      setShowAccountModal(false);
                    }}
                  >
                    <div>
                      <div className="google-account-name">
                        {p.nama} ({p.asalKota})
                      </div>
                      <div className="google-account-email">
                        {km ? `${km.namaKamar} · Kamar Pribadi` : 'Belum ada kamar'} · {p.noTelfon}
                      </div>
                    </div>
                  </button>
                );
              })}
            </div>
          </div>
        </div>
      )}

      {showForgotModal && (
        <div
          className="login-modal-backdrop"
          role="dialog"
          aria-modal="true"
          aria-label="Lupa Kata Sandi"
          onClick={() => setShowForgotModal(false)}
        >
          <div className="login-modal-card" onClick={(e) => e.stopPropagation()}>
            <div className="login-modal-head">
              <h2 className="login-modal-title">Pemulihan Kata Sandi</h2>
              <button
                type="button"
                className="login-modal-close"
                onClick={() => setShowForgotModal(false)}
                aria-label="Tutup"
              >
                ×
              </button>
            </div>
            <p className="login-modal-sub">
              Masukkan nama atau nomor HP Anda untuk meminta reset kata sandi kepada Bu Novi.
            </p>
            <form onSubmit={handleForgotSubmit}>
              <input
                type="text"
                className="login-input"
                placeholder="Nama atau No. HP"
                value={resetEmail}
                onChange={(e) => setResetEmail(e.target.value)}
                required
              />
              <button type="submit" className="login-primary-btn" style={{ marginTop: 14 }}>
                Kirim Permintaan
              </button>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};
