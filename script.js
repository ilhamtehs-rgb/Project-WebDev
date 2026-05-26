// ============================================================
// FILE   : js/script.js
// FUNGSI : Validasi Form, Konfirmasi Hapus, Search Real-time,
//          dan berbagai fitur UX interaktif
// ============================================================

'use strict';

// ─── KONSTANTA & STATE ────────────────────────────────────────
const DEBOUNCE_DELAY = 200; // ms untuk debounce search

// ─── INISIALISASI SAAT DOM SIAP ──────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    inisialisasiForm();
    inisialisasiSearch();
    inisialisasiScrollTop();
    inisialisasiAlertOtomatisTutup();
    inisialisasiInputNumber();
    animasiBaris();
    updateKonterKarakter();
});

// ============================================================
// 1. MANAJEMEN FORM (Buka / Tutup / Validasi)
// ============================================================

/**
 * Inisialisasi event listener pada form aset
 */
function inisialisasiForm() {
    const formAset = document.getElementById('formAset');
    if (!formAset) return;

    formAset.addEventListener('submit', function (e) {
        const valid = validasiFormLengkap();
        if (!valid) {
            e.preventDefault();
            // Scroll ke error pertama yang ditemukan
            const errorPertama = formAset.querySelector('.input-error');
            if (errorPertama) {
                errorPertama.scrollIntoView({ behavior: 'smooth', block: 'center' });
                errorPertama.focus();
            }
        } else {
            // Nonaktifkan tombol submit untuk mencegah double submit
            const btnSubmit = document.getElementById('btnSubmitForm');
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.innerHTML = `
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24"
                         fill="none" stroke="currentColor" stroke-width="2.5"
                         stroke-linecap="round" stroke-linejoin="round"
                         style="animation: putar 0.8s linear infinite;">
                        <line x1="12" y1="2" x2="12" y2="6"/>
                        <line x1="12" y1="18" x2="12" y2="22"/>
                        <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"/>
                        <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"/>
                        <line x1="2" y1="12" x2="6" y2="12"/>
                        <line x1="18" y1="12" x2="22" y2="12"/>
                        <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"/>
                        <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"/>
                    </svg>
                    Menyimpan...
                `;

                // Tambahkan style animasi putar inline jika belum ada
                if (!document.getElementById('styleAnimasiPutar')) {
                    const style = document.createElement('style');
                    style.id = 'styleAnimasiPutar';
                    style.textContent = '@keyframes putar { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }';
                    document.head.appendChild(style);
                }
            }
        }
    });

    // Hapus error saat input berubah (real-time feedback)
    const semuaInput = formAset.querySelectorAll('.form-input, .form-select, .form-textarea');
    semuaInput.forEach(function (input) {
        input.addEventListener('input', function () {
            hapusErrorInput(this);
        });
        input.addEventListener('change', function () {
            hapusErrorInput(this);
        });
    });
}

/**
 * Buka form tambah aset baru
 */
function bukaFormTambah() {
    const sectionForm = document.getElementById('sectionForm');
    if (!sectionForm) return;

    // Jika sedang dalam mode edit, muat ulang ke mode tambah
    const aksiInput = document.getElementById('inputAksi');
    if (aksiInput && aksiInput.value === 'edit') {
        window.location.href = 'index.php?form=tambah';
        return;
    }

    sectionForm.classList.add('form-terbuka');
    resetForm();

    // Scroll ke form dengan delay kecil
    setTimeout(function () {
        sectionForm.scrollIntoView({ behavior: 'smooth', block: 'start' });
        // Fokus ke input pertama
        const inputPertama = document.getElementById('kode_aset');
        if (inputPertama) {
            setTimeout(function () { inputPertama.focus(); }, 300);
        }
    }, 80);
}

/**
 * Tutup form dan reset
 */
function tutupForm() {
    const sectionForm = document.getElementById('sectionForm');
    if (!sectionForm) return;

    sectionForm.classList.remove('form-terbuka');
    resetForm();

    // Jika URL masih punya parameter form=edit, bersihkan
    const url = new URL(window.location.href);
    if (url.searchParams.has('form')) {
        url.searchParams.delete('form');
        url.searchParams.delete('id');
        window.history.replaceState({}, '', url.toString());
    }
}

/**
 * Reset semua field form dan error
 */
function resetForm() {
    const formAset = document.getElementById('formAset');
    if (!formAset) return;

    // Reset semua nilai field
    formAset.reset();

    // Hapus semua kelas error dan pesan error
    const semuaInput = formAset.querySelectorAll('.form-input, .form-select, .form-textarea');
    semuaInput.forEach(function (input) {
        input.classList.remove('input-error');
    });

    const semuaError = formAset.querySelectorAll('.form-error');
    semuaError.forEach(function (el) {
        el.textContent = '';
        el.classList.remove('tampil');
    });
}

// ============================================================
// 2. VALIDASI FORM
// ============================================================

/**
 * Validasi seluruh form, return true jika valid
 */
function validasiFormLengkap() {
    let semuaValid = true;

    // Validasi Kode Aset
    const kodeAset = document.getElementById('kode_aset');
    if (kodeAset) {
        if (!kodeAset.value.trim()) {
            tampilkanError(kodeAset, 'err_kode_aset', 'Kode Aset tidak boleh kosong.');
            semuaValid = false;
        } else if (kodeAset.value.trim().length > 30) {
            tampilkanError(kodeAset, 'err_kode_aset', 'Kode Aset maksimal 30 karakter.');
            semuaValid = false;
        } else if (!/^[A-Za-z0-9\-_]+$/.test(kodeAset.value.trim())) {
            tampilkanError(kodeAset, 'err_kode_aset', 'Kode Aset hanya boleh berisi huruf, angka, strip (-), dan underscore (_).');
            semuaValid = false;
        } else {
            hapusErrorInput(kodeAset);
        }
    }

    // Validasi Nama Aset
    const namaAset = document.getElementById('nama_aset');
    if (namaAset) {
        if (!namaAset.value.trim()) {
            tampilkanError(namaAset, 'err_nama_aset', 'Nama Aset tidak boleh kosong.');
            semuaValid = false;
        } else if (namaAset.value.trim().length < 3) {
            tampilkanError(namaAset, 'err_nama_aset', 'Nama Aset minimal 3 karakter.');
            semuaValid = false;
        } else if (namaAset.value.trim().length > 150) {
            tampilkanError(namaAset, 'err_nama_aset', 'Nama Aset maksimal 150 karakter.');
            semuaValid = false;
        } else {
            hapusErrorInput(namaAset);
        }
    }

    // Validasi Kategori
    const kategori = document.getElementById('kategori');
    if (kategori) {
        if (!kategori.value) {
            tampilkanError(kategori, 'err_kategori', 'Silakan pilih kategori aset.');
            semuaValid = false;
        } else {
            hapusErrorInput(kategori);
        }
    }

    // Validasi Jumlah
    const jumlah = document.getElementById('jumlah');
    if (jumlah) {
        const nilaiJumlah = parseInt(jumlah.value, 10);
        if (!jumlah.value.trim()) {
            tampilkanError(jumlah, 'err_jumlah', 'Jumlah tidak boleh kosong.');
            semuaValid = false;
        } else if (isNaN(nilaiJumlah) || nilaiJumlah < 1) {
            tampilkanError(jumlah, 'err_jumlah', 'Jumlah harus berupa angka minimal 1.');
            semuaValid = false;
        } else if (nilaiJumlah > 9999) {
            tampilkanError(jumlah, 'err_jumlah', 'Jumlah maksimal 9.999 unit.');
            semuaValid = false;
        } else {
            hapusErrorInput(jumlah);
        }
    }

    // Validasi Kondisi
    const kondisi = document.getElementById('kondisi');
    if (kondisi) {
        if (!kondisi.value) {
            tampilkanError(kondisi, 'err_kondisi', 'Silakan pilih kondisi barang.');
            semuaValid = false;
        } else {
            hapusErrorInput(kondisi);
        }
    }

    // Validasi Lokasi Ruangan
    const lokasi = document.getElementById('lokasi_ruangan');
    if (lokasi) {
        if (!lokasi.value.trim()) {
            tampilkanError(lokasi, 'err_lokasi_ruangan', 'Lokasi Ruangan tidak boleh kosong.');
            semuaValid = false;
        } else if (lokasi.value.trim().length < 2) {
            tampilkanError(lokasi, 'err_lokasi_ruangan', 'Lokasi Ruangan minimal 2 karakter.');
            semuaValid = false;
        } else {
            hapusErrorInput(lokasi);
        }
    }

    // Validasi Tanggal Masuk
    const tanggal = document.getElementById('tanggal_masuk');
    if (tanggal) {
        if (!tanggal.value) {
            tampilkanError(tanggal, 'err_tanggal_masuk', 'Tanggal Masuk tidak boleh kosong.');
            semuaValid = false;
        } else {
            const tglDipilih  = new Date(tanggal.value);
            const tglHariIni  = new Date();
            tglHariIni.setHours(23, 59, 59, 999);
            if (tglDipilih > tglHariIni) {
                tampilkanError(tanggal, 'err_tanggal_masuk', 'Tanggal Masuk tidak boleh lebih dari hari ini.');
                semuaValid = false;
            } else {
                hapusErrorInput(tanggal);
            }
        }
    }

    return semuaValid;
}

/**
 * Tampilkan pesan error pada input tertentu
 */
function tampilkanError(inputEl, idError, pesan) {
    if (!inputEl) return;
    inputEl.classList.add('input-error');

    const elError = document.getElementById(idError);
    if (elError) {
        elError.textContent = '⚠ ' + pesan;
        elError.classList.add('tampil');
    }
}

/**
 * Hapus error dari input tertentu
 */
function hapusErrorInput(inputEl) {
    if (!inputEl) return;
    inputEl.classList.remove('input-error');

    // Cari elemen error berdasarkan id konvensi: err_<nama_field>
    const namaField = inputEl.id || inputEl.name;
    const idError   = 'err_' + namaField;
    const elError   = document.getElementById(idError);
    if (elError) {
        elError.textContent = '';
        elError.classList.remove('tampil');
    }
}

// ============================================================
// 3. KONFIRMASI HAPUS
// ============================================================

/**
 * Tampilkan dialog konfirmasi sebelum menghapus aset
 * @param {Event}  event    - Submit event dari form hapus
 * @param {string} namaAset - Nama aset yang akan dihapus
 * @returns {boolean}
 */
function konfirmasiHapus(event, namaAset) {
    const pesanKonfirmasi =
        '⚠️ KONFIRMASI HAPUS DATA\n\n' +
        'Anda akan menghapus aset:\n' +
        '» ' + namaAset + '\n\n' +
        'Data yang dihapus TIDAK DAPAT dikembalikan.\n\n' +
        'Apakah Anda yakin ingin melanjutkan?';

    const dikonfirmasi = window.confirm(pesanKonfirmasi);

    if (!dikonfirmasi) {
        event.preventDefault();
        return false;
    }

    // Beri umpan balik visual pada tombol hapus yang diklik
    const btnHapus = event.target ? event.target.querySelector('button[type="submit"]') : null;
    if (btnHapus) {
        btnHapus.disabled  = true;
        btnHapus.textContent = 'Menghapus...';
        btnHapus.style.opacity = '0.7';
    }

    return true;
}

// ============================================================
// 4. PENCARIAN REAL-TIME
// ============================================================

/**
 * Inisialisasi fitur pencarian real-time pada tabel
 */
function inisialisasiSearch() {
    const inputSearch = document.getElementById('inputSearch');
    if (!inputSearch) return;

    // Gunakan debounce agar tidak terlalu sering memfilter saat mengetik
    let timerDebounce = null;

    inputSearch.addEventListener('input', function () {
        clearTimeout(timerDebounce);
        timerDebounce = setTimeout(function () {
            jalankanSearch(inputSearch.value);
        }, DEBOUNCE_DELAY);

        // Tampil/sembunyikan tombol clear
        const btnClear = document.getElementById('btnClearSearch');
        if (btnClear) {
            btnClear.style.display = inputSearch.value.length > 0 ? 'flex' : 'none';
        }
    });

    // Tekan Escape untuk membersihkan pencarian
    inputSearch.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            bersihkanSearch();
        }
    });
}

/**
 * Jalankan filter pencarian pada tabel
 * @param {string} katakunci - Kata kunci yang dimasukkan user
 */
function jalankanSearch(katakunci) {
    const kunci       = katakunci.trim().toLowerCase();
    const semuaBaris  = document.querySelectorAll('.baris-aset');
    const searchEmpty = document.getElementById('searchEmpty');
    const infoJumlah  = document.getElementById('jmlTampil');
    const totalBaris  = semuaBaris.length;

    let jumlahTampil = 0;

    semuaBaris.forEach(function (baris) {
        const dataSearchable = baris.getAttribute('data-searchable') || '';
        const cocok = kunci === '' || dataSearchable.includes(kunci);

        if (cocok) {
            baris.classList.remove('tersembunyi');
            jumlahTampil++;
        } else {
            baris.classList.add('tersembunyi');
        }
    });

    // Update counter
    if (infoJumlah) {
        infoJumlah.textContent = jumlahTampil;

        // Berikan warna merah jika tidak ada hasil
        if (jumlahTampil === 0 && kunci !== '') {
            infoJumlah.style.color = 'var(--rb-600)';
        } else {
            infoJumlah.style.color = '';
        }
    }

    // Tampilkan / sembunyikan empty state
    if (searchEmpty) {
        if (jumlahTampil === 0 && kunci !== '') {
            searchEmpty.style.display = 'flex';
        } else {
            searchEmpty.style.display = 'none';
        }
    }

    // Highlight kata yang dicari di dalam tabel
    if (kunci !== '') {
        highlightKataCari(kunci);
    } else {
        hapusHighlight();
    }
}

/**
 * Highlight kata yang sedang dicari dalam sel tabel
 * @param {string} kunci - Kata kunci pencarian
 */
function highlightKataCari(kunci) {
    // Hapus highlight lama terlebih dahulu
    hapusHighlight();

    const semuaBaris = document.querySelectorAll('.baris-aset:not(.tersembunyi)');

    semuaBaris.forEach(function (baris) {
        // Hanya highlight pada kolom teks tertentu (bukan kolom aksi/nomor)
        const kolom = baris.querySelectorAll(
            'td:not(.col-no):not(.col-aksi) .kode-aset, ' +
            'td:not(.col-no):not(.col-aksi) .nama-aset-text, ' +
            'td:not(.col-no):not(.col-aksi) .kategori-tag, ' +
            'td:not(.col-no):not(.col-aksi) .col-lokasi'
        );

        // Pendekatan sederhana: highlight pada seluruh teks sel yang relevan
        const selTeks = baris.querySelectorAll(
            'td.col-kode, td.col-nama, td.col-kategori, td.col-lokasi'
        );

        selTeks.forEach(function (sel) {
            const teks      = sel.innerHTML;
            const regex     = new RegExp('(' + escapeRegex(kunci) + ')', 'gi');
            const highlight = teks.replace(regex, '<mark class="hl-cari">$1</mark>');
            if (highlight !== teks) {
                sel.innerHTML = highlight;
            }
        });
    });

    // Tambahkan style highlight jika belum ada
    if (!document.getElementById('styleHighlight')) {
        const style = document.createElement('style');
        style.id    = 'styleHighlight';
        style.textContent = `
            mark.hl-cari {
                background: #fef08a;
                color: #713f12;
                border-radius: 2px;
                padding: 0 2px;
                font-weight: 700;
            }
        `;
        document.head.appendChild(style);
    }
}

/**
 * Hapus semua highlight dari tabel
 */
function hapusHighlight() {
    const semuaMark = document.querySelectorAll('mark.hl-cari');
    semuaMark.forEach(function (mark) {
        const parent = mark.parentNode;
        parent.replaceChild(document.createTextNode(mark.textContent), mark);
        parent.normalize();
    });
}

/**
 * Bersihkan field pencarian dan tampilkan semua data
 */
function bersihkanSearch() {
    const inputSearch = document.getElementById('inputSearch');
    if (inputSearch) {
        inputSearch.value = '';
        inputSearch.focus();
    }

    const btnClear = document.getElementById('btnClearSearch');
    if (btnClear) {
        btnClear.style.display = 'none';
    }

    jalankanSearch('');
}

/**
 * Escape karakter spesial untuk digunakan dalam RegExp
 * @param {string} str
 * @returns {string}
 */
function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

// ============================================================
// 5. ALERT / NOTIFIKASI
// ============================================================

/**
 * Tutup / sembunyikan kotak alert notifikasi
 */
function tutupAlert() {
    const alert = document.getElementById('alertPesan');
    if (!alert) return;

    alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease, max-height 0.4s ease, margin 0.4s ease';
    alert.style.opacity    = '0';
    alert.style.transform  = 'translateY(-8px)';
    alert.style.maxHeight  = '0';
    alert.style.overflow   = 'hidden';
    alert.style.margin     = '0';
    alert.style.padding    = '0';

    setTimeout(function () {
        alert.remove();

        // Bersihkan parameter URL agar tidak muncul lagi saat refresh
        const url = new URL(window.location.href);
        if (url.searchParams.has('status') || url.searchParams.has('pesan')) {
            url.searchParams.delete('status');
            url.searchParams.delete('pesan');
            window.history.replaceState({}, '', url.toString());
        }
    }, 400);
}

/**
 * Auto tutup alert setelah 6 detik
 */
function inisialisasiAlertOtomatisTutup() {
    const alert = document.getElementById('alertPesan');
    if (!alert) return;

    // Hanya auto-tutup jika bukan pesan error
    if (!alert.classList.contains('alert--error')) {
        setTimeout(function () {
            if (document.getElementById('alertPesan')) {
                tutupAlert();
            }
        }, 6000);
    }
}

// ============================================================
// 6. SCROLL TO TOP
// ============================================================

/**
 * Tampilkan/sembunyikan tombol scroll-to-top berdasarkan posisi scroll
 */
function inisialisasiScrollTop() {
    const btnScrollTop = document.getElementById('scrollTop');
    if (!btnScrollTop) return;

    window.addEventListener('scroll', function () {
        if (window.scrollY > 300) {
            btnScrollTop.classList.add('tampil');
        } else {
            btnScrollTop.classList.remove('tampil');
        }
    }, { passive: true });
}

// ============================================================
// 7. INPUT NUMBER ENHANCEMENT
// ============================================================

/**
 * Pastikan input number tidak menerima nilai negatif atau desimal
 */
function inisialisasiInputNumber() {
    const inputJumlah = document.getElementById('jumlah');
    if (!inputJumlah) return;

    // Tolak karakter selain angka
    inputJumlah.addEventListener('keypress', function (e) {
        const karakter = String.fromCharCode(e.which);
        if (!/[0-9]/.test(karakter)) {
            e.preventDefault();
        }
    });

    // Pastikan nilai tidak < 1 saat blur
    inputJumlah.addEventListener('blur', function () {
        const val = parseInt(this.value, 10);
        if (!isNaN(val) && val < 1) {
            this.value = 1;
        }
    });

    // Tolak paste nilai non-angka
    inputJumlah.addEventListener('paste', function (e) {
        const dataPaste = (e.clipboardData || window.clipboardData).getData('text');
        if (!/^\d+$/.test(dataPaste)) {
            e.preventDefault();
        }
    });
}

// ============================================================
// 8. ANIMASI BARIS TABEL
// ============================================================

/**
 * Animasi staggered (berurutan) pada baris tabel saat pertama dimuat
 */
function animasiBaris() {
    const semuaBaris = document.querySelectorAll('.baris-aset');
    semuaBaris.forEach(function (baris, index) {
        baris.style.animationDelay = (index * 30) + 'ms';
    });
}

// ============================================================
// 9. UPDATE KONTER KARAKTER TEXTAREA
// ============================================================

/**
 * Tambahkan konter karakter real-time pada textarea keterangan
 */
function updateKonterKarakter() {
    const textarea = document.getElementById('keterangan');
    if (!textarea) return;

    const maxKarakter = parseInt(textarea.getAttribute('maxlength') || '500', 10);

    // Buat elemen konter
    const konter = document.createElement('span');
    konter.className     = 'form-hint karakter-konter';
    konter.style.textAlign = 'right';
    konter.style.display   = 'block';

    function perbaruiKonter() {
        const sisa    = maxKarakter - textarea.value.length;
        konter.textContent = textarea.value.length + ' / ' + maxKarakter + ' karakter';

        if (sisa < 50) {
            konter.style.color = 'var(--rr-600)';
        } else if (sisa < 100) {
            konter.style.color = 'var(--navy-500)';
        } else {
            konter.style.color = 'var(--slate-400)';
        }
    }

    // Sisipkan setelah hint yang sudah ada
    const hintExisting = textarea.parentNode.querySelector('.form-hint');
    if (hintExisting) {
        hintExisting.insertAdjacentElement('afterend', konter);
    } else {
        textarea.insertAdjacentElement('afterend', konter);
    }

    textarea.addEventListener('input', perbaruiKonter);
    perbaruiKonter(); // Jalankan pertama kali
}

// ============================================================
// 10. UTILITAS UMUM
// ============================================================

/**
 * Fungsi debounce generik
 * @param {Function} fn    - Fungsi yang ingin di-debounce
 * @param {number}   delay - Waktu delay dalam ms
 * @returns {Function}
 */
function debounce(fn, delay) {
    let timer;
    return function () {
        const konteks = this;
        const args    = arguments;
        clearTimeout(timer);
        timer = setTimeout(function () {
            fn.apply(konteks, args);
        }, delay);
    };
}

/**
 * Format angka dengan pemisah ribuan (versi Indonesia)
 * @param {number} angka
 * @returns {string}
 */
function formatAngka(angka) {
    return new Intl.NumberFormat('id-ID').format(angka);
}

/**
 * Tampilkan toast notifikasi ringan (opsional, jika ingin mengganti alert bawaan)
 * @param {string} pesan  - Teks notifikasi
 * @param {string} tipe   - 'sukses' | 'error' | 'info'
 * @param {number} durasi - Berapa ms toast tampil (default 3500)
 */
function tampilkanToast(pesan, tipe, durasi) {
    durasi = durasi || 3500;

    const warna = {
        sukses: '#16a34a',
        error:  '#dc2626',
        info:   '#2563eb',
    };

    const toast = document.createElement('div');
    toast.style.cssText = [
        'position:fixed',
        'bottom:24px',
        'left:50%',
        'transform:translateX(-50%) translateY(80px)',
        'background:' + (warna[tipe] || warna.info),
        'color:#fff',
        'padding:12px 24px',
        'border-radius:50px',
        'font-family:var(--font-body,sans-serif)',
        'font-size:0.875rem',
        'font-weight:600',
        'box-shadow:0 8px 24px rgba(0,0,0,0.2)',
        'z-index:9999',
        'transition:transform 0.35s cubic-bezier(0.34,1.56,0.64,1), opacity 0.3s ease',
        'opacity:0',
        'white-space:nowrap',
        'pointer-events:none',
    ].join(';');

    toast.textContent = pesan;
    document.body.appendChild(toast);

    // Animasi masuk
    requestAnimationFrame(function () {
        requestAnimationFrame(function () {
            toast.style.transform = 'translateX(-50%) translateY(0)';
            toast.style.opacity   = '1';
        });
    });

    // Animasi keluar dan hapus
    setTimeout(function () {
        toast.style.transform = 'translateX(-50%) translateY(80px)';
        toast.style.opacity   = '0';
        setTimeout(function () { toast.remove(); }, 350);
    }, durasi);
}
