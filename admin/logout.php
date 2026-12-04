<?php
require_once __DIR__ . '/../config.php';
wajib_post_csrf();
// Dicatat sebelum sesi dihapus, selagi identitas petugas masih tersedia.
if (petugas_login()) catat_aksi($conn, 'logout');
$_SESSION = [];
session_destroy();
redirect('login.php');
