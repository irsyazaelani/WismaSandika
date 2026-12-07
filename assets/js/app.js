document.addEventListener('DOMContentLoaded', () => {

  const splash = document.getElementById('ws-splash');
  if (splash) {
    const reloadOnly = splash.getAttribute('data-splash-on-reload') === '1';
    const navEntry = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
    const isReload = navEntry
      ? navEntry.type === 'reload'
      : (performance.navigation && performance.navigation.type === 1);

    if (reloadOnly && !isReload) {
      splash.remove();
    } else {
      splash.style.display = 'flex';
      const fill = document.getElementById('ws-splash-fill');
      const bar = splash.querySelector('[role="progressbar"]');
      const start = performance.now();
      const LOAD_DURATION = 2000;
      const AUTO_CONTINUE = 2350;
      let dismissed = false;

      const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        splash.style.transition = 'opacity 0.45s cubic-bezier(0.32, 0, 0.2, 1)';
        splash.style.opacity = '0';
        splash.style.pointerEvents = 'none';
        setTimeout(() => {
          splash.remove();
        }, 460);
      };

      const tick = (now) => {
        if (dismissed) return;
        const elapsed = Math.min(1, (now - start) / LOAD_DURATION);
        const eased = 1 - Math.pow(1 - elapsed, 3);
        if (fill) fill.style.transform = `scaleX(${eased})`;
        if (bar) bar.setAttribute('aria-valuenow', String(Math.round(eased * 100)));
        if (elapsed < 1) {
          requestAnimationFrame(tick);
        }
      };
      requestAnimationFrame(tick);
      setTimeout(dismiss, AUTO_CONTINUE);

      splash.addEventListener('click', dismiss);
      splash.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') dismiss();
      });
    }
  }

  const toast = document.getElementById('ws-toast');
  if (toast) {
    setTimeout(() => {
      toast.style.transition = 'opacity 0.25s ease';
      toast.style.opacity = '0';
      setTimeout(() => toast.remove(), 260);
    }, 2800);
  }

  const pwdInput = document.getElementById('login-password');
  const eyeBtn = document.getElementById('login-eye-btn');
  const eyeShow = document.getElementById('login-eye-show');
  const eyeHide = document.getElementById('login-eye-hide');
  if (pwdInput && eyeBtn) {
    eyeBtn.addEventListener('click', () => {
      const showing = pwdInput.type === 'text';
      pwdInput.type = showing ? 'password' : 'text';
      if (eyeShow) eyeShow.style.display = showing ? 'block' : 'none';
      if (eyeHide) eyeHide.style.display = showing ? 'none' : 'block';
    });
  }

  const rememberCb = document.getElementById('login-remember-cb');
  const rememberSwitch = document.getElementById('login-remember-switch');
  if (rememberCb && rememberSwitch) {
    rememberCb.addEventListener('change', () => {
      rememberSwitch.classList.toggle('is-checked', rememberCb.checked);
    });
  }

  document.querySelectorAll('[data-modal-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetId = btn.getAttribute('data-modal-open');
      const modal = targetId ? document.getElementById(targetId) : null;
      if (modal) modal.style.display = 'flex';
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const modal = btn.closest('.login-modal-backdrop, .ws-modal-backdrop');
      if (modal) modal.style.display = 'none';
    });
  });

  document.querySelectorAll('.login-modal-backdrop, .ws-modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.style.display = 'none';
    });
  });

  const notifTrigger = document.getElementById('ws-notif-trigger');
  const notifMenu = document.getElementById('ws-notif-menu');
  const notifClose = document.getElementById('ws-notif-close');
  if (notifTrigger && notifMenu) {
    notifTrigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const open = notifMenu.style.display === 'block';
      notifMenu.style.display = open ? 'none' : 'block';
    });
    if (notifClose) {
      notifClose.addEventListener('click', () => {
        notifMenu.style.display = 'none';
      });
    }
    document.addEventListener('click', (e) => {
      if (!notifMenu.contains(e.target) && e.target !== notifTrigger) {
        notifMenu.style.display = 'none';
      }
    });
  }

  const searchInput = document.getElementById('ws-search-input');
  const searchDropdown = document.getElementById('ws-search-dropdown');
  const searchClear = document.getElementById('ws-search-clear');
  const roomsData = Array.isArray(window.WS_SEARCH_ROOMS) ? window.WS_SEARCH_ROOMS : [];

  if (searchInput && searchDropdown) {
    const renderSearch = () => {
      const q = searchInput.value.trim().toLowerCase();
      if (searchClear) searchClear.style.display = q ? 'block' : 'none';
      if (!q) {
        searchDropdown.style.display = 'none';
        searchDropdown.innerHTML = '';
        return;
      }
      const matches = roomsData
        .filter((r) => {
          return (
            (r.nama_kamar && r.nama_kamar.toLowerCase().includes(q)) ||
            (r.jenis_kamar && r.jenis_kamar.toLowerCase().includes(q)) ||
            (r.nama_penghuni && r.nama_penghuni.toLowerCase().includes(q))
          );
        })
        .slice(0, 6);

      if (matches.length === 0) {
        searchDropdown.style.display = 'block';
        searchDropdown.innerHTML = '<div class="px-3 py-2 text-[12.5px] text-[var(--muted-foreground)]">Tidak ada kamar atau penghuni cocok</div>';
        return;
      }

      searchDropdown.innerHTML = matches
        .map((k) => {
          const occ = k.nama_penghuni ? k.nama_penghuni : 'Kosong';
          const pillCls = k.nama_penghuni
            ? 'bg-[var(--muted)] text-[var(--muted-foreground)]'
            : 'bg-[var(--fy-mark-bg)] text-[var(--fy-strong)]';
          const pillTxt = k.nama_penghuni ? 'Terisi' : 'Kosong';
          const href = (window.WS_KAMAR_URL || 'kamar/index.php') + '?kamar_id=' + encodeURIComponent(k.kamar_id);
          return `
            <a href="${href}" class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-xl border-0 bg-transparent px-3 py-2 text-left transition-colors hover:bg-[var(--muted)]">
              <div class="min-w-0">
                <div class="truncate text-[13px] font-semibold text-[var(--foreground)]">${k.nama_kamar}</div>
                <div class="truncate text-[11.5px] text-[var(--muted-foreground)]">${k.jenis_kamar} · ${occ}</div>
              </div>
              <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-[3px] text-[11px] font-semibold ${pillCls}">${pillTxt}</span>
            </a>
          `;
        })
        .join('');
      searchDropdown.style.display = 'block';
    };

    searchInput.addEventListener('input', renderSearch);
    if (searchClear) {
      searchClear.addEventListener('click', () => {
        searchInput.value = '';
        renderSearch();
        searchInput.focus();
      });
    }
    document.addEventListener('click', (e) => {
      if (!searchDropdown.contains(e.target) && e.target !== searchInput) {
        searchDropdown.style.display = 'none';
      }
    });
  }

  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k' && searchInput) {
      e.preventDefault();
      searchInput.focus();
    }
    if (e.key === 'Escape') {
      if (notifMenu) notifMenu.style.display = 'none';
      if (searchDropdown) searchDropdown.style.display = 'none';
      document.querySelectorAll('.login-modal-backdrop, .ws-modal-backdrop').forEach((m) => {
        m.style.display = 'none';
      });
    }
  });

  const addKamarBackdrop = document.getElementById('ws-add-kamar-modal');
  const ubahGedungEl = document.getElementById('ws-ubah-gedung');
  const ubahKamarEl = document.getElementById('ws-ubah-kamar');
  const ubahFasilEl = document.getElementById('ws-ubah-fasil');

  const syncUbahFasil = () => {
    if (!ubahKamarEl || !ubahFasilEl) return;
    const selOpt = ubahKamarEl.options[ubahKamarEl.selectedIndex];
    const fasilId = selOpt ? selOpt.getAttribute('data-fasil') : '';
    if (fasilId) ubahFasilEl.value = fasilId;
  };

  const renderUbahKamarOptions = (preferKamarId = null) => {
    if (!ubahGedungEl || !ubahKamarEl) return;
    const gedungId = Number(ubahGedungEl.value || 1);
    const list = roomsData.filter((r) => Number(r.bangunan_id) === gedungId);
    ubahKamarEl.innerHTML = '';
    list.forEach((r) => {
      const opt = document.createElement('option');
      opt.value = String(r.kamar_id);
      opt.setAttribute('data-bangunan', String(r.bangunan_id));
      opt.setAttribute('data-fasil', String(r.fasil_kamar_id || 1));
      const occ = r.nama_penghuni ? r.nama_penghuni : 'Kosong';
      opt.textContent = `${r.nama_kamar} · ${r.jenis_kamar} (${occ})`;
      if (preferKamarId && Number(r.kamar_id) === Number(preferKamarId)) {
        opt.selected = true;
      }
      ubahKamarEl.appendChild(opt);
    });
    syncUbahFasil();
  };

  if (ubahGedungEl && ubahKamarEl) {
    ubahGedungEl.addEventListener('change', () => renderUbahKamarOptions());
    ubahKamarEl.addEventListener('change', syncUbahFasil);
  }

  document.querySelectorAll('[data-open-add-kamar]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (ubahGedungEl && ubahKamarEl && roomsData.length > 0) {
        const params = new URLSearchParams(window.location.search);
        const urlKamarId = Number(params.get('kamar_id') || 0);
        const urlGedungId = Number(params.get('gedung') || 0);
        const activeRoom = urlKamarId > 0 ? roomsData.find((r) => Number(r.kamar_id) === urlKamarId) : null;
        if (activeRoom) {
          ubahGedungEl.value = String(activeRoom.bangunan_id);
          renderUbahKamarOptions(activeRoom.kamar_id);
        } else {
          if (urlGedungId > 0) ubahGedungEl.value = String(urlGedungId);
          renderUbahKamarOptions();
        }
      }
      if (addKamarBackdrop) addKamarBackdrop.style.display = 'grid';
    });
  });

  const assignRadios = document.querySelectorAll('[data-assign-tab]');
  const assignModeInput = document.getElementById('ws-assign-mode');
  const assignNewBox = document.getElementById('ws-assign-new-box');
  const assignOldBox = document.getElementById('ws-assign-existing-box');
  const assignSubmitBtn = document.getElementById('ws-assign-submit-btn');
  const newNameField = document.getElementById('new-resident-name');

  if (assignRadios.length > 0 && assignModeInput) {
    assignRadios.forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = btn.getAttribute('data-assign-tab');
        assignModeInput.value = mode;
        assignRadios.forEach((b) => b.classList.toggle('is-active', b === btn));
        if (assignNewBox) assignNewBox.style.display = mode === 'new' ? 'grid' : 'none';
        if (assignOldBox) assignOldBox.style.display = mode === 'existing' ? 'block' : 'none';
        if (newNameField) newNameField.required = mode === 'new';
        if (assignSubmitBtn) {
          const roomLabel = assignSubmitBtn.getAttribute('data-room-name') || 'Kamar';
          assignSubmitBtn.textContent =
            mode === 'new'
              ? `Tambah & Tempatkan di ${roomLabel}`
              : `Tempatkan di ${roomLabel}`;
        }
      });
    });
  }

  const durasiSelect = document.getElementById('book-durasi');
  const bayarSelect = document.getElementById('book-bayar');
  const cicilanWrap = document.getElementById('ws-cicilan-awal-wrap');
  const cicilanInput = document.getElementById('book-cicilan-awal');
  const totalBiayaInput = document.getElementById('book-total-biaya');
  if (durasiSelect && totalBiayaInput) {
    const syncDurasiTarif = () => {
      const base = Number(totalBiayaInput.getAttribute('data-tarif') || 1000000);
      const val = durasiSelect.value;
      const months = val === '1 Tahun' ? 12 : (val === '6 Bulan' ? 6 : (val === '3 Bulan' ? 3 : 1));
      const total = base * months;
      totalBiayaInput.value = String(total);
      if (cicilanInput) {
        cicilanInput.value = String(months === 1 ? Math.round(base / 2) : base);
      }
    };
    durasiSelect.addEventListener('change', syncDurasiTarif);
  }
  if (bayarSelect && cicilanWrap) {
    const syncBayar = () => {
      cicilanWrap.style.display = bayarSelect.value === 'Cicilan' ? 'block' : 'none';
    };
    bayarSelect.addEventListener('change', syncBayar);
    syncBayar();
  }
  document.querySelectorAll('[data-dp-preset]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!cicilanInput) return;
      const preset = btn.getAttribute('data-dp-preset');
      if (preset === 'half') {
        const total = Number(totalBiayaInput?.value || 1000000);
        cicilanInput.value = String(Math.round(total / 2));
      } else {
        cicilanInput.value = preset;
      }
    });
  });
});
