(function () {
  const $ = (id) => document.getElementById(id);
  const form = $('form-checkin');
  const input = $('kode');
  const csrf = form.elements.csrf.value;
  const bagian = ['bagian-input', 'bagian-menunggu', 'bagian-setuju', 'bagian-tolak'];
  let pemantau = null;
  let kodeAktif = '';
  let penutup = null;

  function tampil(id) {
    bagian.forEach((b) => $(b).classList.toggle('hidden', b !== id));
    $('tombol-selesai').classList.toggle('hidden', id === 'bagian-input' || id === 'bagian-menunggu');
  }

  function galat(teks) {
    const kotak = $('kotak-galat');
    kotak.textContent = teks || '';
    kotak.classList.toggle('hidden', !teks);
  }

  function terapkan(d) {
    kodeAktif = d.kode;
    document.querySelectorAll('.js-nama').forEach((el) => { el.textContent = d.nama; });
    document.querySelectorAll('.js-sesi').forEach((el) => { el.textContent = d.sesi; });
    clearTimeout(penutup);
    if (d.status === 'Disetujui') {
      clearInterval(pemantau);
      $('nomor-antrian').textContent = d.nomor;
      $('tombol-cetak').href = d.cetak;
      tampil('bagian-setuju');
      penutup = setTimeout(mulaiLagi, 120000);
    } else if (d.status === 'Ditolak') {
      clearInterval(pemantau);
      $('alasan-tolak').textContent = d.alasan || 'Silakan hubungi petugas.';
      tampil('bagian-tolak');
      penutup = setTimeout(mulaiLagi, 120000);
    } else {
      tampil('bagian-menunggu');
      clearInterval(pemantau);
      pemantau = setInterval(periksa, 3000);
    }
  }

  async function periksa() {
    try {
      const res = await (await fetch('api/checkin.php?kode=' + encodeURIComponent(kodeAktif))).json();
      if (res.success) terapkan(res.data);
    } catch (e) {
      // Jaringan sesaat terputus: coba lagi pada putaran berikutnya.
    }
  }

  async function mulaiLagi() {
    clearInterval(pemantau);
    clearTimeout(penutup);
    kodeAktif = '';
    const data = new FormData();
    data.append('csrf', csrf);
    data.append('aksi', 'reset');
    try { await fetch('api/checkin.php', { method: 'POST', body: data }); } catch (e) { /* abaikan */ }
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
})();
