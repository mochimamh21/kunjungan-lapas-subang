<?php
// Mencari panggilan fungsi yang tidak didefinisikan (bukan fungsi bawaan PHP, bukan fungsi buatan sendiri).
$akar = $argv[1];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($akar, FilesystemIterator::SKIP_DOTS));
$berkas = [];
foreach ($it as $f) {
    $p = str_replace(chr(92), '/', $f->getPathname());
    if (substr($p, -4) === '.php' && !preg_match('#/(stitch_|docs/|\.git/)#', $p)) $berkas[] = $p;
}
$didefinisi = [];
$panggilan = [];
foreach ($berkas as $p) {
    $t = token_get_all(file_get_contents($p));
    $n = count($t);
    for ($i = 0; $i < $n; $i++) {
        if (!is_array($t[$i])) continue;
        if ($t[$i][0] === T_FUNCTION) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (is_array($t[$j]) && $t[$j][0] === T_STRING) { $didefinisi[strtolower($t[$j][1])] = true; break; }
                if ($t[$j] === '(') break;
            }
        }
        if ($t[$i][0] === T_STRING) {
            $sebelum = null;
            for ($j = $i - 1; $j >= 0; $j--) {
                if (is_array($t[$j]) && in_array($t[$j][0], [T_WHITESPACE, T_COMMENT], true)) continue;
                $sebelum = $t[$j];
                break;
            }
            $sesudah = null;
            for ($j = $i + 1; $j < $n; $j++) {
                if (is_array($t[$j]) && $t[$j][0] === T_WHITESPACE) continue;
                $sesudah = $t[$j];
                break;
            }
            $s = is_array($sebelum) ? $sebelum[0] : $sebelum;
            if ($sesudah === '(' && !in_array($s, [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST, T_CLASS], true)) {
                $panggilan[strtolower($t[$i][1])][$p . ':' . $t[$i][2]] = true;
            }
        }
    }
}
$abaikan = ['array', 'isset', 'empty', 'list', 'exit', 'die', 'unset', 'echo', 'print', 'eval', 'include', 'require', 'if', 'for', 'foreach', 'while', 'switch', 'catch', 'fn', 'match', 'declare', 'static', 'self', 'parent'];
$hilang = 0;
foreach ($panggilan as $nama => $lokasi) {
    if (isset($didefinisi[$nama]) || function_exists($nama) || in_array($nama, $abaikan, true)) continue;
    $hilang++;
    echo "TIDAK TERDEFINISI: $nama()  <- " . implode(', ', array_slice(array_keys($lokasi), 0, 3)) . "\n";
}
echo $hilang ? "$hilang fungsi tidak terdefinisi\n" : "OK: semua fungsi yang dipanggil terdefinisi (" . count($panggilan) . " nama diperiksa)\n";
exit($hilang ? 1 : 0);
