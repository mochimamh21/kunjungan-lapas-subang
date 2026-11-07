(function () {
  const $ = (id) => document.getElementById(id);
  const form = $('form-checkin');
  const input = $('kode');
  const csrf = form.elements.csrf.value;
  const BAGIAN = ['bagian-input', 'bagian-menunggu', 'bagian-periksa', 'bagian-setuju', 'bagian-tolak'];
  const ALASAN = ['Dokumen identitas tidak sesuai / tidak asli', 'Foto tidak sesuai dengan orangnya', 'Kartu identitas tidak dibawa', 'WBP tidak dapat dikunjungi', 'Barang bawaan tidak sesuai ketentuan', 'Lainnya (tulis di keterangan)'];
  let loket = false;
  let loketSampai = 0;
  let kodeAktif = '';
  let pemantau = null;
  let penutup = null;
  let bagianKini = 'bagian-input';

  function el(tag, kelas, teks) {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== undefined) e.textContent = teks;
    return e;
  }

  async function kirim(data) {
    const f = new FormData();
    f.append('csrf', csrf);
    Object.keys(data).forEach((k) => f.append(k, data[k]));
    return (await fetch('api/checkin.php', { method: 'POST', body: f })).json();
  }

  async function ambil(query) {
    return (await fetch('api/checkin.php?' + query)).json();
  }

  function galat(teks) {
    const kotak = $('kotak-galat');
    kotak.textContent = teks || '';
    kotak.classList.toggle('hidden', !teks);
  }

  function tampil(id) {
    bagianKini = id;
    BAGIAN.forEach((b) => $(b).classList.toggle('hidden', b !== id));
    $('tombol-selesai').classList.toggle('hidden', id !== 'bagian-setuju' && id !== 'bagian-tolak');
    if (id === 'bagian-input') muatMenunggu();
  }

  // ---------- Mode petugas ----------
  function aturLoket(aktif, sisa) {
    loket = aktif;
    loketSampai = aktif && sisa != null ? Date.now() + sisa * 1000 : 0;
    $('bar-loket').classList.toggle('hidden', !aktif);
    $('tombol-buka-pin').classList.toggle('hidden', aktif);
    if (aktif) $('form-pin').classList.add('hidden');
    $('panel-menunggu').classList.toggle('hidden', !aktif);
    if (aktif) {
      $('sisa-loket').textContent = sisa == null ? '(login petugas)' : '';
      muatMenunggu();
    } else if (bagianKini === 'bagian-periksa') {
      mulaiLagi();
    }
  }

  async function cekStatusLoket() {
    try {
      const res = await ambil('aksi=status_loket');
      if (res.success) aturLoket(res.data.aktif, res.data.sisa);
    } catch (e) { /* jaringan sesaat terputus */ }
  }

  setInterval(() => {
    if (!loket || !loketSampai) return;
    const sisa = Math.round((loketSampai - Date.now()) / 1000);
    if (sisa <= 0) { cekStatusLoket(); return; }
    $('sisa-loket').textContent = 'berakhir dalam ' + Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0') + ' jika tidak ada aktivitas';
  }, 1000);
  setInterval(cekStatusLoket, 30000);

  $('tombol-buka-pin').addEventListener('click', () => {
    $('form-pin').classList.toggle('hidden');
    $('pin').focus();
  });

  $('form-pin').addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const g = $('galat-pin');
    g.classList.add('hidden');
    try {
      const res = await kirim({ aksi: 'pin', pin: $('pin').value });
      if (res.success) {
        $('pin').value = '';
        galat('');
        aturLoket(true, res.data.sisa);
        input.focus();
      } else {
        g.textContent = res.message;
        g.classList.remove('hidden');
      }
    } catch (e) {
      g.textContent = 'Koneksi terputus. Coba lagi.';
      g.classList.remove('hidden');
    }
  });

  $('keluar-loket').addEventListener('click', async () => {
    await kirim({ aksi: 'keluar_loket' });
    aturLoket(false);
    await mulaiLagi();
  });

  async function muatMenunggu() {
    if (!loket || bagianKini !== 'bagian-input') return;
    try {
      const res = await ambil('aksi=menunggu');
      if (!res.success) {
        if (res.data && res.data.loket === false) aturLoket(false);
        return;
      }
      $('jumlah-menunggu').textContent = res.data.length;
      const daftar = $('daftar-menunggu');
      daftar.replaceChildren();
      if (!res.data.length) daftar.appendChild(el('p', 'text-body-sm text-on-surface-variant', 'Belum ada pengunjung yang menunggu.'));
      res.data.forEach((m) => {
        const t = el('button', 'w-full flex items-center justify-between gap-3 text-left px-4 py-3 rounded-xl border border-secondary-fixed-dim bg-white hover:bg-surface-container-low');
        t.type = 'button';
        const kiri = el('span', 'min-w-0');
        kiri.append(el('span', 'block font-bold text-primary truncate', m.nama), el('span', 'block text-body-sm text-on-surface-variant', m.jumlah + ' orang • Sesi ' + m.sesi + ' • check-in ' + m.jam));
        t.append(kiri, el('span', 'shrink-0 px-3 py-1.5 rounded-lg bg-primary text-white text-label-md', 'Periksa'));
        t.addEventListener('click', () => bukaPeriksa(m.kode));
        daftar.appendChild(t);
      });
    } catch (e) { /* abaikan */ }
  }
  setInterval(muatMenunggu, 5000);

  // ---------- Pemeriksaan dokumen oleh petugas ----------
  const pilihAlasan = $('p-alasan-baku');
  ALASAN.forEach((a, i) => {
    const o = el('option', '', a);
    o.value = i === ALASAN.length - 1 ? '' : a;
    pilihAlasan.appendChild(o);
  });

  function isiGambar(imgId, tautanId, kosongId, url, pdfId, pdf) {
    $(imgId).classList.add('hidden');
    $(kosongId).classList.add('hidden');
    if (pdfId) $(pdfId).classList.add('hidden');
    if (!url) { $(kosongId).classList.remove('hidden'); return; }
    if (pdf) {
      $(pdfId).href = url;
      $(pdfId).classList.remove('hidden');
      return;
    }
    $(tautanId).href = url;
    $(imgId).src = url;
    $(imgId).classList.remove('hidden');
  }

  function render(d) {
    kodeAktif = d.kode;
    $('p-nama').textContent = d.nama;
    $('p-sub').textContent = d.hubungan + ' • ' + d.jumlah + ' orang • ' + d.layanan + (d.jam ? ' • check-in ' + d.jam : '');
    $('p-sesi').textContent = d.sesi;
    const peringatan = $('p-peringatan');
    peringatan.replaceChildren();
    d.peringatan.forEach((t) => {
      const p = el('p', 'rounded-lg bg-[#FEF2F2] text-[#991B1B] px-3 py-2 font-semibold flex gap-2');
      p.append(el('span', 'material-symbols-outlined text-[20px] shrink-0', 'warning'), el('span', 'min-w-0 break-words', t));
      peringatan.appendChild(p);
    });
    isiGambar('p-foto', 'p-foto-tautan', 'p-foto-kosong', d.foto_url);
    isiGambar('p-ktp', 'p-ktp-tautan', 'p-ktp-kosong', d.ktp_url, 'p-ktp-pdf', d.ktp_pdf);
    const data = $('p-data');
    data.replaceChildren();
    [['Identitas', d.jenis_identitas + ' ' + d.nomor_identitas], ['Alamat', d.alamat], ['WhatsApp', d.whatsapp], ['WBP', d.wbp + ' • Blok ' + d.blok], ['Kode', d.kode]].forEach(([k, v]) => {
      data.append(el('dt', 'text-on-surface-variant', k), el('dd', 'font-semibold text-primary break-words', v));
    });
    const daftar = $('p-pengikut');
    daftar.replaceChildren();
    d.pengikut.forEach((p) => {
      const li = el('li', 'flex flex-wrap items-center gap-x-2');
      li.append(el('span', 'font-semibold text-primary', p.nama), el('span', 'text-on-surface-variant', p.jenis + ' ' + p.nomor));
      if (p.url) {
        const a = el('a', 'text-primary underline', p.pdf ? 'buka berkas (PDF)' : 'lihat berkas');
        a.href = p.url;
        a.target = '_blank';
        a.rel = 'noopener';
        li.appendChild(a);
      }
      daftar.appendChild(li);
    });
    $('p-pengikut-wrap').classList.toggle('hidden', !d.pengikut.length);
    $('p-tolak-form').classList.add('hidden');
    $('p-alasan-teks').value = '';
    pilihAlasan.selectedIndex = 0;
    $('p-setujui').disabled = false;
  }

  async function bukaPeriksa(kode) {
    galat('');
    try {
      const res = await ambil('aksi=detail&kode=' + encodeURIComponent(kode));
      if (!res.success) {
        if (res.data && res.data.loket === false) aturLoket(false);
        galat(res.message);
        return;
      }
      if (res.data.status !== 'Menunggu') { terapkan(res.data); return; }
      render(res.data);
      tampil('bagian-periksa');
    } catch (e) {
      galat('Koneksi terputus. Coba lagi.');
    }
  }

  async function putuskan(data) {
    galat('');
    $('p-setujui').disabled = true;
    try {
      const res = await kirim(Object.assign({ kode: kodeAktif }, data));
      if (res.success || res.data) {
        if (!res.success) galat(res.message);
        terapkan(res.data);
      } else {
        if (res.data && res.data.loket === false) aturLoket(false);
        galat(res.message);
        $('p-setujui').disabled = false;
      }
    } catch (e) {
      galat('Koneksi terputus. Coba lagi.');
      $('p-setujui').disabled = false;
    }
  }

  $('p-setujui').addEventListener('click', () => putuskan({ aksi: 'setujui' }));
  $('p-tolak-buka').addEventListener('click', () => $('p-tolak-form').classList.toggle('hidden'));
  $('p-tolak-kirim').addEventListener('click', () => putuskan({ aksi: 'tolak', alasan_baku: pilihAlasan.value, alasan_teks: $('p-alasan-teks').value }));
  $('p-batal').addEventListener('click', () => { galat(''); input.value = ''; tampil('bagian-input'); input.focus(); });
  $('buka-kembali').addEventListener('click', async () => {
    const res = await kirim({ aksi: 'buka_kembali', kode: kodeAktif });
    if (res.success) bukaPeriksa(kodeAktif);
  });

  // ---------- Hasil check-in ----------
  function terapkan(d) {
    kodeAktif = d.kode;
    document.querySelectorAll('.js-nama').forEach((e) => { e.textContent = d.nama; });
    document.querySelectorAll('.js-sesi').forEach((e) => { e.textContent = d.sesi; });
    clearTimeout(penutup);
    clearInterval(pemantau);
    if (d.status === 'Disetujui') {
      $('nomor-antrian').textContent = d.nomor;
      const cetak = $('tombol-cetak');
      cetak.href = d.cetak;
      cetak.target = d.loket ? '_blank' : '_self';
      tampil('bagian-setuju');
      penutup = setTimeout(mulaiLagi, 120000);
    } else if (d.status === 'Ditolak') {
      $('alasan-tolak').textContent = d.alasan || 'Silakan hubungi petugas.';
      $('catatan-tolak').classList.toggle('hidden', d.loket);
      $('buka-kembali').classList.toggle('hidden', !d.loket);
      tampil('bagian-tolak');
      penutup = setTimeout(mulaiLagi, 120000);
    } else if (d.loket) {
      bukaPeriksa(d.kode);
    } else {
      tampil('bagian-menunggu');
      pemantau = setInterval(periksaStatus, 3000);
    }
  }

  async function periksaStatus() {
    try {
      const res = await ambil('kode=' + encodeURIComponent(kodeAktif));
      if (res.success) terapkan(res.data);
    } catch (e) { /* jaringan sesaat terputus */ }
  }

  async function mulaiLagi() {
    clearInterval(pemantau);
    clearTimeout(penutup);
    kodeAktif = '';
    try { await kirim({ aksi: 'reset' }); } catch (e) { /* abaikan */ }
    galat('');
    input.value = '';
    tampil('bagian-input');
    input.focus();
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    galat('');
    if (!input.value.trim()) return galat('Ketik kode booking terlebih dahulu.');
    const tombol = $('tombol-checkin');
    tombol.disabled = true;
    try {
      const res = await (await fetch('api/checkin.php', { method: 'POST', body: new FormData(form) })).json();
      if (res.success) terapkan(res.data);
      else galat(res.message);
    } catch (e) {
      galat('Koneksi terputus. Periksa jaringan lalu coba lagi.');
    }
    tombol.disabled = false;
  });

  input.addEventListener('input', () => { input.value = input.value.toUpperCase(); });
  $('tombol-selesai').addEventListener('click', mulaiLagi);
  cekStatusLoket();
})();
