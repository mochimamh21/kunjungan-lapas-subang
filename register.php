<?php
// register.php
// LAPAS Subang Visitor Registration Form - Step 1: Data Pengunjung

// Include config
require_once 'config.php';

// Set title
$page_title = 'Pendaftaran Kunjungan - LAPAS Kelas IIA Subang';

// Initialize form data for display
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$step = max(1, min(3, $step)); // Clamp between 1-3
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "on-tertiary": "#ffffff",
                        "on-surface-variant": "#44474e",
                        "surface-container": "#eceef1",
                        "surface-container-highest": "#e0e3e6",
                        "secondary-container": "#fed65b",
                        "surface-container-low": "#f2f4f7",
                        "primary": "#00102d",
                        "on-primary-fixed-variant": "#33466d",
                        "on-tertiary-container": "#7e8ea6",
                        "surface-tint": "#4b5e86",
                        "secondary-fixed-dim": "#e9c349",
                        "surface-bright": "#f7f9fc",
                        "error": "#ba1a1a",
                        "on-tertiary-fixed-variant": "#38485d",
                        "surface-container-high": "#e6e8eb",
                        "surface-variant": "#e0e3e6",
                        "on-secondary": "#ffffff",
                        "on-surface": "#191c1e",
                        "tertiary": "#011225",
                        "on-secondary-container": "#745c00",
                        "on-secondary-fixed-variant": "#574500",
                        "outline": "#75777f",
                        "tertiary-container": "#17273b",
                        "inverse-primary": "#b3c6f4",
                        "tertiary-fixed": "#d3e4fe",
                        "surface-dim": "#d8dadd",
                        "on-error": "#ffffff",
                        "on-primary": "#ffffff",
                        "primary-fixed": "#d8e2ff",
                        "on-error-container": "#93000a",
                        "inverse-on-surface": "#eff1f4",
                        "on-secondary-fixed": "#241a00",
                        "outline-variant": "#c5c6cf",
                        "secondary": "#735c00",
                        "background": "#f7f9fc",
                        "surface": "#f7f9fc",
                        "error-container": "#ffdad6",
                        "on-tertiary-fixed": "#0b1c30",
                        "tertiary-fixed-dim": "#b7c8e1",
                        "on-background": "#191c1e",
                        "on-primary-container": "#7a8db8",
                        "inverse-surface": "#2d3133",
                        "on-primary-fixed": "#021a3f",
                        "surface-container-lowest": "#ffffff",
                        "primary-container": "#0f254a",
                        "primary-fixed-dim": "#b3c6f4",
                        "secondary-fixed": "#ffe088"
                    },
                    "borderRadius": {
                        "DEFAULT": "0.25rem",
                        "lg": "0.5rem",
                        "xl": "0.75rem",
                        "full": "9999px"
                    },
                    "spacing": {
                        "space-xl": "2.5rem",
                        "gutter-mobile": "1rem",
                        "gutter": "1.5rem",
                        "space-md": "1rem",
                        "margin-mobile": "1rem",
                        "space-sm": "0.5rem",
                        "space-xs": "0.25rem",
                        "space-lg": "1.5rem",
                        "margin": "2rem"
                    },
                    "fontFamily": {
                        "label-lg": ["Plus Jakarta Sans"],
                        "headline-lg-mobile": ["Plus Jakarta Sans"],
                        "label-md": ["Plus Jakarta Sans"],
                        "headline-xl": ["Plus Jakarta Sans"],
                        "headline-xl-mobile": ["Plus Jakarta Sans"],
                        "title-md": ["Plus Jakarta Sans"],
                        "body-lg": ["Plus Jakarta Sans"],
                        "headline-lg": ["Plus Jakarta Sans"],
                        "body-md": ["Plus Jakarta Sans"],
                        "headline-md": ["Plus Jakarta Sans"],
                        "title-lg": ["Plus Jakarta Sans"],
                        "label-sm": ["Plus Jakarta Sans"],
                        "headline-sm": ["Plus Jakarta Sans"],
                        "body-sm": ["Plus Jakarta Sans"]
                    },
                    "fontSize": {
                        "label-lg": ["14px", { "lineHeight": "20px", "letterSpacing": "0.01em", "fontWeight": "600" }],
                        "headline-lg-mobile": ["24px", { "lineHeight": "32px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                        "label-md": ["12px", { "lineHeight": "16px", "letterSpacing": "0.02em", "fontWeight": "600" }],
                        "headline-xl": ["40px", { "lineHeight": "48px", "letterSpacing": "-0.02em", "fontWeight": "800" }],
                        "headline-xl-mobile": ["28px", { "lineHeight": "36px", "letterSpacing": "-0.01em", "fontWeight": "800" }],
                        "title-md": ["16px", { "lineHeight": "24px", "fontWeight": "600" }],
                        "body-lg": ["16px", { "lineHeight": "26px", "fontWeight": "400" }],
                        "headline-lg": ["32px", { "lineHeight": "40px", "letterSpacing": "-0.015em", "fontWeight": "700" }],
                        "body-md": ["14px", { "lineHeight": "22px", "fontWeight": "400" }],
                        "headline-md": ["24px", { "lineHeight": "32px", "letterSpacing": "-0.01em", "fontWeight": "700" }],
                        "title-lg": ["18px", { "lineHeight": "26px", "fontWeight": "600" }],
                        "label-sm": ["10px", { "lineHeight": "14px", "letterSpacing": "0.05em", "fontWeight": "700" }],
                        "headline-sm": ["20px", { "lineHeight": "28px", "fontWeight": "600" }],
                        "body-sm": ["12px", { "lineHeight": "18px", "fontWeight": "400" }]
                    }
                }
            }
        };
    </script>
    <style>
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined';
            font-weight: normal;
            font-style: normal;
            font-size: inherit;
            display: inline-block;
            line-height: 1;
            text-transform: none;
            letter-spacing: normal;
            word-wrap: normal;
            white-space: nowrap;
            direction: ltr;
        }

        /* Smooth transitions for form steps */
        .form-step {
            display: none;
            animation: fadeIn 0.3s ease-in-out;
        }

        .form-step.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Input validation styles */
        input.invalid,
        select.invalid,
        textarea.invalid {
            border-color: #ba1a1a !important;
            background-color: rgba(186, 26, 26, 0.05) !important;
        }

        input.valid,
        select.valid,
        textarea.valid {
            border-color: #00102d !important;
        }

        /* Dynamic form row styling */
        .visitor-card {
            transition: all 0.3s ease;
        }

        .visitor-card:hover {
            box-shadow: 0 4px 12px rgba(0, 16, 45, 0.08);
        }

        .remove-visitor-btn {
            transition: all 0.2s ease;
        }

        .remove-visitor-btn:hover {
            transform: scale(1.05);
            color: #ba1a1a;
        }
    </style>
</head>
<body class="bg-background font-body-md text-on-surface antialiased">
    <!-- Header -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-primary text-on-primary shadow-lg">
        <div class="max-w-7xl mx-auto px-gutter py-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-2xl text-secondary-fixed">how_to_reg</span>
                <div>
                    <h1 class="font-title-lg text-title-lg font-bold text-white">LAPAS Kelas IIA Subang</h1>
                    <p class="font-body-sm text-body-sm text-on-primary-container">Pendaftaran Kunjungan Tatap Muka</p>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="w-full pt-24 pb-12 bg-surface min-h-screen">
        <div class="max-w-4xl mx-auto px-gutter-mobile lg:px-gutter">
            <!-- Progress Indicator -->
            <div class="mb-12">
                <div class="flex items-center justify-between mb-6">
                    <!-- Step 1 -->
                    <div class="flex flex-col items-center w-1/3">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center font-bold text-title-md transition-all <?php echo $step >= 1 ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant'; ?>">
                            <?php echo $step > 1 ? '<span class="material-symbols-outlined">check</span>' : '1'; ?>
                        </div>
                        <p class="font-body-sm text-body-sm mt-2 text-center <?php echo $step >= 1 ? 'text-primary font-bold' : 'text-on-surface-variant'; ?>">Data Pengunjung</p>
                    </div>

                    <!-- Line -->
                    <div class="w-1/3 h-1 mx-2 mb-8 <?php echo $step >= 2 ? 'bg-primary' : 'bg-surface-container'; ?> rounded-full transition-all"></div>

                    <!-- Step 2 -->
                    <div class="flex flex-col items-center w-1/3">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center font-bold text-title-md transition-all <?php echo $step >= 2 ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant'; ?>">
                            <?php echo $step > 2 ? '<span class="material-symbols-outlined">check</span>' : '2'; ?>
                        </div>
                        <p class="font-body-sm text-body-sm mt-2 text-center <?php echo $step >= 2 ? 'text-primary font-bold' : 'text-on-surface-variant'; ?>">Verifikasi WBP</p>
                    </div>

                    <!-- Line -->
                    <div class="w-1/3 h-1 mx-2 mb-8 <?php echo $step >= 3 ? 'bg-primary' : 'bg-surface-container'; ?> rounded-full transition-all"></div>

                    <!-- Step 3 -->
                    <div class="flex flex-col items-center w-1/3">
                        <div class="w-12 h-12 rounded-full flex items-center justify-center font-bold text-title-md transition-all <?php echo $step >= 3 ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface-variant'; ?>">
                            3
                        </div>
                        <p class="font-body-sm text-body-sm mt-2 text-center <?php echo $step >= 3 ? 'text-primary font-bold' : 'text-on-surface-variant'; ?>">Konfirmasi</p>
                    </div>
                </div>
            </div>

            <!-- Form Container -->
            <form id="registrationForm" method="POST" class="space-y-8">
                <!-- STEP 1: Data Pengunjung -->
                <div class="form-step active" id="step1">
                    <div class="bg-surface-container-lowest rounded-2xl shadow-md p-6 lg:p-8">
                        <!-- Step 1 Header -->
                        <div class="mb-8 flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-primary text-secondary-fixed flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-headline-sm">person_add</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary font-bold mb-1">Data Pengunjung</h2>
                                <p class="font-body-md text-body-md text-on-surface-variant">Masukkan informasi ketua rombongan dan pengunjung pengikut (maksimal 5 orang per rombongan)</p>
                            </div>
                        </div>

                        <!-- KETUA ROMBONGAN SECTION -->
                        <div class="mb-8 p-6 rounded-xl bg-primary/5 border-2 border-primary/10">
                            <div class="flex items-center gap-2 mb-6 pb-4 border-b-2 border-secondary-fixed/30">
                                <span class="material-symbols-outlined text-secondary-fixed text-headline-sm">star</span>
                                <h3 class="font-title-lg text-title-lg text-primary font-bold">Ketua Rombongan</h3>
                                <span class="font-label-sm text-label-sm text-secondary-fixed font-bold bg-secondary-fixed/20 px-2 py-1 rounded-full ml-auto">Wajib Diisi</span>
                            </div>

                            <div class="space-y-6">
                                <!-- Nama Lengkap -->
                                <div>
                                    <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                                        Nama Lengkap <span class="text-error">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="ketua_nama"
                                        id="ketua_nama"
                                        placeholder="Masukkan nama lengkap sesuai KTP"
                                        class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
                                        required
                                    >
                                    <span class="hidden error-message text-error font-body-sm text-body-sm mt-1"></span>
                                </div>

                                <!-- NIK -->
                                <div>
                                    <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                                        NIK (e-KTP) <span class="text-error">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        name="ketua_nik"
                                        id="ketua_nik"
                                        placeholder="Masukkan 16 digit NIK"
                                        maxlength="16"
                                        inputmode="numeric"
                                        class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
                                        required
                                    >
                                    <span class="hidden error-message text-error font-body-sm text-body-sm mt-1"></span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <!-- WhatsApp -->
                                    <div>
                                        <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                                            No. WhatsApp <span class="text-error">*</span>
                                        </label>
                                        <input
                                            type="tel"
                                            name="ketua_whatsapp"
                                            id="ketua_whatsapp"
                                            placeholder="Contoh: 0812345678"
                                            inputmode="numeric"
                                            class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
                                            required
                                        >
                                        <span class="hidden error-message text-error font-body-sm text-body-sm mt-1"></span>
                                    </div>

                                    <!-- Hubungan -->
                                    <div>
                                        <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                                            Hubungan dengan WBP <span class="text-error">*</span>
                                        </label>
                                        <select
                                            name="ketua_hubungan"
                                            id="ketua_hubungan"
                                            class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
                                            required
                                        >
                                            <option value="">-- Pilih Hubungan --</option>
                                            <option value="istri">Istri</option>
                                            <option value="suami">Suami</option>
                                            <option value="anak">Anak</option>
                                            <option value="ayah">Ayah</option>
                                            <option value="ibu">Ibu</option>
                                            <option value="kakak">Kakak</option>
                                            <option value="adik">Adik</option>
                                            <option value="kakek">Kakek</option>
                                            <option value="nenek">Nenek</option>
                                            <option value="sepupu">Sepupu</option>
                                            <option value="tante">Tante</option>
                                            <option value="paman">Paman</option>
                                            <option value="kerabat">Kerabat Jauh</option>
                                            <option value="lainnya">Lainnya</option>
                                        </select>
                                        <span class="hidden error-message text-error font-body-sm text-body-sm mt-1"></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- PENGUNJUNG PENGIKUT SECTION -->
                        <div class="space-y-6">
                            <div class="flex items-center justify-between pb-4 border-b-2 border-surface-container">
                                <div class="flex items-center gap-2">
                                    <span class="material-symbols-outlined text-primary text-headline-sm">group</span>
                                    <h3 class="font-title-lg text-title-lg text-primary font-bold">Pengunjung Pengikut</h3>
                                </div>
                                <span class="font-label-md text-label-md text-on-surface-variant font-semibold">
                                    <span id="visitor-count">0</span>/5 orang
                                </span>
                            </div>

                            <!-- Dynamic Visitor Cards Container -->
                            <div id="visitorsContainer" class="space-y-4">
                                <!-- Visitor cards will be added here dynamically -->
                            </div>

                            <!-- Add Visitor Button -->
                            <button
                                type="button"
                                id="addVisitorBtn"
                                class="w-full py-4 px-4 rounded-xl border-2 border-dashed border-primary text-primary font-label-lg text-label-lg font-bold hover:bg-primary/5 transition-all flex items-center justify-center gap-2 mt-6"
                            >
                                <span class="material-symbols-outlined">add_circle</span>
                                <span>Tambah Pengunjung (Maksimal 5 orang)</span>
                            </button>
                        </div>

                        <!-- Info Box -->
                        <div class="mt-8 p-4 rounded-xl bg-secondary-fixed/10 border border-secondary-fixed/30 flex items-start gap-3">
                            <span class="material-symbols-outlined text-secondary-fixed shrink-0 mt-0.5">info</span>
                            <p class="font-body-sm text-body-sm text-on-surface">
                                <strong>Catatan:</strong> Data pengunjung akan diverifikasi dengan database SDP Pusat. Pastikan nama lengkap dan NIK sesuai dengan dokumen KTP elektronik asli.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- STEP 2: Verifikasi WBP (Placeholder) -->
                <div class="form-step" id="step2">
                    <div class="bg-surface-container-lowest rounded-2xl shadow-md p-6 lg:p-8">
                        <div class="mb-8 flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-primary-container text-secondary-fixed flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-headline-sm">verified_user</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary font-bold mb-1">Verifikasi WBP</h2>
                                <p class="font-body-md text-body-md text-on-surface-variant">Pilih Warga Binaan Pemasyarakatan (WBP) yang akan dikunjungi</p>
                            </div>
                        </div>

                        <!-- Placeholder Content -->
                        <div class="p-8 rounded-xl bg-surface-container-low border-2 border-dashed border-surface-container-high flex flex-col items-center justify-center text-center py-16">
                            <span class="material-symbols-outlined text-6xl text-surface-container-high mb-4">schedule</span>
                            <p class="font-body-md text-body-md text-on-surface-variant">Konten Step 2 akan diisi pada Task 4</p>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Konfirmasi (Placeholder) -->
                <div class="form-step" id="step3">
                    <div class="bg-surface-container-lowest rounded-2xl shadow-md p-6 lg:p-8">
                        <div class="mb-8 flex items-start gap-4">
                            <div class="w-12 h-12 rounded-xl bg-secondary-fixed text-on-secondary-fixed flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-headline-sm">assignment_turned_in</span>
                            </div>
                            <div>
                                <h2 class="font-headline-md text-headline-md text-primary font-bold mb-1">Konfirmasi Data</h2>
                                <p class="font-body-md text-body-md text-on-surface-variant">Periksa kembali semua data sebelum mengirimkan formulir</p>
                            </div>
                        </div>

                        <!-- Placeholder Content -->
                        <div class="p-8 rounded-xl bg-surface-container-low border-2 border-dashed border-surface-container-high flex flex-col items-center justify-center text-center py-16">
                            <span class="material-symbols-outlined text-6xl text-surface-container-high mb-4">check_circle</span>
                            <p class="font-body-md text-body-md text-on-surface-variant">Konten Step 3 akan diisi pada Task 4</p>
                        </div>
                    </div>
                </div>

                <!-- Form Navigation Buttons -->
                <div class="flex gap-4 justify-between pt-8">
                    <button
                        type="button"
                        id="prevBtn"
                        onclick="changeStep(-1)"
                        class="px-6 py-3 rounded-lg border-2 border-primary text-primary font-label-lg text-label-lg font-bold hover:bg-primary/5 transition-all flex items-center gap-2"
                        style="display: none;"
                    >
                        <span class="material-symbols-outlined">arrow_back</span>
                        <span>Kembali</span>
                    </button>

                    <div class="ml-auto flex gap-4">
                        <button
                            type="button"
                            id="nextBtn"
                            onclick="changeStep(1)"
                            class="px-6 py-3 rounded-lg bg-primary text-on-primary font-label-lg text-label-lg font-bold hover:bg-primary-container transition-all flex items-center gap-2"
                        >
                            <span>Lanjutkan</span>
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer class="w-full bg-primary text-on-primary py-8 mt-16">
        <div class="max-w-7xl mx-auto px-gutter text-center font-body-sm text-body-sm text-on-primary-container">
            <p>© 2025 LAPAS Kelas IIA Subang - Kementerian Imigrasi dan Pemasyarakatan RI</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        // Current step state
        let currentStep = 1;
        let visitors = [];
        const maxVisitors = 5;

        // Initialize form on page load
        document.addEventListener('DOMContentLoaded', function() {
            initializeForm();
            setupEventListeners();
        });

        // Initialize form
        function initializeForm() {
            updateStepDisplay();
            updateButtonStates();
        }

        // Setup event listeners
        function setupEventListeners() {
            document.getElementById('addVisitorBtn').addEventListener('click', addVisitor);

            // Input validation listeners
            document.getElementById('ketua_nama').addEventListener('change', validateField);
            document.getElementById('ketua_nik').addEventListener('change', validateField);
            document.getElementById('ketua_whatsapp').addEventListener('change', validateField);
            document.getElementById('ketua_hubungan').addEventListener('change', validateField);
            document.getElementById('ketua_nik').addEventListener('input', formatNIK);
            document.getElementById('ketua_whatsapp').addEventListener('input', formatPhone);
        }

        // Add new visitor card
        function addVisitor() {
            if (visitors.length >= maxVisitors) {
                alert('Sudah mencapai maksimal 5 pengunjung!');
                return;
            }

            const visitorNumber = visitors.length + 1;
            const visitorId = 'visitor_' + visitorNumber;

            const visitorCard = document.createElement('div');
            visitorCard.id = visitorId;
            visitorCard.className = 'visitor-card p-6 rounded-xl bg-surface-bright border-2 border-surface-container-high space-y-4';
            visitorCard.innerHTML = `
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-surface-container">
                    <h4 class="font-label-lg text-label-lg text-primary font-bold">Pengunjung #${visitorNumber}</h4>
                    <button
                        type="button"
                        onclick="removeVisitor('${visitorId}')"
                        class="remove-visitor-btn material-symbols-outlined text-error hover:text-error/80 transition-colors"
                    >close</button>
                </div>

                <div>
                    <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                        Nama Lengkap <span class="text-error">*</span>
                    </label>
                    <input
                        type="text"
                        name="visitor_${visitorNumber}_nama"
                        placeholder="Masukkan nama lengkap"
                        class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all visitor-input"
                    >
                </div>

                <div>
                    <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                        NIK (e-KTP) <span class="text-error">*</span>
                    </label>
                    <input
                        type="text"
                        name="visitor_${visitorNumber}_nik"
                        placeholder="Masukkan 16 digit NIK"
                        maxlength="16"
                        inputmode="numeric"
                        class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all visitor-input"
                    >
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                            No. WhatsApp
                        </label>
                        <input
                            type="tel"
                            name="visitor_${visitorNumber}_whatsapp"
                            placeholder="Opsional"
                            inputmode="numeric"
                            class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all"
                        >
                    </div>

                    <div>
                        <label class="block font-label-lg text-label-lg font-bold text-primary mb-2">
                            Hubungan dengan WBP <span class="text-error">*</span>
                        </label>
                        <select
                            name="visitor_${visitorNumber}_hubungan"
                            class="w-full px-4 py-3 rounded-lg border-2 border-surface-container font-body-md text-body-md focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all visitor-input"
                        >
                            <option value="">-- Pilih --</option>
                            <option value="istri">Istri</option>
                            <option value="suami">Suami</option>
                            <option value="anak">Anak</option>
                            <option value="ayah">Ayah</option>
                            <option value="ibu">Ibu</option>
                            <option value="kakak">Kakak</option>
                            <option value="adik">Adik</option>
                            <option value="kakek">Kakek</option>
                            <option value="nenek">Nenek</option>
                            <option value="sepupu">Sepupu</option>
                            <option value="tante">Tante</option>
                            <option value="paman">Paman</option>
                            <option value="kerabat">Kerabat Jauh</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                </div>
            `;

            document.getElementById('visitorsContainer').appendChild(visitorCard);
            visitors.push({ id: visitorId, number: visitorNumber });
            updateVisitorCount();
            updateAddButtonState();
        }

        // Remove visitor card
        function removeVisitor(visitorId) {
            const element = document.getElementById(visitorId);
            if (element) {
                element.remove();
                visitors = visitors.filter(v => v.id !== visitorId);
                updateVisitorCount();
                updateAddButtonState();
            }
        }

        // Update visitor count display
        function updateVisitorCount() {
            document.getElementById('visitor-count').textContent = visitors.length;
        }

        // Update add button state
        function updateAddButtonState() {
            const addBtn = document.getElementById('addVisitorBtn');
            if (visitors.length >= maxVisitors) {
                addBtn.disabled = true;
                addBtn.classList.add('opacity-50', 'cursor-not-allowed');
                addBtn.classList.remove('hover:bg-primary/5');
            } else {
                addBtn.disabled = false;
                addBtn.classList.remove('opacity-50', 'cursor-not-allowed');
                addBtn.classList.add('hover:bg-primary/5');
            }
        }

        // Change step
        function changeStep(direction) {
            const newStep = currentStep + direction;

            // Validate current step before proceeding
            if (direction > 0 && currentStep === 1) {
                if (!validateStep1()) {
                    return;
                }
            }

            if (newStep >= 1 && newStep <= 3) {
                currentStep = newStep;
                updateStepDisplay();
                updateButtonStates();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        }

        // Update step display
        function updateStepDisplay() {
            // Hide all steps
            document.querySelectorAll('.form-step').forEach(step => {
                step.classList.remove('active');
            });

            // Show current step
            document.getElementById('step' + currentStep).classList.add('active');
        }

        // Update button states
        function updateButtonStates() {
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');

            if (currentStep === 1) {
                prevBtn.style.display = 'none';
                nextBtn.innerHTML = '<span>Lanjutkan</span><span class="material-symbols-outlined">arrow_forward</span>';
            } else if (currentStep === 3) {
                prevBtn.style.display = 'flex';
                nextBtn.innerHTML = '<span>Kirim Formulir</span><span class="material-symbols-outlined">send</span>';
            } else {
                prevBtn.style.display = 'flex';
                nextBtn.innerHTML = '<span>Lanjutkan</span><span class="material-symbols-outlined">arrow_forward</span>';
            }

            nextBtn.onclick = currentStep === 3 ? submitForm : () => changeStep(1);
        }

        // Validate step 1
        function validateStep1() {
            let isValid = true;
            const requiredFields = ['ketua_nama', 'ketua_nik', 'ketua_whatsapp', 'ketua_hubungan'];

            requiredFields.forEach(fieldId => {
                if (!validateField({ target: document.getElementById(fieldId) })) {
                    isValid = false;
                }
            });

            return isValid;
        }

        // Validate individual field
        function validateField(event) {
            const field = event.target;
            const value = field.value.trim();
            let isValid = true;
            let errorMsg = '';

            if (field.name.includes('_nama')) {
                if (!value) {
                    isValid = false;
                    errorMsg = 'Nama tidak boleh kosong';
                } else if (value.length < 3) {
                    isValid = false;
                    errorMsg = 'Nama minimal 3 karakter';
                }
            } else if (field.name.includes('_nik')) {
                if (!value) {
                    isValid = false;
                    errorMsg = 'NIK tidak boleh kosong';
                } else if (!/^\d{16}$/.test(value)) {
                    isValid = false;
                    errorMsg = 'NIK harus 16 digit angka';
                }
            } else if (field.name.includes('_whatsapp')) {
                if (value && !/^(\+62|0)\d{9,12}$/.test(value)) {
                    isValid = false;
                    errorMsg = 'Format WhatsApp tidak valid (contoh: 0812345678)';
                }
            } else if (field.name.includes('_hubungan')) {
                if (!value) {
                    isValid = false;
                    errorMsg = 'Hubungan harus dipilih';
                }
            }

            // Update field styling
            field.classList.remove('valid', 'invalid');
            if (value || field.name.includes('ketua')) {
                field.classList.add(isValid ? 'valid' : 'invalid');
            }

            // Show/hide error message
            const errorElement = field.parentElement.querySelector('.error-message');
            if (errorElement) {
                if (!isValid) {
                    errorElement.textContent = errorMsg;
                    errorElement.classList.remove('hidden');
                } else {
                    errorElement.classList.add('hidden');
                }
            }

            return isValid;
        }

        // Format NIK input
        function formatNIK(event) {
            let value = event.target.value.replace(/\D/g, '').slice(0, 16);
            event.target.value = value;
        }

        // Format phone input
        function formatPhone(event) {
            let value = event.target.value.replace(/\D/g, '');
            if (value.startsWith('62')) {
                value = '0' + value.slice(2);
            }
            event.target.value = value.slice(0, 13);
        }

        // Submit form
        function submitForm() {
            alert('Formulir akan diproses di Task 4. Data Step 1 berhasil dikumpulkan!');
            console.log('Form data collected. Ready for Steps 2 & 3 implementation.');
        }
    </script>
</body>
</html>
