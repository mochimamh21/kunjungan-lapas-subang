# Sistem Pendaftaran Kunjungan — Lapas Kelas IIA Subang

[![CI](https://github.com/mochimamh21/kunjungan-lapas-subang/actions/workflows/ci.yml/badge.svg)](https://github.com/mochimamh21/kunjungan-lapas-subang/actions/workflows/ci.yml)

Aplikasi web untuk pendaftaran kunjungan tatap muka Warga Binaan Pemasyarakatan (WBP),
lengkap dengan verifikasi petugas, kuota sesi, antrean loket, dan check-in di P2U.

Dibangun dengan PHP murni (tanpa framework) + MySQL, ditargetkan untuk shared hosting.

Berjalan di **[kunjungan.lpsubang.com](https://kunjungan.lpsubang.com)**.

## Tampilan

Tangkapan layar diambil langsung dari situs yang berjalan. Semua kolom sengaja dibiarkan
kosong — tidak ada data pengunjung sungguhan yang ditampilkan.

### Beranda

Informasi layanan, kapasitas, dan pemantauan kuota tiap sesi secara langsung.

![Beranda layanan kunjungan](docs/img/01-beranda.png)

### Formulir pendaftaran

Empat tahap dalam satu halaman: identitas dan rombongan, pemilihan WBP, jadwal dan sesi,
lalu pernyataan. Kode booking terbit begitu formulir dikirim.

![Formulir pendaftaran kunjungan](docs/img/02-pendaftaran.png)

### Cek & cetak bukti

Pencarian bukti pendaftaran memakai kode booking dan nomor identitas pengunjung utama.

![Halaman cek dan cetak bukti](docs/img/03-cek-status.png)

### Tampilan ponsel

Sebagian besar pengunjung mendaftar dari ponsel, jadi tata letaknya menyesuaikan sampai
lebar 390 piksel.

<img src="docs/img/04-mobile-pendaftaran.png" alt="Formulir pendaftaran di ponsel" width="330">

## Fitur

### Layanan publik
- **Beranda** (`index.php`) — informasi layanan, jadwal, dan kuota sesi yang tersisa.
- **Formulir pendaftaran** (`register.php`) — data pemohon, pencarian WBP dengan autocomplete,
  rombongan (ketua + anggota), pilihan tanggal & sesi, unggah foto KTP.
- **Cek status** (`cek.php`) — pelacakan status pendaftaran memakai kode booking.
- **Cetak bukti** (`print.php`) — bukti pendaftaran siap cetak ukuran A5.

### Panel petugas (`admin/`)
- **Dashboard & antrean** — pemantauan pendaftaran masuk, verifikasi terima/tolak, nomor antrean.
- **Check-in loket** (`check-in.php`) — pencocokan kode booking saat pengunjung tiba di P2U.
- **Data WBP** (`wbp.php`) — kelola data WBP, unggah massal via CSV, status ketersediaan.
- **Jadwal & kuota** (`jadwal.php`) — hari layanan per kategori, kapasitas per sesi, penutupan jadwal.
- **Blokir pengunjung** (`blokir.php`) — daftar cekal berdasarkan nomor identitas, beserta riwayatnya.
- **Sanksi & larangan** (`larangan.php`, `dokumen.php`) — sanksi WBP dan dokumen pendukung.
- **Pindah blok** (`pindah-blok.php`) — mutasi blok/kamar WBP dengan masa adaptasi.
- **Notifikasi WhatsApp** (`fonnte.php`) — integrasi Fonnte, template pesan, saklar per pesan, kuota kirim.
- **Pengaturan situs** (`pengaturan.php`) — logo, identitas, dan konten yang bisa diubah petugas.
- **Akun petugas** (`user.php`, `akun.php`) — pengguna, peran, dan ganti sandi sendiri.
- **Jejak audit** (`log.php`) — riwayat tindakan petugas dengan penyaring jenis tindakan,
  petugas, dan rentang tanggal. Khusus Super Admin.

## Kebutuhan server

- PHP **8.0+** (memakai `match`, `str_contains`), ekstensi **mysqli** dan **GD** (kompresi gambar)
- MySQL 5.7+ / MariaDB 10.3+
- Apache dengan `.htaccess` aktif (`mod_authz_core` atau `mod_access_compat`, dan `mod_alias`);
  `mod_deflate` serta `mod_expires` opsional (mempercepat muat halaman)

## Pemasangan

1. **Siapkan berkas**

   ```bash
   git clone https://github.com/mochimamh21/kunjungan-lapas-subang.git
   cd kunjungan-lapas-subang
   ```

2. **Buat database dan impor skema**

   ```bash
   mysql -u USER -p NAMA_DATABASE < setup.sql
   ```

3. **Atur kredensial database**

   ```bash
   cp config.db.example.php config.db.php
   ```

   Lalu isi `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` di `config.db.php`.
   Berkas ini **tidak** diikutkan ke Git.

4. **Siapkan folder tulis**

   Pastikan `uploads/` dan `logs/` dapat ditulis oleh web server (umumnya `755`, atau `775`
   bila PHP berjalan dengan grup berbeda).

5. **Buat akun petugas pertama**

   Buka `admin/setup-admin.php` di browser. Halaman ini **otomatis terkunci** setelah akun
   pertama dibuat. Password minimal 10 karakter.

6. **Masuk panel**

   Buka `admin/login.php`.

Migrasi skema berjalan otomatis: `config.php` memeriksa versi skema tiap permintaan dan
menjalankan `migrasi_skema()` bila tertinggal, jadi pembaruan tidak perlu impor SQL manual.

## Keamanan

Yang sudah diterapkan:

- Semua kueri memakai **prepared statement** (`mysqli`), tanpa penggabungan string SQL.
- **Token CSRF** pada setiap form POST.
- Password petugas disimpan dengan `password_hash()` (bcrypt).
- Cookie sesi `HttpOnly`, `SameSite=Lax`, dan `Secure` saat HTTPS.
- Pembatasan percobaan login gagal (tabel `login_gagal`) dan check-in gagal (`checkin_gagal`).
- `uploads/` ditolak langsung oleh `.htaccess`; berkas hanya disajikan lewat `foto.php`
  dan `dokumen-sanksi.php` setelah pemeriksaan hak akses.
- `.htaccess` root menolak akses ke `.git`, `logs`, `includes`, `tools`, serta berkas
  `*.sql`, `*.log`, `*.md`, `*.csv`, `config.db*.php`, dan `functions.php`.
- **Jejak audit** (`admin_logs`) untuk 21 jenis tindakan petugas: keputusan terima/tolak
  pendaftaran beserta alasannya, pemblokiran pengunjung, sanksi WBP, mutasi blok, perubahan
  akun dan peran, perubahan pengaturan situs, serta masuk/keluar panel. Setiap catatan memuat
  nama petugas, peran, waktu, dan alamat IP. Dibaca lewat menu **Jejak Audit** (khusus Super
  Admin) dengan penyaring jenis tindakan, petugas, dan rentang tanggal.
- Log terbatas untuk tindakan sensitif lain: `riwayat_blok` (mutasi blok), `lookup_blokir_log`
  (pencarian daftar cekal), `wa_kuota_log` (pengiriman WhatsApp).

Dua keputusan desain pada jejak audit yang perlu diketahui:

- Nama petugas disimpan ikut di barisnya, bukan hanya `petugas_id`. Kalau akun petugasnya
  dihapus, catatan lama tetap menyebut siapa pelakunya — jejak audit yang bisa dikosongkan
  dengan menghapus akun tidak ada gunanya.
- Nomor identitas pengunjung disamarkan di kolom ringkasan, dan API key Fonnte tidak pernah
  ikut dicatat; yang tersimpan hanya fakta bahwa key diganti.

Catatan untuk operator:

- **Jangan** commit `config.db.php`, isi `uploads/`, atau `logs/` — semuanya sudah di-ignore.
  Folder `uploads/` memuat foto KTP pengunjung (data pribadi).
- Jalankan aplikasi **hanya di atas HTTPS**. Tanpa itu NIK dan foto KTP terkirim tanpa enkripsi.
- Token API Fonnte disimpan di database lewat panel admin, bukan di dalam kode.

## Struktur

```
admin/          Panel petugas
api/            Endpoint JSON (slot, cari WBP, submit, check-in, cek blokir)
assets/js/      daftar.js (wizard pendaftaran), checkin.js (loket)
includes/       Header, footer, dan partial bersama
tools/          cek-fungsi.php — pemeriksa fungsi sebelum rilis
uploads/        Unggahan pengunjung (tidak masuk Git)
config.php      Bootstrap: sesi, koneksi DB, migrasi skema
functions.php   Pustaka fungsi bersama
setup.sql       Skema awal (14 tabel)
```

## Basis data

14 tabel: `petugas`, `wbp`, `pendaftaran`, `pengikut`, `pengaturan`, `sanksi_wbp`,
`login_gagal`, `jadwal_tutup`, `riwayat_blok`, `checkin_gagal`, `blokir_pengunjung`,
`lookup_blokir_log`, `wa_kuota_log`, `admin_logs`.

## Lisensi

Hak Cipta (c) 2025-2026 mochimamh21. Seluruh hak dilindungi.

Kode ini dipublikasikan agar dapat dibaca dan ditelaah, **bukan** dengan lisensi terbuka.
Tidak ada izin untuk memakai, menyalin, mengubah, atau menyebarkan ulang tanpa izin
tertulis dari pemegang hak cipta. Rinciannya ada di [LICENSE](LICENSE).

Aplikasi ini memproses NIK dan foto KTP. Siapa pun yang menjalankannya bertanggung jawab
sendiri atas kepatuhan terhadap UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.
