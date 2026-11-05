<?php
require_once __DIR__ . '/../config.php';
wajib_post_csrf();
$_SESSION = [];
session_destroy();
redirect('login.php');
