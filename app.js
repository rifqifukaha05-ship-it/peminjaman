document.addEventListener('DOMContentLoaded', () => {

  // 1. Pencarian langsung di tabel rekap
  const cari = document.getElementById('cari');
  if (cari) {
    cari.addEventListener('input', () => {
      const q = cari.value.toLowerCase();
      document.querySelectorAll('#tabel tbody tr').forEach(tr => {
        tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // 2. Konfirmasi aksi (form dengan data-confirm)
  document.querySelectorAll('form[data-confirm]').forEach(f => {
    f.addEventListener('submit', e => {
      if (!confirm(f.dataset.confirm)) e.preventDefault();
    });
  });

  // 2b. Input foto: cek ukuran + pratinjau
  document.querySelectorAll('input[type=file]').forEach(inp => {
    inp.addEventListener('change', () => {
      const file = inp.files[0];
      const box = inp.dataset.preview ? document.querySelector(inp.dataset.preview) : null;
      if (box) box.innerHTML = '';
      if (!file) return;
      const max = (parseFloat(inp.dataset.maxmb) || 3) * 1024 * 1024;
      if (file.size > max) {
        alert('Ukuran foto maksimal ' + (max / 1048576) + ' MB.');
        inp.value = ''; return;
      }
      if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
        alert('Format foto harus JPG, PNG, atau WEBP.');
        inp.value = ''; return;
      }
      if (box) {
        const img = document.createElement('img');
        img.src = URL.createObjectURL(file);
        box.appendChild(img);
      }
    });
  });

  // 2c. Klik foto untuk memperbesar
  document.addEventListener('click', e => {
    const t = e.target;
    if (t.tagName === 'IMG' && t.classList.contains('zoom')) {
      const box = document.createElement('div');
      box.className = 'lightbox';
      box.innerHTML = '<img src="' + t.src + '" alt="">';
      box.addEventListener('click', () => box.remove());
      document.addEventListener('keydown', function esc(ev) {
        if (ev.key === 'Escape') { box.remove(); document.removeEventListener('keydown', esc); }
      });
      document.body.appendChild(box);
    }
  });

  // 2d. Dialog edit (admin): tombol [data-open] mengisi form dari data-values
  document.querySelectorAll('[data-open]').forEach(btn => {
    btn.addEventListener('click', () => {
      const dlg = document.getElementById(btn.dataset.open);
      if (!dlg) return;
      const f = dlg.querySelector('form');
      f.reset();
      let vals = {};
      try { vals = JSON.parse(btn.dataset.values || '{}'); } catch (_) {}
      Object.entries(vals).forEach(([k, v]) => { if (f.elements[k]) f.elements[k].value = v ?? ''; });
      if (f.elements.jumlah) f.elements.jumlah.readOnly = btn.dataset.locked === '1';
      dlg.showModal();
    });
  });
  document.querySelectorAll('dialog.modal').forEach(dlg => {
    dlg.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => dlg.close()));
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  });

  // 3. Validasi form peminjaman
  const form = document.getElementById('form-pinjam');
  if (form) {
    const alat = document.getElementById('alat_id');
    const jumlah = document.getElementById('jumlah');
    const pinjam = document.getElementById('tgl_pinjam');
    const batas = document.getElementById('batas_kembali');
    const pesan = document.getElementById('pesan');

    // Jam mengikuti waktu server (WIB) dan terus berjalan, bukan jam perangkat.
    // Nilai "WIB" dibaca lewat getter UTC supaya tidak terpengaruh zona waktu perangkat.
    const off = +(form.dataset.ts || Date.now()) - Date.now();
    const wibNow = () => Date.now() + off + 7 * 36e5;
    const fmt = ms => new Date(ms).toISOString().slice(0, 16);   // YYYY-MM-DDTHH:MM
    const parse = v => Date.parse(v + ':00Z');
    let autoPinjam = true, autoBatas = true, dur = 7 * 864e5;     // default batas: 7 hari
    const info = document.getElementById('auto-info');
    const setVal = (el, v) => { if (el.value !== v) el.value = v; };

    const sync = () => {
      const now = wibNow();
      if (autoPinjam) setVal(pinjam, fmt(now));
      if (autoBatas) setVal(batas, fmt((autoPinjam ? now : (parse(pinjam.value) || now)) + dur));
      batas.min = pinjam.value;
      if (info) {
        const jam = new Date(now).toISOString().slice(11, 19);
        const mode = autoPinjam && autoBatas ? 'Waktu pinjam dan batas kembali berjalan otomatis mengikuti jam sekarang.'
                   : 'Sebagian waktu diatur manual.';
        info.textContent = 'Sekarang ' + jam + ' WIB. ' + mode;
      }
    };
    // Edit manual mengunci kolom itu; "Ikuti jam sekarang" mengembalikannya berjalan.
    ['input', 'change'].forEach(ev => {
      pinjam.addEventListener(ev, () => { autoPinjam = false; sync(); });
      batas.addEventListener(ev, () => { autoBatas = false; sync(); });
    });
    const reset = document.getElementById('auto-reset');
    if (reset) reset.addEventListener('click', () => { autoPinjam = autoBatas = true; sync(); });
    sync(); setInterval(sync, 1000);

    const pv = document.getElementById('alat-preview');
    alat.addEventListener('change', () => {
      const o = alat.selectedOptions[0];
      const stok = o?.dataset.stok;
      if (stok) { jumlah.max = stok; if (+jumlah.value > +stok) jumlah.value = stok; }
      if (pv) { // pratinjau foto alat yang dipilih
        const media = pv.querySelector('.pv-media');
        const empty = document.getElementById('pv-empty').innerHTML;
        if (!o || !o.value) {
          media.innerHTML = empty;
          pv.querySelector('.pv-nama').textContent = 'Belum ada alat dipilih';
          pv.querySelector('.pv-stok').textContent = '';
        } else {
          media.innerHTML = o.dataset.foto ? '<img class="thumb big zoom" alt="">' : empty;
          if (o.dataset.foto) media.querySelector('img').src = o.dataset.foto;
          pv.querySelector('.pv-nama').textContent = o.dataset.nama;
          pv.querySelector('.pv-stok').textContent = 'Tersedia ' + o.dataset.stok + ' unit';
        }
      }
    });
    // Atur cepat batas kembali: durasi dihitung dari waktu pinjam (yang ikut berjalan)
    document.querySelectorAll('[data-add-hours]').forEach(b => b.addEventListener('click', () => {
      dur = (+b.dataset.addHours) * 36e5; autoBatas = true; sync();
    }));
    alat.dispatchEvent(new Event('change')); // untuk alat yang sudah terpilih dari katalog

    form.addEventListener('submit', e => {
      let msg = '';
      form.querySelectorAll('input,select').forEach(el => el.classList.remove('invalid'));
      form.querySelectorAll('[required]').forEach(el => {
        if (!el.value.trim() && !msg) { msg = 'Semua kolom wajib diisi.'; }
        if (!el.value.trim()) el.classList.add('invalid');
      });
      if (!msg && +jumlah.value > +(jumlah.max || Infinity)) {
        msg = 'Jumlah melebihi stok tersedia (' + jumlah.max + ').'; jumlah.classList.add('invalid');
      }
      if (!msg && batas.value <= pinjam.value) {
        msg = 'Batas kembali harus setelah waktu pinjam.'; batas.classList.add('invalid');
      } else if (!msg && batas.value <= fmt(wibNow())) {
        msg = 'Batas kembali harus di masa depan.'; batas.classList.add('invalid');
      }
      pesan.textContent = msg;
      if (msg) e.preventDefault();
    });
  }

  // 3b. Validasi form daftar
  const reg = document.getElementById('form-register');
  if (reg) {
    reg.addEventListener('submit', e => {
      const pw = reg.password.value, pw2 = reg.password2.value;
      const pesan = document.getElementById('pesan');
      let msg = '';
      if (pw.length < 6) msg = 'Password minimal 6 karakter.';
      else if (pw !== pw2) msg = 'Konfirmasi password tidak sama.';
      pesan.textContent = msg;
      if (msg) e.preventDefault();
    });
  }

  // 3c. Jam berjalan (mengikuti waktu server, zona WIB)
  const jam = document.getElementById('jam-sekarang');
  if (jam) {
    const off = +jam.dataset.ts - Date.now();
    const tick = () => {
      jam.textContent = new Date(Date.now() + off)
        .toLocaleString('sv-SE', { timeZone: 'Asia/Jakarta' }).replace(/-/g, '/');
    };
    tick(); setInterval(tick, 1000);
  }

  // 3d. Jam di kepala halaman (zona WIB, mengikuti waktu server)
  document.querySelectorAll('[data-live]').forEach(el => {
    const off = +el.dataset.ts - Date.now();
    const tick = () => {
      el.textContent = new Date(Date.now() + off).toLocaleString('id-ID', {
        timeZone: 'Asia/Jakarta', weekday: 'long', day: 'numeric', month: 'long',
        year: 'numeric', hour: '2-digit', minute: '2-digit', hour12: false
      }).replace(/(\d{2})\.(\d{2})$/, '$1:$2') + ' WIB';
    };
    tick(); setInterval(tick, 15000);
  });

  // 4. Notifikasi hilang otomatis (kecuali peringatan)
  document.querySelectorAll('.flash.ok').forEach(f => {
    setTimeout(() => { f.style.opacity = 0; setTimeout(() => f.remove(), 500); }, 3500);
  });
});
