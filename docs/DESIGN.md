# Panduan Tampilan Lola Sport

Dokumen ini menjadi acuan tampilan untuk `public/css/app.css` dan `resources/views/`. Fokus Tahap 1 adalah 4 halaman pelanggan (`/`, `/pesan`, `/reservasi/{kode}`, `/cek`) yang dibuka mobile-first dari handphone. Gaya pelanggan terisolasi penuh pada `body.is-customer` sehingga halaman `/masuk`, `/pegawai/*`, dan `/pemilik/*` tetap memakai token panel lama sampai tahap redesign berikutnya.

Setiap ketentuan diberi salah satu label berikut:

- **SEKARANG**: sudah diterapkan di kode saat dokumen ini diperbarui.
- **TARGET**: arah perbaikan untuk tahap berikutnya; belum diterapkan.
- **TERBUKA**: belum diputuskan. Jangan ditebak saat implementasi.

Dokumen ini bukan laporan UAT dan bukan bukti persetujuan pemilik usaha.

## 1. Prinsip

1. **Foto venue asli.** Hero dan kartu lapangan memakai foto Lola Sport di `public/images/`, bukan ilustrasi atau foto stok.
2. **Jadwal adalah tugas utama.** Hero gelap menyatu dengan strip tanggal agar jadwal langsung terlihat tanpa guliran panjang.
3. **Mobile lebih dulu.** Lebar `320` sampai `430 px` menjadi acuan utama, dengan state tengah tablet (`600` sampai `859 px`) dan adaptasi desktop (`>= 860 px`). Halaman tidak boleh bergulir horizontal, kecuali strip tanggal yang memang dapat digeser.
4. **Status tidak bergantung pada warna.** Setiap status slot, status booking, dan status pembayaran selalu disertai teks, pola garis, atau titik/ikon.
5. **Satu tombol utama per layar.** Aksi lanjutan memakai warna utama (`--c-slate`) atau aksen hijau turf (`--c-turf`) saat slot terpilih; aksi sekunder memakai `.c-btn-outline`.
6. **Tanpa dekorasi yang menyaingi jadwal.** Tidak ada carousel, animasi latar, gradien warna-warni, atau emoji sebagai ikon UI; seluruh ikon memakai komponen SVG inline `<x-icon />`.

## 2. Token

### SEKARANG: Halaman Pelanggan (`body.is-customer`, palet Court Slate & Turf)

| Token | Nilai | Peran |
| --- | --- | --- |
| `--c-slate-deep` | `#0F1D30` | Kanvas atas hero, sticky topbar saat scroll, bar pilihan melayang |
| `--c-slate` / `--c-slate-hover` | `#1E3A5F` / `#162C49` | Tombol utama, filter aktif, fokus keyboard, tanggal terpilih kalender |
| `--c-slate-soft` / `--c-slate-border` | `#EBF1F8` / `#5B7FA8` | Latar & garis badge `DP diterima`, kotak `Pesanan kamu`, hover slot |
| `--c-turf` / `--c-turf-hover` | `#146C43` / `#0F5132` | Slot terpilih, tombol `Lanjut`, status tersedia/terkonfirmasi/lunas |
| `--c-turf-soft` / `--c-turf-border` | `#E8F6EE` / `#3B8C63` | Latar & garis badge `Lunas`, opsi pembayaran terpilih, alert sukses |
| `--c-amber` / `--c-amber-soft` / `--c-amber-border` | `#8A4B00` / `#FEF4E5` / `#B5721C` | Hitung mundur batas waktu, status menunggu pembayaran/verifikasi, tag demo QRIS |
| `--c-danger` / `--c-danger-soft` / `--c-danger-border` | `#B42318` / `#FEECEB` / `#C94A40` | Error validasi, badge `Belum bayar`, penolakan, konfirmasi batal |
| `--c-ink` / `--c-body` / `--c-muted` | `#101828` / `#475467` / `#556274` | Teks utama, isi, label keterangan & placeholder (semua >= 5.6:1) |
| `--c-bg` / `--c-card` / `--c-surface` | `#F2F5F8` / `#FFFFFF` / `#F4F7FA` | Latar halaman/sheet abu lembut, kartu putih, permukaan slot kosong |
| `--c-line-card` / `--c-line-ctrl` / `--c-line-slot` | `#D0D8E2` / `#7A8A9E` / `#8594A6` | Garis kartu datar, border input (>= 3.5:1), border tombol outline (>= 3.1:1) |
| `--c-r-sm` / `--c-r-md` / `--c-r-lg` / `--c-r-pill` | `10px` / `14px` / `20px` / `999px` | Skala 4 tingkat border radius konsisten |

Tipografi pelanggan memakai **Plus Jakarta Sans** dengan `font-variant-numeric: tabular-nums` (`.tnum`) untuk seluruh jam, tanggal, dan nominal Rupiah; monospace hanya dipakai pada kode booking `.code-box` (`LS-XXXXXX`). Lebar konten maksimum `1080px`.

Breakpoint pelanggan: `< 360px` (slot 2 kolom, header dipadatkan), `< 520px` (bar pilihan 2 baris), `600` sampai `859px` (tablet: slot 4 kolom, lebar baca `/pesan` dan `/reservasi` `640px`), dan `>= 860px` (desktop: kartu lapangan 2 kolom terbuka semua, slot 5 kolom, `/pesan` dan `/reservasi` 2 kolom).

### SEKARANG: Panel Masuk, Pegawai, dan Pemilik (Tahap Berikutnya)

Halaman `/masuk`, `/pegawai/*`, dan `/pemilik/*` tetap memakai token `:root` lama (`--brand: #c8414f`, `--navy: #2f4a6b`, huruf **Rubik**, `--topbar-h: 60px`) hingga tahap redesign masing-masing dimulai.

## 3. Struktur Halaman Pelanggan

**SEKARANG: jadwal (`/`):** sticky topbar transparan-ke-frosted -> kanvas hero gelap dengan foto venue + strip tanggal 30 hari + tombol dialog `Kalender` -> sheet abu lembut `#F2F5F8` melengkung -> `Pesanan kamu` (bila ada) -> filter olahraga & tanggal + `WIB` -> kartu lapangan putih (accordion di HP/tablet, 2 kolom terbuka di desktop) dengan segmented filter `Semua / Siang / Malam` & grid slot `60 Menit` -> kartu `Cara pesan & aturan DP` langsung terlihat -> footer. Bar pilihan melayang `#select-bar` muncul di bawah saat slot dipilih.

**SEKARANG: data dan bayar (`/pesan`):** sticky topbar -> sub-hero gelap + `Kembali ke jadwal` -> stepper 3 langkah -> kartu ringkasan pesanan + tautan `Ubah jam` -> form data pemesan (validasi inline Bahasa Indonesia) + kartu radio DP/lunas -> rincian `Total sewa`, `Sisa pembayaran`, `Bayar sekarang` + tombol `Pesan dan bayar` -> footer.

**SEKARANG: kirim bukti & tiket (`/reservasi/{kode}`):** sticky topbar -> sub-hero gelap -> stepper (saat pending) -> kartu E-Ticket menyatu di HP (2 kolom di desktop) dengan garis sobekan perforasi: status booking + badge pembayaran semantik (`Belum bayar` / `DP diterima` / `Lunas`), kode booking + `Salin`, strip langkah berikutnya + hitung mundur -> nominal + `Salin nominal` + kartu QRIS `Simulasi demo` + dropzone unggah bukti dengan pratinjau thumbnail foto -> detail pesanan, riwayat pembayaran, tombol `.ics` `Simpan ke kalender` (saat confirmed), konfirmasi batal in-app (`Escape` didukung), atau tautan WhatsApp.

**SEKARANG: cek reservasi (`/cek`):** sticky topbar -> sub-hero gelap -> kartu form kode booking (auto-uppercase) + nomor WhatsApp dengan validasi inline Bahasa Indonesia -> tombol `Lihat reservasi`.

## 4. Komponen Pelanggan

| Komponen | Kelas / berkas |
| --- | --- |
| Sticky Header & Footer | `.c-topbar`, `.c-footer`, `layouts/app.blade.php` |
| Ikon SVG Inline | `<x-icon name="..." />`, `components/icon.blade.php` |
| Hero & Strip Tanggal | `.c-top-canvas`, `.c-hero`, `.c-date-strip`, `schedule/index.blade.php` |
| Dialog Kalender 30 Hari | `#c-cal-modal`, `.c-cal-dialog`, `schedule/index.blade.php` |
| Langkah Pesan | `.c-stepper`, `components/booking-steps.blade.php` |
| Filter & Kartu Lapangan | `.c-pills`, `.c-court`, `.c-period-tabs`, `schedule/index.blade.php` |
| Slot Jam | `.c-slot`, `.c-slot-open`, `.c-slot-dur`, `schedule/index.blade.php` |
| Bar Pilihan Melayang | `#select-bar`, `.c-float-bar`, `schedule/index.blade.php` |
| Pilihan Bayar & QRIS | `.c-pay-choice`, `.c-pay-opt`, `.c-qris`, `reservations/*.blade.php` |
| Konfirmasi Batal In-App | `#cancel-confirm-box`, `.c-cancel-confirm`, `reservations/show.blade.php` |

### Header dan Kalender 30 Hari

- **SEKARANG:** topbar menempel di atas (`position: fixed`), transparan di atas foto hero `/` lalu berubah frosted `#0F1D30` (`backdrop-filter: blur(12px)`) saat scroll. Tautan `Masuk pegawai` hanya di footer.
- **SEKARANG:** strip tanggal 30 hari dilengkapi fade kanan di HP, panah geser di desktop, dan tombol `Kalender` yang membuka dialog kalender 30 hari sesuai batas KF-26 (menutup lewat `×`, klik backdrop, atau `Escape` dengan pemulihan fokus). Ganti tanggal tidak lagi melompat ke `#pilih-lapangan`.

### Kartu Lapangan dan Slot

- **SEKARANG:** di HP dan tablet, kartu lapangan dapat dibuka/tutup lewat tombol `.c-court-toggle` (seluruh header dapat diketuk) dan menampilkan jumlah jam kosong plus jam mulai terdekat (`mulai HH.MM`). Di desktop `>= 860px`, seluruh kartu terbuka permanen dan tombol accordion disembunyikan agar tidak ada tombol mati.
- **SEKARANG:** setiap slot kosong menampilkan label `60 Menit` (`#556274`, kontras `5.77:1`) di atas rentang jam (`17.00 – 18.00`). Slot `Terisi`, `Ditutup`, dan `Lewat` tidak menampilkan `60 Menit` agar langsung kontras dengan slot yang bisa dipesan.
- **SEKARANG:** slot dapat dioperasikan dengan `Tab`, `Enter`, dan `Space`, status `aria-pressed` sinkron dengan tampilan hijau solid + ikon centang, dan klik slot tidak berurutan menampilkan umpan balik `aria-live="polite"`.

### Bar Pilihan, Formulir, dan E-Ticket

- **SEKARANG:** `#select-bar` menampilkan lapangan, tanggal, durasi, rentang jam, total Rupiah, tombol batal (`×`), dan tautan `Lanjut`. Pilihan yang tersembunyi oleh filter olahraga menampilkan banner pemulihan `Lihat pilihan` / `Hapus`.
- **SEKARANG:** seluruh formulir pelanggan memakai `novalidate` dengan validasi inline Bahasa Indonesia yang selaras dengan backend, placeholder deskriptif jujur (`Nama lengkap pemesan`, `08xxxxxxxxxx`), serta label status loading pada tombol submit (`Menyimpan pesanan...`, `Mengirim bukti...`, `Membatalkan...`, `Mencari pesanan...`).
- **SEKARANG:** `Batalkan pesanan` memakai panel konfirmasi in-app (tanpa `window.confirm()`). Status booking dan status pembayaran tetap dua badge terpisah dengan warna semantik dan border kontras `>= 3.9:1`.

## 5. Jam Setelah Tengah Malam

**SEKARANG:** jadwal memakai hari operasional (`07.00` sampai `01.00 WIB`), sehingga slot `00.00–01.00` pada tanggal operasional X disimpan sebagai `00.00` tanggal kalender X+1 (`app/Support/OperatingHours.php`). Slot `00.00–01.00` menampilkan catatan tanggal kalender (`Jum, 27 Nov`) dan `aria-label` tanggal lengkap. Ringkasan `/pesan`, `/reservasi/{kode}`, dan `#select-bar` menampilkan tanggal kalender `starts_at`.

## 6. Foto dan Aset

- Logo dan foto venue disimpan sebagai WebP di `public/images/` dan dipetakan lewat `config/lola.php`.
- Setiap `<img>` memiliki atribut `width` dan `height`; hero memakai `fetchpriority="high"` tanpa `loading="lazy"`.
- Foto dan logo merek lain tidak dipakai dan tidak di-hotlink.

## 7. Bahasa dan Format

- Bahasa Indonesia ringkas, tanpa em dash (`—`) dan tanpa kalimat promosi kosong.
- Istilah tetap: `lapangan`, `jam`, `reservasi`, `kode booking`, `total sewa`, `bayar sekarang`, `sisa pembayaran`.
- Format Rupiah `Rp35.000`, rentang jam ringkasan `11.00–13.00 WIB`, dan rentang slot `17.00 – 18.00`.

## 8. Aksesibilitas dan Umpan Balik

- Kontras teks pelanggan diverifikasi lewat `contrast-check.py` (`5.66:1` sampai `17.75:1`; piksel terterang hero `8.92:1`). Border input, badge status, tombol outline, dan fokus keyboard memenuhi `>= 3:1`.
- Kontrol interaktif memiliki target sentuh `>= 44×44 px`, `cursor: pointer`, label terlihat, dan menghormati `prefers-reduced-motion: reduce`.
- Hasil kosong, loading, dan error selalu menjelaskan kondisi dan langkah berikutnya.

## 9. Keputusan Terbuka & Tahap Berikutnya

- **Tahap 2 (TARGET):** audit dan redesign halaman pegawai (`/pegawai/*`) agar selaras dengan palet Court Slate & Turf sambil memprioritaskan kecepatan verifikasi bukti, walk-in, check-in, dan tutup slot di HP.
- **Tahap 3 (TARGET):** audit dan redesign halaman pemilik (`/pemilik/*`) serta halaman masuk (`/masuk`).
- **Logo (TERBUKA):** `logo.webp` masih hasil potong foto; versi vektor dari pemilik belum ada.
- **Pesanan lintas lapangan (TERBUKA):** saat ini tidak didukung.

## 10. Checklist Pemeriksaan Tahap 1 (Pelanggan)

Checkbox tercentang berarti sudah diperiksa lewat browser Playwright (6 lebar: `320, 390, 640, 768, 1024, 1280 px`), `contrast-check.py`, Pest (`80` tes), dan E2E (`4` tes). Checkbox kosong berarti belum diperiksa.

- [x] Pada `320`, `390`, `640`, `768`, `1024`, dan `1280 px`, logo dan menu utuh tanpa scroll horizontal.
- [x] Hero terbaca (`8.92:1` worst-case) dan jadwal langsung terlihat bersama strip tanggal + dialog kalender 30 hari.
- [x] Filter, tanggal aktif, status slot, dan status pembayaran terbaca lewat teks/pola, bukan warna saja.
- [x] Pilih dua jam berurutan: tanda centang, durasi, rentang, dan total konsisten di `#select-bar`.
- [x] Pilih Futsal lalu filter Badminton: banner pilihan aktif tampil dengan aksi `Lihat pilihan` dan `Hapus`.
- [x] Ganti tanggal lewat strip atau dialog kalender: pilihan lama bersih dan strip tidak loncat melewati header.
- [x] Bar pilihan menampilkan lapangan, tanggal, jam, durasi, dan total tanpa terpotong pada `320 px`.
- [x] Slot `00.00–01.00` menampilkan tanggal kalender yang benar di semua halaman.
- [x] `Ubah jam` mengembalikan pilihan yang sama ke jadwal.
- [x] Slot, dialog kalender, dan konfirmasi batal dapat dioperasikan dengan keyboard (`Tab`, `Enter`, `Space`, `Escape`).
- [x] Tidak ada isi yang tertutup sticky topbar atau `#select-bar` pada viewport browser.
- [x] Validasi formulir Bahasa Indonesia, pilihan DP/lunas, teks tombol loading, dan hasil kosong sudah diperiksa.
- [x] Kontras teks dan batas kontrol diperiksa dengan `contrast-check.py`, bukan hanya dari screenshot.
- [x] Desktop `1280 px` rapi; halaman pegawai dan pemilik tetap lulus seluruh tes tanpa kerusakan gaya bersama.
- [ ] Pengujian langsung di handphone fisik (iOS Safari / Android Chrome) termasuk keyboard layar.
- [ ] Pengujian langsung dengan pembaca layar (screen reader).
- [ ] Pengukuran Core Web Vitals lapangan (LCP, INP, CLS) dan UAT pemilik usaha.
