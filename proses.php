<?php
// ============================================================
// FILE   : proses.php
// FUNGSI : Menangani semua aksi CRUD (Tambah, Edit, Hapus)
//          lalu redirect kembali ke index.php dengan pesan status
// ============================================================

require_once 'config/database.php';

// Pastikan request menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$aksi = isset($_POST['aksi']) ? trim($_POST['aksi']) : '';

// ─── HELPER: Sanitasi input ───────────────────────────────────
function bersihkan(string $data): string {
    global $koneksi;
    $data = trim($data);
    $data = stripslashes($data);
    return $koneksi->real_escape_string($data);
}

// ─── HELPER: Redirect dengan pesan ───────────────────────────
function redirect(string $status, string $pesan, string $extra = ''): void {
    $url = 'index.php?status=' . urlencode($status) . '&pesan=' . urlencode($pesan);
    if ($extra !== '') {
        $url .= '&' . $extra;
    }
    header('Location: ' . $url);
    exit;
}

// ─── HELPER: Validasi input aset ─────────────────────────────
function validasi(array $d): array {
    $err = [];

    if (empty(trim($d['kode_aset']))) {
        $err[] = 'Kode Aset tidak boleh kosong.';
    } elseif (strlen(trim($d['kode_aset'])) > 30) {
        $err[] = 'Kode Aset maksimal 30 karakter.';
    }

    if (empty(trim($d['nama_aset']))) {
        $err[] = 'Nama Aset tidak boleh kosong.';
    } elseif (strlen(trim($d['nama_aset'])) > 150) {
        $err[] = 'Nama Aset maksimal 150 karakter.';
    }

    $katValid = ['Furnitur','Elektronik','Alat Tulis & Kantor',
                 'Peralatan Olahraga','Peralatan Laboratorium',
                 'Peralatan Kebersihan','Lainnya'];
    if (empty($d['kategori']) || !in_array($d['kategori'], $katValid)) {
        $err[] = 'Kategori tidak valid.';
    }

    $jml = isset($d['jumlah']) ? (int)$d['jumlah'] : 0;
    if ($jml < 1 || $jml > 9999) {
        $err[] = 'Jumlah harus angka antara 1 hingga 9.999.';
    }

    $kndValid = ['Baik','Rusak Ringan','Rusak Berat'];
    if (empty($d['kondisi']) || !in_array($d['kondisi'], $kndValid)) {
        $err[] = 'Kondisi tidak valid.';
    }

    if (empty(trim($d['lokasi_ruangan']))) {
        $err[] = 'Lokasi Ruangan tidak boleh kosong.';
    }

    if (empty($d['tanggal_masuk'])) {
        $err[] = 'Tanggal Masuk tidak boleh kosong.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['tanggal_masuk'])) {
        $err[] = 'Format Tanggal Masuk tidak valid (YYYY-MM-DD).';
    } elseif (strtotime($d['tanggal_masuk']) > strtotime(date('Y-m-d'))) {
        $err[] = 'Tanggal Masuk tidak boleh melebihi hari ini.';
    }

    return $err;
}

// ============================================================
// AKSI: TAMBAH ASET
// ============================================================
if ($aksi === 'tambah') {

    $raw = [
        'kode_aset'      => $_POST['kode_aset']     ?? '',
        'nama_aset'      => $_POST['nama_aset']      ?? '',
        'kategori'       => $_POST['kategori']       ?? '',
        'jumlah'         => $_POST['jumlah']         ?? '0',
        'kondisi'        => $_POST['kondisi']        ?? '',
        'lokasi_ruangan' => $_POST['lokasi_ruangan'] ?? '',
        'tanggal_masuk'  => $_POST['tanggal_masuk']  ?? '',
        'keterangan'     => $_POST['keterangan']     ?? '',
    ];

    $errors = validasi($raw);
    if (!empty($errors)) {
        redirect('error', implode(' | ', $errors), 'form=tambah');
    }

    $kode       = bersihkan($raw['kode_aset']);
    $nama       = bersihkan($raw['nama_aset']);
    $kategori   = bersihkan($raw['kategori']);
    $jumlah     = (int) $raw['jumlah'];
    $kondisi    = bersihkan($raw['kondisi']);
    $lokasi     = bersihkan($raw['lokasi_ruangan']);
    $tanggal    = bersihkan($raw['tanggal_masuk']);
    $keterangan = bersihkan($raw['keterangan']);

    // Cek duplikat kode aset
    $cek = $koneksi->query("SELECT id FROM aset WHERE kode_aset = '$kode' LIMIT 1");
    if ($cek && $cek->num_rows > 0) {
        redirect('error', 'Kode Aset "' . htmlspecialchars($kode) . '" sudah terdaftar. Gunakan kode yang berbeda.', 'form=tambah');
    }

    $sql = "INSERT INTO aset
                (kode_aset, nama_aset, kategori, jumlah, kondisi, lokasi_ruangan, tanggal_masuk, keterangan)
            VALUES
                ('$kode', '$nama', '$kategori', $jumlah, '$kondisi', '$lokasi', '$tanggal', '$keterangan')";

    if ($koneksi->query($sql)) {
        redirect('sukses', 'Aset "' . htmlspecialchars($nama) . '" berhasil ditambahkan ke inventaris.');
    } else {
        redirect('error', 'Gagal menyimpan data: ' . $koneksi->error, 'form=tambah');
    }
}

// ============================================================
// AKSI: EDIT / UPDATE ASET
// ============================================================
if ($aksi === 'edit') {

    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        redirect('error', 'ID aset tidak valid untuk diperbarui.');
    }

    $raw = [
        'kode_aset'      => $_POST['kode_aset']     ?? '',
        'nama_aset'      => $_POST['nama_aset']      ?? '',
        'kategori'       => $_POST['kategori']       ?? '',
        'jumlah'         => $_POST['jumlah']         ?? '0',
        'kondisi'        => $_POST['kondisi']        ?? '',
        'lokasi_ruangan' => $_POST['lokasi_ruangan'] ?? '',
        'tanggal_masuk'  => $_POST['tanggal_masuk']  ?? '',
        'keterangan'     => $_POST['keterangan']     ?? '',
    ];

    $errors = validasi($raw);
    if (!empty($errors)) {
        redirect('error', implode(' | ', $errors), 'form=edit&id=' . $id);
    }

    $kode       = bersihkan($raw['kode_aset']);
    $nama       = bersihkan($raw['nama_aset']);
    $kategori   = bersihkan($raw['kategori']);
    $jumlah     = (int) $raw['jumlah'];
    $kondisi    = bersihkan($raw['kondisi']);
    $lokasi     = bersihkan($raw['lokasi_ruangan']);
    $tanggal    = bersihkan($raw['tanggal_masuk']);
    $keterangan = bersihkan($raw['keterangan']);

    // Pastikan aset dengan ID ini benar-benar ada
    $cekId = $koneksi->query("SELECT id FROM aset WHERE id = $id LIMIT 1");
    if (!$cekId || $cekId->num_rows === 0) {
        redirect('error', 'Data aset tidak ditemukan.');
    }

    // Cek duplikat kode pada aset lain
    $cekKode = $koneksi->query("SELECT id FROM aset WHERE kode_aset = '$kode' AND id != $id LIMIT 1");
    if ($cekKode && $cekKode->num_rows > 0) {
        redirect('error', 'Kode Aset "' . htmlspecialchars($kode) . '" sudah dipakai aset lain.', 'form=edit&id=' . $id);
    }

    $sql = "UPDATE aset SET
                kode_aset      = '$kode',
                nama_aset      = '$nama',
                kategori       = '$kategori',
                jumlah         = $jumlah,
                kondisi        = '$kondisi',
                lokasi_ruangan = '$lokasi',
                tanggal_masuk  = '$tanggal',
                keterangan     = '$keterangan'
            WHERE id = $id";

    if ($koneksi->query($sql)) {
        redirect('sukses', 'Data aset "' . htmlspecialchars($nama) . '" berhasil diperbarui.');
    } else {
        redirect('error', 'Gagal memperbarui data: ' . $koneksi->error, 'form=edit&id=' . $id);
    }
}

// ============================================================
// AKSI: HAPUS ASET
// ============================================================
if ($aksi === 'hapus') {

    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) {
        redirect('error', 'ID aset tidak valid untuk dihapus.');
    }

    // Ambil nama terlebih dahulu untuk pesan sukses
    $qNama = $koneksi->query("SELECT nama_aset FROM aset WHERE id = $id LIMIT 1");
    if (!$qNama || $qNama->num_rows === 0) {
        redirect('error', 'Aset tidak ditemukan atau sudah dihapus sebelumnya.');
    }
    $baris = $qNama->fetch_assoc();
    $nama  = $baris['nama_aset'];

    if ($koneksi->query("DELETE FROM aset WHERE id = $id")) {
        redirect('sukses', 'Aset "' . htmlspecialchars($nama) . '" berhasil dihapus dari inventaris.');
    } else {
        redirect('error', 'Gagal menghapus data: ' . $koneksi->error);
    }
}

// Aksi tidak dikenali
redirect('error', 'Permintaan tidak valid atau tidak dikenali.');
