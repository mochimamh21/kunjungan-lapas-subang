-- Skema database Sistem Pendaftaran Kunjungan Lapas Kelas IIA Subang
-- Import melalui phpMyAdmin ke database nama_database.
-- Akun petugas pertama dibuat lewat halaman admin/setup-admin.php.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS petugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    peran ENUM('Super Admin', 'Admin', 'Petugas Loket') NOT NULL DEFAULT 'Petugas Loket',
    aktif TINYINT NOT NULL DEFAULT 1,
    fitur VARCHAR(255) NULL, -- NULL = paket bawaan peran; selain itu daftar fitur pilihan Super Admin
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wbp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_wbp VARCHAR(150) NOT NULL,
    bin_binti VARCHAR(150) NOT NULL DEFAULT '',
    kategori ENUM('Narapidana', 'Tahanan') NOT NULL,
    blok VARCHAR(50) NOT NULL DEFAULT '',
    status ENUM('Tersedia', 'Isolasi', 'Tidak Tersedia') NOT NULL DEFAULT 'Tersedia',
    alasan_status VARCHAR(255) NOT NULL DEFAULT '',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_nama_bin (nama_wbp, bin_binti),
    INDEX idx_kategori (kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pendaftaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(30) NOT NULL UNIQUE,
    jenis_layanan ENUM('Kunjungan', 'Penitipan Barang') NOT NULL,
    wbp_id INT NOT NULL,
    nama_ketua VARCHAR(100) NOT NULL,
    jenis_identitas ENUM('KTP', 'Kartu Pelajar', 'SIM', 'Paspor') NOT NULL,
    nomor_identitas VARCHAR(30) NOT NULL,
    dokumen_file VARCHAR(64) NOT NULL,
    foto_file VARCHAR(64) NOT NULL DEFAULT '',
    alamat VARCHAR(255) NOT NULL,
    whatsapp VARCHAR(15) NOT NULL,
    hubungan VARCHAR(30) NOT NULL,
    jumlah_pengunjung TINYINT NOT NULL,
    tanggal_kunjungan DATE NOT NULL,
    sesi TINYINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status_checkin ENUM('Menunggu', 'Disetujui', 'Ditolak') NULL,
    nomor_antrian SMALLINT NULL,
    waktu_checkin DATETIME NULL,
    waktu_putusan DATETIME NULL,
    alasan_tolak VARCHAR(255) NOT NULL DEFAULT '',
    petugas_checkin VARCHAR(100) NOT NULL DEFAULT '',
    FOREIGN KEY (wbp_id) REFERENCES wbp(id),
    INDEX idx_jadwal (tanggal_kunjungan, sesi, jenis_layanan),
    INDEX idx_identitas (nomor_identitas),
    INDEX idx_antrian (tanggal_kunjungan, nomor_antrian)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pengikut (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pendaftaran_id INT NOT NULL,
    nama VARCHAR(100) NOT NULL,
    jenis_identitas ENUM('KTP', 'Kartu Pelajar', 'SIM', 'Paspor') NOT NULL,
    nomor_identitas VARCHAR(30) NOT NULL,
    dokumen_file VARCHAR(64) NOT NULL,
    FOREIGN KEY (pendaftaran_id) REFERENCES pendaftaran(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Diisi dari menu Jadwal di panel petugas; kosong = jadwal bawaan.
CREATE TABLE IF NOT EXISTS pengaturan (
    kunci VARCHAR(50) PRIMARY KEY,
    nilai TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- WBP yang tidak dapat dikunjungi selama masa sanksi (menu Sanksi WBP).
CREATE TABLE IF NOT EXISTS sanksi_wbp (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wbp_id INT NOT NULL,
    alasan VARCHAR(255) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
    dokumen_file VARCHAR(64) NOT NULL DEFAULT '', -- dokumen pendukung (SK) yang dapat dilihat pengunjung
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wbp_id) REFERENCES wbp(id) ON DELETE CASCADE,
    INDEX idx_wbp_periode (wbp_id, tanggal_mulai, tanggal_selesai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_gagal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- sesi NULL = tutup seharian; jenis_layanan NULL = berlaku untuk semua layanan
CREATE TABLE IF NOT EXISTS jadwal_tutup (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    sesi TINYINT NULL,
    jenis_layanan ENUM('Kunjungan', 'Penitipan Barang') NULL,
    alasan VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Riwayat pindah blok/kamar WBP (menu Pindah Blok).
CREATE TABLE IF NOT EXISTS riwayat_blok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wbp_id INT NOT NULL,
    blok_lama VARCHAR(50) NOT NULL DEFAULT '',
    blok_baru VARCHAR(50) NOT NULL DEFAULT '',
    tanggal DATE NOT NULL,
    catatan VARCHAR(255) NOT NULL DEFAULT '',
    dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wbp_id) REFERENCES wbp(id) ON DELETE CASCADE,
    INDEX idx_tanggal (tanggal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pembatas percobaan kode salah di halaman check-in kiosk.
CREATE TABLE IF NOT EXISTS checkin_gagal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Pengunjung yang diblokir berdasarkan nomor identitas/NIK (menu Blokir Pengunjung).
-- tanggal_selesai NULL = tanpa batas waktu.
CREATE TABLE IF NOT EXISTS blokir_pengunjung (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_identitas VARCHAR(30) NOT NULL,
    nama VARCHAR(100) NOT NULL DEFAULT '',
    alasan VARCHAR(255) NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NULL,
    dicatat_oleh VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_nomor (nomor_identitas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS lookup_blokir_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_waktu (ip, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Riwayat penambahan/pengurangan hitungan kuota pesan WhatsApp (menu WhatsApp (Fonnte)).
CREATE TABLE IF NOT EXISTS wa_kuota_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    perubahan INT NOT NULL,
    saldo_akhir INT NOT NULL,
    catatan VARCHAR(150) NOT NULL DEFAULT '',
    oleh VARCHAR(100) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Jejak audit tindakan petugas (menu Jejak Audit, khusus Super Admin).
-- petugas_nama ikut disimpan agar catatan tetap terbaca setelah akun petugasnya dihapus.
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    petugas_id INT NULL,
    petugas_nama VARCHAR(100) NOT NULL DEFAULT '',
    peran VARCHAR(20) NOT NULL DEFAULT '',
    aksi VARCHAR(50) NOT NULL,
    ringkasan VARCHAR(255) NOT NULL DEFAULT '',
    ip VARCHAR(45) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (petugas_id) REFERENCES petugas(id) ON DELETE SET NULL,
    INDEX idx_created (created_at),
    INDEX idx_aksi (aksi),
    INDEX idx_petugas (petugas_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
