<?php
// ============================================================
// FILE   : index.php
// FUNGSI : Halaman utama aplikasi - Dashboard, Form CRUD,
//          dan Tabel Data Inventaris Aset
// ============================================================

require_once 'config/database.php';

// --- Ambil pesan status dari redirect proses.php ---
$statusPesan = isset($_GET['status']) ? trim($_GET['status']) : '';
$pesanTeks   = isset($_GET['pesan'])  ? htmlspecialchars(urldecode($_GET['pesan'])) : '';
$formMode    = isset($_GET['form'])   ? trim($_GET['form'])   : '';
$editId      = isset($_GET['id'])     ? (int)$_GET['id']      : 0;

// --- Tentukan mode form: '' (tutup), 'tambah', atau 'edit' ---
$tampilkanForm  = false;
$modeTambah     = false;
$modeEdit       = false;
$dataEdit       = null;

if ($formMode === 'tambah') {
    $tampilkanForm = true;
    $modeTambah    = true;
} elseif ($formMode === 'edit' && $editId > 0) {
    // Ambil data aset untuk di-edit
    $qEdit = $koneksi->query("SELECT * FROM aset WHERE id = $editId LIMIT 1");
    if ($qEdit && $qEdit->num_rows > 0) {
        $dataEdit      = $qEdit->fetch_assoc();
        $tampilkanForm = true;
        $modeEdit      = true;
    }
}

// --- Ambil semua data aset (untuk tabel) ---
$qAset = $koneksi->query(
    "SELECT * FROM aset ORDER BY created_at DESC"
);
$daftarAset = [];
if ($qAset) {
    while ($row = $qAset->fetch_assoc()) {
        $daftarAset[] = $row;
    }
}
$totalAset = count($daftarAset);

// --- Hitung ringkasan untuk dashboard cards ---
$totalBarang  = 0;
$totalBaik    = 0;
$totalRR      = 0;  // Rusak Ringan
$totalRB      = 0;  // Rusak Berat
$totalPerKat  = []; // Jumlah aset per kategori

foreach ($daftarAset as $aset) {
    $totalBarang += $aset['jumlah'];
    if ($aset['kondisi'] === 'Baik')         $totalBaik++;
    if ($aset['kondisi'] === 'Rusak Ringan') $totalRR++;
    if ($aset['kondisi'] === 'Rusak Berat')  $totalRB++;
    $kat = $aset['kategori'];
    if (!isset($totalPerKat[$kat])) $totalPerKat[$kat] = 0;
    $totalPerKat[$kat]++;
}
arsort($totalPerKat);

// --- Daftar pilihan kategori ---
$listKategori = [
    'Furnitur',
    'Elektronik',
    'Alat Tulis & Kantor',
    'Peralatan Olahraga',
    'Peralatan Laboratorium',
    'Peralatan Kebersihan',
    'Lainnya',
];

// --- Daftar pilihan kondisi ---
$listKondisi = ['Baik', 'Rusak Ringan', 'Rusak Berat'];

// --- Helper: dapatkan nilai lama jika ada (untuk re-populate form) ---
function nilaiLama(string $key, array $data = []): string {
    return isset($data[$key]) ? htmlspecialchars($data[$key], ENT_QUOTES) : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Aplikasi Inventaris Manajemen Aset Kantor Sekolah">
    <meta name="author" content="Tim IT Sekolah">
    <title>Inventaris Aset &mdash; Manajemen Aset Kantor Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- ============================================================
     HEADER
     ============================================================ -->
<header class="site-header">
    <div class="header-inner container">

        <!-- Logo + Identitas Sekolah -->
        <div class="header-brand">
            <div class="logo-wrapper" title="Klik untuk upload logo sekolah">
                <!-- PLACEHOLDER LOGO SEKOLAH -->
                <!-- Ganti src dengan path logo sekolah Anda, contoh: src="assets/logo-sekolah.png" -->
                <div class="logo-placeholder" aria-label="Logo Sekolah">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
                        <rect width="64" height="64" rx="16" fill="#1e3a5f"/>
                        <path d="M32 10L8 24v4h4v22h10V36h10v14h10V28h4v-4L32 10z" fill="#60a5fa"/>
                        <path d="M26 36h12v14H26z" fill="#1e3a5f"/>
                        <circle cx="32" cy="20" r="4" fill="#f0f9ff"/>
                    </svg>
                </div>
            </div>
            <div class="brand-info">
                <span class="brand-app-name">Inventaris Aset</span>
                <span class="brand-school-name">SMA Negeri 1 Contoh Kota</span>
                <!-- Ganti dengan nama sekolah Anda -->
            </div>
        </div>

        <!-- Navigasi / Meta Info -->
        <nav class="header-nav" aria-label="Navigasi Utama">
            <div class="nav-info">
                <span class="nav-badge">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <?php echo date('d F Y'); ?>
                </span>
                <span class="nav-badge nav-badge--accent">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7H4a2 2 0 00-2 2v6a2 2 0 002 2h16a2 2 0 002-2V9a2 2 0 00-2-2z"/><circle cx="16" cy="13" r="2"/><path d="M6 13h4"/></svg>
                    <?php echo $totalAset; ?> Jenis Aset
                </span>
            </div>
            <button class="btn btn-primary btn-tambah-header" id="btnTambahHeader" onclick="bukaFormTambah()">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Aset
            </button>
        </nav>

    </div>
</header>

<!-- ============================================================
     KONTEN UTAMA
     ============================================================ -->
<main class="site-main container" id="mainContent">

    <!-- --------------------------------------------------------
         NOTIFIKASI / ALERT
         -------------------------------------------------------- -->
    <?php if (!empty($statusPesan) && !empty($pesanTeks)): ?>
    <div class="alert alert--<?php echo htmlspecialchars($statusPesan); ?>" id="alertPesan" role="alert" aria-live="polite">
        <span class="alert-icon">
            <?php if ($statusPesan === 'sukses'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <?php elseif ($statusPesan === 'error'): ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?php else: ?>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            <?php endif; ?>
        </span>
        <span class="alert-text"><?php echo $pesanTeks; ?></span>
        <button class="alert-close" onclick="tutupAlert()" aria-label="Tutup notifikasi">&times;</button>
    </div>
    <?php endif; ?>

    <!-- --------------------------------------------------------
         SECTION: DASHBOARD CARDS (Ringkasan Statistik)
         -------------------------------------------------------- -->
    <section class="section-dashboard" aria-labelledby="judulDashboard">
        <h2 class="section-title" id="judulDashboard">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            Ringkasan Inventaris
        </h2>

        <div class="cards-grid">

            <!-- Card: Total Jenis Aset -->
            <article class="stat-card stat-card--navy">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Total Jenis Aset</p>
                    <p class="stat-card__value"><?php echo $totalAset; ?></p>
                    <p class="stat-card__sub"><?php echo number_format($totalBarang); ?> unit total barang</p>
                </div>
            </article>

            <!-- Card: Kondisi Baik -->
            <article class="stat-card stat-card--baik">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Kondisi Baik</p>
                    <p class="stat-card__value"><?php echo $totalBaik; ?></p>
                    <p class="stat-card__sub">
                        <?php echo $totalAset > 0 ? round(($totalBaik / $totalAset) * 100) : 0; ?>% dari total aset
                    </p>
                </div>
            </article>

            <!-- Card: Rusak Ringan -->
            <article class="stat-card stat-card--rr">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Rusak Ringan</p>
                    <p class="stat-card__value"><?php echo $totalRR; ?></p>
                    <p class="stat-card__sub">Perlu perhatian segera</p>
                </div>
            </article>

            <!-- Card: Rusak Berat -->
            <article class="stat-card stat-card--rb">
                <div class="stat-card__icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div class="stat-card__body">
                    <p class="stat-card__label">Rusak Berat</p>
                    <p class="stat-card__value"><?php echo $totalRB; ?></p>
                    <p class="stat-card__sub">Perlu penanganan khusus</p>
                </div>
            </article>

        </div><!-- /.cards-grid -->

        <!-- Progress Bar Kondisi -->
        <?php if ($totalAset > 0): ?>
        <div class="kondisi-progress-wrapper">
            <p class="kondisi-progress-label">Distribusi Kondisi Aset</p>
            <div class="kondisi-progress-bar" role="img" aria-label="Diagram kondisi aset">
                <?php
                    $pctBaik = ($totalBaik / $totalAset) * 100;
                    $pctRR   = ($totalRR   / $totalAset) * 100;
                    $pctRB   = ($totalRB   / $totalAset) * 100;
                ?>
                <?php if ($pctBaik > 0): ?>
                <div class="progress-seg progress-seg--baik" style="width:<?php echo $pctBaik; ?>%"
                     title="Baik: <?php echo $totalBaik; ?> (<?php echo round($pctBaik); ?>%)">
                    <?php if ($pctBaik > 8): ?><?php echo round($pctBaik); ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($pctRR > 0): ?>
                <div class="progress-seg progress-seg--rr" style="width:<?php echo $pctRR; ?>%"
                     title="Rusak Ringan: <?php echo $totalRR; ?> (<?php echo round($pctRR); ?>%)">
                    <?php if ($pctRR > 8): ?><?php echo round($pctRR); ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($pctRB > 0): ?>
                <div class="progress-seg progress-seg--rb" style="width:<?php echo $pctRB; ?>%"
                     title="Rusak Berat: <?php echo $totalRB; ?> (<?php echo round($pctRB); ?>%)">
                    <?php if ($pctRB > 8): ?><?php echo round($pctRB); ?>%<?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <div class="kondisi-progress-legend">
                <span class="legend-item"><span class="legend-dot legend-dot--baik"></span>Baik (<?php echo $totalBaik; ?>)</span>
                <span class="legend-item"><span class="legend-dot legend-dot--rr"></span>Rusak Ringan (<?php echo $totalRR; ?>)</span>
                <span class="legend-item"><span class="legend-dot legend-dot--rb"></span>Rusak Berat (<?php echo $totalRB; ?>)</span>
            </div>
        </div>
        <?php endif; ?>

    </section><!-- /.section-dashboard -->

    <!-- --------------------------------------------------------
         SECTION: FORM TAMBAH / EDIT ASET
         -------------------------------------------------------- -->
    <section class="section-form <?php echo $tampilkanForm ? 'form-terbuka' : ''; ?>" id="sectionForm" aria-labelledby="judulForm">

        <div class="form-card" id="formCard">
            <div class="form-card__header">
                <h2 class="form-card__title" id="judulForm">
                    <?php if ($modeEdit): ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        Edit Data Aset
                    <?php else: ?>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Tambah Aset Baru
                    <?php endif; ?>
                </h2>
                <button class="btn-close-form" onclick="tutupForm()" aria-label="Tutup form" title="Tutup form">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form action="proses.php" method="POST" id="formAset" novalidate>
                <!-- Field tersembunyi untuk aksi dan ID -->
                <input type="hidden" name="aksi" id="inputAksi" value="<?php echo $modeEdit ? 'edit' : 'tambah'; ?>">
                <?php if ($modeEdit && $dataEdit): ?>
                <input type="hidden" name="id" value="<?php echo $dataEdit['id']; ?>">
                <?php endif; ?>

                <div class="form-grid">

                    <!-- Kode Aset -->
                    <div class="form-group">
                        <label for="kode_aset" class="form-label">
                            Kode Aset <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="kode_aset"
                            name="kode_aset"
                            class="form-input"
                            placeholder="cth: AST-2024-016"
                            maxlength="30"
                            value="<?php echo $modeEdit ? nilaiLama('kode_aset', $dataEdit) : ''; ?>"
                            autocomplete="off"
                            required
                        >
                        <span class="form-hint">Kode unik pengenal aset (maks. 30 karakter)</span>
                        <span class="form-error" id="err_kode_aset"></span>
                    </div>

                    <!-- Nama Aset -->
                    <div class="form-group">
                        <label for="nama_aset" class="form-label">
                            Nama Aset <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="nama_aset"
                            name="nama_aset"
                            class="form-input"
                            placeholder="cth: Proyektor Epson EB-X51"
                            maxlength="150"
                            value="<?php echo $modeEdit ? nilaiLama('nama_aset', $dataEdit) : ''; ?>"
                            autocomplete="off"
                            required
                        >
                        <span class="form-hint">Nama lengkap aset termasuk merek/tipe</span>
                        <span class="form-error" id="err_nama_aset"></span>
                    </div>

                    <!-- Kategori -->
                    <div class="form-group">
                        <label for="kategori" class="form-label">
                            Kategori <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <select id="kategori" name="kategori" class="form-select" required>
                            <option value="" disabled <?php echo !$modeEdit ? 'selected' : ''; ?>>-- Pilih Kategori --</option>
                            <?php foreach ($listKategori as $kat): ?>
                            <option value="<?php echo $kat; ?>"
                                <?php echo ($modeEdit && $dataEdit['kategori'] === $kat) ? 'selected' : ''; ?>>
                                <?php echo $kat; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-error" id="err_kategori"></span>
                    </div>

                    <!-- Jumlah -->
                    <div class="form-group">
                        <label for="jumlah" class="form-label">
                            Jumlah (unit) <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="number"
                            id="jumlah"
                            name="jumlah"
                            class="form-input"
                            placeholder="cth: 10"
                            min="1"
                            max="9999"
                            value="<?php echo $modeEdit ? nilaiLama('jumlah', $dataEdit) : ''; ?>"
                            required
                        >
                        <span class="form-hint">Masukkan jumlah unit barang</span>
                        <span class="form-error" id="err_jumlah"></span>
                    </div>

                    <!-- Kondisi -->
                    <div class="form-group">
                        <label for="kondisi" class="form-label">
                            Kondisi Barang <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <select id="kondisi" name="kondisi" class="form-select" required>
                            <option value="" disabled <?php echo !$modeEdit ? 'selected' : ''; ?>>-- Pilih Kondisi --</option>
                            <?php foreach ($listKondisi as $knd): ?>
                            <option value="<?php echo $knd; ?>"
                                <?php echo ($modeEdit && $dataEdit['kondisi'] === $knd) ? 'selected' : ''; ?>>
                                <?php echo $knd; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-error" id="err_kondisi"></span>
                    </div>

                    <!-- Lokasi Ruangan -->
                    <div class="form-group">
                        <label for="lokasi_ruangan" class="form-label">
                            Lokasi Ruangan <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="text"
                            id="lokasi_ruangan"
                            name="lokasi_ruangan"
                            class="form-input"
                            placeholder="cth: Lab Komputer, Ruang Kelas 9A"
                            maxlength="100"
                            value="<?php echo $modeEdit ? nilaiLama('lokasi_ruangan', $dataEdit) : ''; ?>"
                            autocomplete="off"
                            required
                        >
                        <span class="form-hint">Lokasi/ruangan tempat aset berada</span>
                        <span class="form-error" id="err_lokasi_ruangan"></span>
                    </div>

                    <!-- Tanggal Masuk -->
                    <div class="form-group">
                        <label for="tanggal_masuk" class="form-label">
                            Tanggal Masuk <span class="required-mark" aria-hidden="true">*</span>
                        </label>
                        <input
                            type="date"
                            id="tanggal_masuk"
                            name="tanggal_masuk"
                            class="form-input"
                            max="<?php echo date('Y-m-d'); ?>"
                            value="<?php echo $modeEdit ? nilaiLama('tanggal_masuk', $dataEdit) : ''; ?>"
                            required
                        >
                        <span class="form-hint">Tanggal aset diterima/dicatat</span>
                        <span class="form-error" id="err_tanggal_masuk"></span>
                    </div>

                    <!-- Keterangan (opsional, span 2 kolom) -->
                    <div class="form-group form-group--full">
                        <label for="keterangan" class="form-label">
                            Keterangan <span class="optional-mark">(Opsional)</span>
                        </label>
                        <textarea
                            id="keterangan"
                            name="keterangan"
                            class="form-textarea"
                            rows="3"
                            placeholder="Tuliskan keterangan tambahan, catatan kondisi, riwayat perbaikan, dll."
                            maxlength="500"
                        ><?php echo $modeEdit ? nilaiLama('keterangan', $dataEdit) : ''; ?></textarea>
                        <span class="form-hint">Maks. 500 karakter</span>
                    </div>

                </div><!-- /.form-grid -->

                <div class="form-actions">
                    <button type="button" class="btn btn-ghost" onclick="tutupForm()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitForm">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 01-2-2V5a2 2 0 012-2h11l5 5v14a2 2 0 01-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        <?php echo $modeEdit ? 'Simpan Perubahan' : 'Tambah Aset'; ?>
                    </button>
                </div>

            </form>
        </div><!-- /.form-card -->

    </section><!-- /.section-form -->

    <!-- --------------------------------------------------------
         SECTION: TABEL DATA INVENTARIS
         -------------------------------------------------------- -->
    <section class="section-tabel" aria-labelledby="judulTabel">

        <div class="tabel-header">
            <h2 class="section-title" id="judulTabel">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                Data Inventaris Aset
            </h2>
            <div class="tabel-toolbar">
                <!-- Search Real-time -->
                <div class="search-wrapper">
                    <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input
                        type="search"
                        id="inputSearch"
                        class="form-input search-input"
                        placeholder="Cari aset, kode, lokasi, kategori..."
                        autocomplete="off"
                        aria-label="Cari data aset"
                    >
                    <button class="search-clear" id="btnClearSearch" onclick="bersihkanSearch()" style="display:none;" aria-label="Hapus pencarian">&times;</button>
                </div>
                <!-- Tombol Tambah (alternatif) -->
                <button class="btn btn-primary btn-sm" onclick="bukaFormTambah()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Tambah
                </button>
            </div>
        </div>

        <!-- Keterangan jumlah hasil -->
        <p class="tabel-info" id="infoJumlah">
            Menampilkan <strong id="jmlTampil"><?php echo $totalAset; ?></strong> dari <strong><?php echo $totalAset; ?></strong> data aset
        </p>

        <div class="tabel-wrapper" role="region" aria-label="Tabel data aset" tabindex="0">
            <table class="data-table" id="tabelAset">
                <thead>
                    <tr>
                        <th scope="col" class="col-no">No.</th>
                        <th scope="col" class="col-kode">Kode Aset</th>
                        <th scope="col" class="col-nama">Nama Aset</th>
                        <th scope="col" class="col-kategori">Kategori</th>
                        <th scope="col" class="col-jumlah">Jumlah</th>
                        <th scope="col" class="col-kondisi">Kondisi</th>
                        <th scope="col" class="col-lokasi">Lokasi Ruangan</th>
                        <th scope="col" class="col-tanggal">Tgl. Masuk</th>
                        <th scope="col" class="col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="bodyTabel">

                    <?php if (empty($daftarAset)): ?>
                    <tr class="baris-kosong">
                        <td colspan="9">
                            <div class="empty-state">
                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                                <p>Belum ada data aset yang tersimpan.</p>
                                <button class="btn btn-primary btn-sm" onclick="bukaFormTambah()">Tambah Aset Pertama</button>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php $nomor = 1; foreach ($daftarAset as $aset): ?>

                    <?php
                        // Tentukan kelas CSS untuk badge kondisi
                        $badgeClass = '';
                        switch ($aset['kondisi']) {
                            case 'Baik':         $badgeClass = 'badge--baik'; break;
                            case 'Rusak Ringan': $badgeClass = 'badge--rr';   break;
                            case 'Rusak Berat':  $badgeClass = 'badge--rb';   break;
                        }
                        // Format tanggal ke bahasa Indonesia
                        $tgl = new DateTime($aset['tanggal_masuk']);
                        $bulanInd = [
                            '01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr',
                            '05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agt',
                            '09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'
                        ];
                        $tglFormatted = $tgl->format('d') . ' ' . $bulanInd[$tgl->format('m')] . ' ' . $tgl->format('Y');

                        // Keterangan tooltip
                        $keteranganEsc = htmlspecialchars($aset['keterangan'] ?? '', ENT_QUOTES);
                    ?>

                    <tr class="baris-aset" data-searchable="<?php
                        echo strtolower(
                            $aset['kode_aset'] . ' ' .
                            $aset['nama_aset'] . ' ' .
                            $aset['kategori'] . ' ' .
                            $aset['kondisi'] . ' ' .
                            $aset['lokasi_ruangan']
                        );
                    ?>">
                        <td class="col-no td-center"><?php echo $nomor++; ?></td>
                        <td class="col-kode">
                            <code class="kode-aset"><?php echo htmlspecialchars($aset['kode_aset']); ?></code>
                        </td>
                        <td class="col-nama">
                            <div class="nama-aset-wrapper">
                                <span class="nama-aset-text"><?php echo htmlspecialchars($aset['nama_aset']); ?></span>
                                <?php if (!empty($aset['keterangan'])): ?>
                                <span class="tooltip-trigger" title="<?php echo $keteranganEsc; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="col-kategori">
                            <span class="kategori-tag"><?php echo htmlspecialchars($aset['kategori']); ?></span>
                        </td>
                        <td class="col-jumlah td-center">
                            <span class="jumlah-chip"><?php echo number_format($aset['jumlah']); ?></span>
                        </td>
                        <td class="col-kondisi td-center">
                            <span class="badge <?php echo $badgeClass; ?>">
                                <?php echo htmlspecialchars($aset['kondisi']); ?>
                            </span>
                        </td>
                        <td class="col-lokasi"><?php echo htmlspecialchars($aset['lokasi_ruangan']); ?></td>
                        <td class="col-tanggal td-center">
                            <span class="tanggal-text"><?php echo $tglFormatted; ?></span>
                        </td>
                        <td class="col-aksi td-center">
                            <div class="aksi-wrapper">
                                <!-- Tombol Edit -->
                                <a href="index.php?form=edit&id=<?php echo $aset['id']; ?>#sectionForm"
                                   class="btn-aksi btn-aksi--edit"
                                   title="Edit aset: <?php echo htmlspecialchars($aset['nama_aset']); ?>"
                                   aria-label="Edit <?php echo htmlspecialchars($aset['nama_aset']); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    Edit
                                </a>
                                <!-- Tombol Hapus -->
                                <form action="proses.php" method="POST" class="form-hapus"
                                      onsubmit="return konfirmasiHapus(event, '<?php echo addslashes(htmlspecialchars($aset['nama_aset'])); ?>')">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?php echo $aset['id']; ?>">
                                    <button type="submit" class="btn-aksi btn-aksi--hapus"
                                            title="Hapus aset: <?php echo htmlspecialchars($aset['nama_aset']); ?>"
                                            aria-label="Hapus <?php echo htmlspecialchars($aset['nama_aset']); ?>">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    <?php endforeach; ?>
                    <?php endif; ?>

                </tbody>
            </table>
        </div><!-- /.tabel-wrapper -->

        <!-- Baris kosong saat pencarian tidak ditemukan -->
        <div class="search-empty" id="searchEmpty" style="display:none;" role="status">
            <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <p>Tidak ditemukan aset yang cocok dengan kata kunci pencarian Anda.</p>
            <button class="btn btn-ghost btn-sm" onclick="bersihkanSearch()">Tampilkan Semua Data</button>
        </div>

    </section><!-- /.section-tabel -->

</main><!-- /.site-main -->

<!-- ============================================================
     FOOTER
     ============================================================ -->
<footer class="site-footer">
    <div class="footer-inner container">
        <p class="footer-copy">
            &copy; <?php echo date('Y'); ?>
            <strong>Sistem Inventaris Aset</strong> &mdash; SMA Negeri 1 Contoh Kota
        </p>
        <p class="footer-meta">
            Dikelola oleh Bagian Tata Usaha &nbsp;|&nbsp; Versi 1.0.0
        </p>
    </div>
</footer>

<!-- Tombol scroll to top -->
<button class="scroll-top" id="scrollTop" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Kembali ke atas" title="Kembali ke atas">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
</button>

<script src="js/script.js"></script>

<!-- Inisialisasi: buka form otomatis jika redirect dari proses gagal -->
<?php if ($tampilkanForm): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sForm = document.getElementById('sectionForm');
    if (sForm) {
        sForm.classList.add('form-terbuka');
        // Scroll ke form setelah delay kecil
        setTimeout(() => sForm.scrollIntoView({ behavior: 'smooth', block: 'start' }), 150);
    }
});
</script>
<?php endif; ?>

</body>
</html>
