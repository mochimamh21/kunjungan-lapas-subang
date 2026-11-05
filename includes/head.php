<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($judul_halaman ?? 'Layanan Kunjungan') ?> - Lapas Kelas IIA Subang</title>
<link rel="icon" type="image/png" href="<?= e(LOGO_URL) ?>">
<link rel="apple-touch-icon" href="<?= e(LOGO_URL) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = { theme: { extend: {
  colors: { "on-tertiary": "#ffffff", "on-surface-variant": "#44474e", "surface-container": "#eceef1", "surface-container-highest": "#e0e3e6", "secondary-container": "#fed65b", "surface-container-low": "#f2f4f7", "primary": "#00102d", "on-primary-fixed-variant": "#33466d", "on-tertiary-container": "#7e8ea6", "surface-tint": "#4b5e86", "secondary-fixed-dim": "#e9c349", "surface-bright": "#f7f9fc", "error": "#ba1a1a", "on-tertiary-fixed-variant": "#38485d", "surface-container-high": "#e6e8eb", "surface-variant": "#e0e3e6", "on-secondary": "#ffffff", "on-surface": "#191c1e", "tertiary": "#011225", "on-secondary-container": "#745c00", "on-secondary-fixed-variant": "#574500", "outline": "#75777f", "tertiary-container": "#17273b", "inverse-primary": "#b3c6f4", "tertiary-fixed": "#d3e4fe", "surface-dim": "#d8dadd", "on-error": "#ffffff", "on-primary": "#ffffff", "primary-fixed": "#d8e2ff", "on-error-container": "#93000a", "inverse-on-surface": "#eff1f4", "on-secondary-fixed": "#241a00", "outline-variant": "#c5c6cf", "secondary": "#735c00", "background": "#f7f9fc", "surface": "#f7f9fc", "error-container": "#ffdad6", "on-tertiary-fixed": "#0b1c30", "tertiary-fixed-dim": "#b7c8e1", "on-background": "#191c1e", "on-primary-container": "#7a8db8", "inverse-surface": "#2d3133", "on-primary-fixed": "#021a3f", "surface-container-lowest": "#ffffff", "primary-container": "#0f254a", "primary-fixed-dim": "#b3c6f4", "secondary-fixed": "#ffe088" },
  spacing: { "space-xl": "2.5rem", "gutter-mobile": "1rem", "gutter": "1.5rem", "space-md": "1rem", "margin-mobile": "1rem", "space-sm": "0.5rem", "space-xs": "0.25rem", "space-lg": "1.5rem", "margin": "2rem" },
  fontFamily: { sans: ["Plus Jakarta Sans", "sans-serif"] },
  fontSize: { "label-lg": ["14px", { lineHeight: "20px", letterSpacing: "0.01em", fontWeight: "600" }], "label-md": ["12px", { lineHeight: "16px", letterSpacing: "0.02em", fontWeight: "600" }], "label-sm": ["10px", { lineHeight: "14px", letterSpacing: "0.05em", fontWeight: "700" }], "headline-xl": ["40px", { lineHeight: "48px", letterSpacing: "-0.02em", fontWeight: "800" }], "headline-lg": ["32px", { lineHeight: "40px", letterSpacing: "-0.015em", fontWeight: "700" }], "headline-md": ["24px", { lineHeight: "32px", letterSpacing: "-0.01em", fontWeight: "700" }], "headline-sm": ["20px", { lineHeight: "28px", fontWeight: "600" }], "title-lg": ["18px", { lineHeight: "26px", fontWeight: "600" }], "title-md": ["16px", { lineHeight: "24px", fontWeight: "600" }], "body-lg": ["16px", { lineHeight: "26px", fontWeight: "400" }], "body-md": ["14px", { lineHeight: "22px", fontWeight: "400" }], "body-sm": ["12px", { lineHeight: "18px", fontWeight: "400" }] }
} } };
</script>
<style>
  .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
  .tabular { font-variant-numeric: tabular-nums; }
</style>
</head>
