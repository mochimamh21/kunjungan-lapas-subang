(function () {
  const form = document.getElementById('form-daftar');
  const $ = (id) => document.getElementById(id);
  const MAKS = window.MAKS_ROMBONGAN || 5;
  let kalenderData = [];
  let tanggalTerpilih = null;

  // Popup pemberitahuan; $dokumen = daftar {url} dokumen pendukung yang dapat dibuka pengunjung.
  function bukaModal(pesan, dokumen) {
    $('modal-wbp-pesan').textContent = pesan;
    const area = $('modal-wbp-dokumen');
    area.replaceChildren();
    (dokumen || []).forEach((d, i, semua) => {
      const a = document.createElement('a');
      a.href = d.url;
      a.target = '_blank';
      a.rel = 'noopener';
      a.className = 'flex-1 min-w-[120px] h-11 rounded-lg border-2 border-primary text-primary font-bold inline-flex items-center justify-center gap-1';
      const ikon = document.createElement('span');
      ikon.className = 'material-symbols-outlined text-[18px]';
      ikon.textContent = 'description';
      a.append(ikon, document.createTextNode(semua.length > 1 ? 'Dokumen ' + (i + 1) : 'Lihat Dokumen'));
      area.appendChild(a);
    });
    $('modal-wbp').classList.remove('hidden');
  }

  // ---------- Rombongan ----------
  const daftarPengikut = $('daftar-pengikut');

  function jumlahRombongan() {
    return 1 + daftarPengikut.querySelectorAll('.pengikut').length;
  }

  function perbaruiRombongan() {
    const jumlah = jumlahRombongan();
    daftarPengikut.querySelectorAll('.pengikut').forEach((el, i) => {
      el.querySelector('.nomor-pengikut').textContent = i + 2;
    });
    $('jumlah-rombongan').textContent = jumlah + ' dari ' + MAKS + ' orang';
    $('pengikut-kosong').classList.toggle('hidden', jumlah > 1);
    $('tambah-pengikut').classList.toggle('hidden', jumlah >= MAKS);
    if (tanggalTerpilih) tampilkanSesi(tanggalTerpilih);
  }

  $('tambah-pengikut').addEventListener('click', () => {
    if (jumlahRombongan() >= MAKS) return;
    daftarPengikut.appendChild($('template-pengikut').content.cloneNode(true));
    perbaruiRombongan();
  });

  daftarPengikut.addEventListener('click', (ev) => {
    const tombol = ev.target.closest('.hapus-pengikut');
    if (!tombol) return;
    tombol.closest('.pengikut').remove();
    perbaruiRombongan();
  });

  // ---------- Pencarian WBP ----------
  const inputNama = $('cari_nama_wbp');
  const inputBin = $('cari_bin_wbp');
  const saran = $('saran-wbp');
  let timerCari = null;
  let hasilCari = [];

  function jadwalkanCari() {
    clearTimeout(timerCari);
    timerCari = setTimeout(cariWbp, 300);
  }

  async function cariWbp() {
    const q = inputNama.value.trim();
    if (q.length < 3) {
      saran.classList.add('hidden');
      return;
    }
    const url = 'api/search-wbp.php?q=' + encodeURIComponent(q) + '&bin=' + encodeURIComponent(inputBin.value.trim());
    try {
      const res = await (await fetch(url)).json();
      hasilCari = res.data || [];
      saran.replaceChildren();
      if (!hasilCari.length) {
        const p = document.createElement('p');
        p.className = 'p-4 text-body-md text-on-surface-variant';
        p.textContent = res.message;
        saran.appendChild(p);
      }
      hasilCari.forEach((w, i) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.dataset.index = i;
        item.className = 'w-full text-left px-4 py-3 border-b border-surface-container last:border-0 hover:bg-surface-container-low';
        const nama = document.createElement('span');
        nama.className = 'block font-bold text-primary';
        nama.textContent = w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '');
        const info = document.createElement('span');
        info.className = 'block text-body-sm text-on-surface-variant';
        info.textContent = w.kategori + ' • Blok ' + (w.blok || '-') + (w.status !== 'Tersedia' ? ' • ' + w.status : '');
        item.append(nama, info);
        saran.appendChild(item);
      });
      saran.classList.remove('hidden');
    } catch (e) {
      saran.classList.add('hidden');
    }
  }

  inputNama.addEventListener('input', jadwalkanCari);
  inputBin.addEventListener('input', jadwalkanCari);
  document.addEventListener('click', (ev) => {
    if (!saran.contains(ev.target) && ev.target !== inputNama) saran.classList.add('hidden');
  });

  saran.addEventListener('click', (ev) => {
    const item = ev.target.closest('button[data-index]');
    if (!item) return;
    pilihWbp(hasilCari[Number(item.dataset.index)]);
  });

  function pilihWbp(w) {
    saran.classList.add('hidden');
    if (w.status !== 'Tersedia') {
      bukaModal('A.n ' + w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '') +
        ' sedang dalam status ' + w.status.toLowerCase() +
        (w.alasan_status ? ' dikarenakan ' + w.alasan_status : '') +
        '. Pendaftaran belum dapat dilakukan. Silakan hubungi petugas untuk informasi lebih lanjut.');
      resetWbp();
      return;
    }
    $('wbp_id').value = w.id;
    $('wbp-nama').textContent = w.nama_wbp + (w.bin_binti ? ' ' + w.bin_binti : '');
    $('wbp-kategori').textContent = w.kategori;
    $('wbp-blok').textContent = w.blok || '-';
    inputNama.value = w.nama_wbp;
    inputBin.value = w.bin_binti || '';
    $('kartu-wbp').classList.remove('hidden');
    muatJadwal(true);
  }

  function resetWbp() {
    $('wbp_id').value = '';
    $('kartu-wbp').classList.add('hidden');
    $('jadwal').classList.add('hidden');
    $('jadwal-placeholder').classList.remove('hidden');
    resetPilihanJadwal();
  }

  $('ganti-wbp').addEventListener('click', () => {
    resetWbp();
    inputNama.focus();
  });
  $('modal-wbp-tutup').addEventListener('click', () => $('modal-wbp').classList.add('hidden'));

  // ---------- Jadwal ----------
  function jenisLayanan() {
    return form.querySelector('input[name="jenis_layanan"]:checked').value;
  }

  form.querySelectorAll('input[name="jenis_layanan"]').forEach((r) => r.addEventListener('change', () => {
    if ($('wbp_id').value) muatJadwal();
  }));

  function resetPilihanJadwal() {
    tanggalTerpilih = null;
    $('tanggal_kunjungan').value = '';
    $('sesi').value = '';
    $('pilihan-sesi').classList.add('hidden');
  }

  async function muatJadwal(tampilkanSanksi) {
    resetPilihanJadwal();
    const url = 'api/get-slots.php?wbp_id=' + encodeURIComponent($('wbp_id').value) + '&jenis=' + encodeURIComponent(jenisLayanan());
    try {
      const res = await (await fetch(url)).json();
      if (!res.success) throw new Error(res.message);
      kalenderData = res.data.kalender;
      gambarKalender();
      $('jadwal-placeholder').classList.add('hidden');
      $('jadwal').classList.remove('hidden');
      const sanksi = res.data.pesan_sanksi || [];
      if (tampilkanSanksi && sanksi.length) {
        const adaTanggal = kalenderData.some((h) => h.diizinkan);
        bukaModal(sanksi.join(' ') + (adaTanggal
          ? ' Tanggal selama masa sanksi tidak dapat dipilih. Silakan pilih tanggal setelah sanksi berakhir.'
          : ' Belum ada tanggal kunjungan yang dapat dipilih saat ini.'), res.data.dokumen_sanksi);
      }
    } catch (e) {
      $('jadwal-placeholder').textContent = 'Gagal memuat jadwal: ' + e.message;
    }
  }

  function gambarKalender() {
    const wadah = $('kalender');
    wadah.replaceChildren();
    if (!kalenderData.length) return;
    const pertama = new Date(kalenderData[0].tanggal + 'T00:00:00');
    const geser = (pertama.getDay() + 6) % 7; // Senin = kolom pertama
    for (let i = 0; i < geser; i++) wadah.appendChild(document.createElement('span'));

    kalenderData.forEach((hari) => {
      const ada = hari.diizinkan && hari.sesi.some((s) => !s.keterangan);
      const sel = document.createElement('button');
      sel.type = 'button';
      sel.disabled = !ada;
      sel.dataset.tanggal = hari.tanggal;
      sel.title = hari.label + (hari.keterangan_tutup ? ' (ditutup: ' + hari.keterangan_tutup + ')' : '');
      sel.className = 'kal-hari h-14 rounded-lg border text-center transition-colors ' + (ada
        ? 'bg-white border-surface-container-high hover:border-primary text-primary'
        : 'bg-surface-container-low border-transparent text-outline-variant cursor-not-allowed');
      const tgl = new Date(hari.tanggal + 'T00:00:00');
      const angka = document.createElement('span');
      angka.className = 'block text-title-md font-bold tabular';
      angka.textContent = tgl.getDate();
      const bulan = document.createElement('span');
      bulan.className = 'block text-label-sm';
      bulan.textContent = tgl.toLocaleDateString('id-ID', { month: 'short' });
      sel.append(angka, bulan);
      sel.addEventListener('click', () => pilihTanggal(hari.tanggal));
      wadah.appendChild(sel);
    });
  }

  function pilihTanggal(tanggal) {
    tanggalTerpilih = tanggal;
    $('tanggal_kunjungan').value = tanggal;
    $('sesi').value = '';
    document.querySelectorAll('.kal-hari').forEach((el) => {
      const aktif = el.dataset.tanggal === tanggal;
      el.classList.toggle('!bg-primary', aktif);
      el.classList.toggle('!text-white', aktif);
      el.classList.toggle('!border-secondary-fixed-dim', aktif);
    });
    tampilkanSesi(tanggal);
  }

  function tampilkanSesi(tanggal) {
    const hari = kalenderData.find((h) => h.tanggal === tanggal);
    if (!hari) return;
    const jumlah = jumlahRombongan();
    $('label-tanggal').textContent = '— ' + hari.label;
    const wadah = $('daftar-sesi');
    wadah.replaceChildren();
    hari.sesi.forEach((s) => {
      let alasan = s.keterangan;
      if (!alasan && s.sisa < jumlah) alasan = 'Sisa ' + s.sisa + ' kursi, rombongan ' + jumlah + ' orang';
      const kartu = document.createElement('button');
      kartu.type = 'button';
      kartu.disabled = Boolean(alasan);
      kartu.dataset.sesi = s.sesi;
      kartu.className = 'kartu-sesi p-4 rounded-xl border-2 text-left ' + (alasan
        ? 'bg-surface-container-low border-transparent text-outline cursor-not-allowed'
        : 'bg-surface-bright border-surface-container-high hover:border-primary');
      const terpakai = Math.round(((s.kapasitas - s.sisa) / s.kapasitas) * 100);
      kartu.innerHTML =
        '<span class="flex items-center justify-between text-label-sm uppercase text-on-surface-variant"><span>Sesi ' + s.sesi + '</span><span class="status"></span></span>' +
        '<span class="block text-headline-sm font-extrabold text-primary mt-1 tabular jam"></span>' +
        '<span class="block w-full h-2 bg-surface-container-highest rounded-full overflow-hidden mt-3"><span class="block h-full rounded-full ' + (s.sisa === 0 ? 'bg-error' : s.sisa <= 3 ? 'bg-secondary-fixed-dim' : 'bg-primary') + '" style="width:' + terpakai + '%"></span></span>' +
        '<span class="block text-body-sm mt-2 ket"></span>';
      kartu.querySelector('.jam').textContent = s.jam;
      kartu.querySelector('.status').textContent = alasan ? 'Tidak tersedia' : 'Sisa ' + s.sisa;
      kartu.querySelector('.ket').textContent = alasan || 'Sisa ' + s.sisa + ' dari ' + s.kapasitas + ' orang';
      kartu.addEventListener('click', () => {
        $('sesi').value = s.sesi;
        wadah.querySelectorAll('.kartu-sesi').forEach((k) => {
          k.classList.toggle('!border-primary', k === kartu);
          k.classList.toggle('!bg-primary-fixed/40', k === kartu);
        });
      });
      wadah.appendChild(kartu);
    });
    if ($('sesi').value) {
      const masihAda = hari.sesi.find((s) => String(s.sesi) === $('sesi').value && !s.keterangan && s.sisa >= jumlah);
      if (masihAda) wadah.querySelector('[data-sesi="' + masihAda.sesi + '"]').click();
      else $('sesi').value = '';
    }
    $('pilihan-sesi').classList.remove('hidden');
  }

  // Berkas identitas baru bisa dipilih setelah pernyataan "dokumen asli" dicentang.
  form.addEventListener('change', (ev) => {
    const cek = ev.target.closest('.cek-dokumen-asli');
    if (!cek) return;
    const wadah = cek.closest('div');
    const berkas = wadah.querySelector('input[type="file"]');
    const penanda = wadah.querySelector('input[name="pengikut_asli[]"]');
    if (penanda) penanda.value = cek.checked ? '1' : '0';
    berkas.disabled = !cek.checked;
    if (!cek.checked) berkas.value = '';
  });

  // Pemeriksaan blokir: begitu nomor identitas diisi (pengunjung utama maupun pengikut), cek apakah diblokir.
  form.addEventListener('focusout', async (ev) => {
    const kolom = ev.target;
    const pengikut = kolom.name === 'pengikut_nomor_identitas[]';
    if (kolom.name !== 'nomor_identitas' && !pengikut) return;
    const nomor = kolom.value.replace(/\s+/g, '').toUpperCase();
    if (nomor.length < 4 || kolom.dataset.dicek === nomor) return;
    kolom.dataset.dicek = nomor;
    try {
      const res = await (await fetch('api/cek-blokir.php?nomor=' + encodeURIComponent(nomor))).json();
      if (!res.success || !res.data.blokir) return;
      let pesan = res.data.pesan + ' ' + res.data.saran;
      if (pengikut) {
        const no = [...daftarPengikut.querySelectorAll('.pengikut')].indexOf(kolom.closest('.pengikut')) + 2;
        pesan = 'Pengunjung ke-' + no + ' tidak dapat ikut rombongan. ' + pesan + ' Hapus pengunjung tersebut dari daftar rombongan.';
      } else {
        pesan = 'Pengunjung utama tidak dapat mendaftar. ' + pesan;
      }
      bukaModal(pesan);
    } catch (e) { /* pemeriksaan akhir tetap dilakukan server saat formulir dikirim */ }
  });

  // Pratinjau pas foto agar pengunjung bisa memastikan fotonya benar.
  const inputFoto = $('foto_ketua');
  let urlPratinjau = null;
  inputFoto.addEventListener('change', () => {
    if (urlPratinjau) URL.revokeObjectURL(urlPratinjau);
    const berkas = inputFoto.files[0];
    const gambar = $('pratinjau-foto');
    if (!berkas || !/^image\/(jpeg|png)$/.test(berkas.type)) {
      gambar.classList.add('hidden');
      return;
    }
    urlPratinjau = URL.createObjectURL(berkas);
    gambar.src = urlPratinjau;
    gambar.classList.remove('hidden');
  });

  // ---------- Kirim ----------
  function validasiKlien() {
    const salah = [];
    const nilai = (n) => (form.elements[n] ? form.elements[n].value.trim() : '');
    if (nilai('nama_ketua').length < 3) salah.push('Nama lengkap pengunjung utama wajib diisi.');
    if (!nilai('hubungan')) salah.push('Pilih hubungan dengan WBP.');
    if (!nilai('jenis_identitas')) salah.push('Pilih jenis identitas pengunjung utama.');
    if (nilai('jenis_identitas') === 'KTP' && !/^\d{16}$/.test(nilai('nomor_identitas'))) salah.push('NIK pengunjung utama harus 16 digit angka.');
    else if (!nilai('nomor_identitas')) salah.push('Nomor identitas pengunjung utama wajib diisi.');
    if (!/^(\+?62|0)8\d{8,12}$/.test(nilai('whatsapp').replace(/[\s-]/g, ''))) salah.push('Nomor WhatsApp tidak valid (contoh: 081234567890).');
    if (!$('dokumen_asli').checked) salah.push('Centang pernyataan bahwa dokumen identitas pengunjung utama adalah dokumen asli, bukan fotokopi.');
    else if (!$('dokumen_ketua').files.length) salah.push('Unggah foto kartu identitas pengunjung utama.');
    const foto = $('foto_ketua').files[0];
    if (!foto) salah.push('Unggah pas foto pengunjung utama.');
    else if (!/^image\/(jpeg|png)$/.test(foto.type)) salah.push('Pas foto harus berformat JPG atau PNG.');
    if (nilai('alamat').length < 10) salah.push('Alamat lengkap wajib diisi.');

    const terlaluBesar = [...form.querySelectorAll('input[type="file"]')].some((f) => f.files[0] && f.files[0].size > 2 * 1024 * 1024);
    if (terlaluBesar) salah.push('Ukuran setiap berkas identitas maksimal 2 MB.');

    daftarPengikut.querySelectorAll('.pengikut').forEach((el, i) => {
      const no = i + 2;
      const nama = el.querySelector('[name="pengikut_nama[]"]').value.trim();
      const jenis = el.querySelector('[name="pengikut_jenis_identitas[]"]').value;
      const nomor = el.querySelector('[name="pengikut_nomor_identitas[]"]').value.trim();
      if (nama.length < 3) salah.push('Nama pengunjung ke-' + no + ' wajib diisi.');
      if (!jenis) salah.push('Pilih jenis identitas pengunjung ke-' + no + '.');
      if (jenis === 'KTP' && !/^\d{16}$/.test(nomor)) salah.push('NIK pengunjung ke-' + no + ' harus 16 digit angka.');
      else if (!nomor) salah.push('Nomor identitas pengunjung ke-' + no + ' wajib diisi.');
      if (!el.querySelector('.cek-dokumen-asli').checked) salah.push('Centang pernyataan dokumen asli (bukan fotokopi) untuk pengunjung ke-' + no + '.');
      else if (!el.querySelector('[name="pengikut_dokumen[]"]').files.length) salah.push('Unggah foto identitas pengunjung ke-' + no + '.');
    });

    if (!$('wbp_id').value) salah.push('Pilih WBP yang akan dikunjungi dari hasil pencarian.');
    if (!$('tanggal_kunjungan').value || !$('sesi').value) salah.push('Pilih tanggal dan sesi kunjungan.');
    if (!form.elements.pernyataan.checked) salah.push('Centang pernyataan kebenaran data.');
    return salah;
  }

  function tampilkanKesalahan(daftar) {
    const kotak = $('kotak-kesalahan');
    kotak.replaceChildren();
    const judul = document.createElement('p');
    judul.className = 'font-bold mb-1';
    judul.textContent = 'Mohon perbaiki hal berikut:';
    const ul = document.createElement('ul');
    ul.className = 'list-disc pl-5 space-y-0.5';
    daftar.forEach((t) => {
      const li = document.createElement('li');
      li.textContent = t;
      ul.appendChild(li);
    });
    kotak.append(judul, ul);
    kotak.classList.remove('hidden');
    kotak.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    $('kotak-kesalahan').classList.add('hidden');
    const salah = validasiKlien();
    if (salah.length) return tampilkanKesalahan(salah);

    const tombol = $('tombol-kirim');
    tombol.disabled = true;
    tombol.firstChild.textContent = 'Mengirim... ';
    try {
      const res = await (await fetch('api/submit.php', { method: 'POST', body: new FormData(form) })).json();
      if (res.success) {
        const modal = $('modal-ketentuan');
        const centang = $('setuju-ketentuan');
        const lanjut = $('lanjut-bukti');
        centang.addEventListener('change', () => { lanjut.disabled = !centang.checked; });
        lanjut.addEventListener('click', () => { window.location.href = res.data.redirect; });
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        return;
      }
      tampilkanKesalahan((res.data && res.data.kesalahan) || [res.message]);
    } catch (e) {
      tampilkanKesalahan(['Koneksi terputus. Periksa internet Anda lalu coba lagi.']);
    }
    tombol.disabled = false;
    tombol.firstChild.textContent = 'Kirim Pendaftaran';
  });

  perbaruiRombongan();
})();
