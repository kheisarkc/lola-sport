# Panduan Tampilan Lola Sport

Dokumen ini menjadi acuan tampilan untuk `public/css/app.css` dan `resources/views/`. Seluruh sisi aplikasi (Pelanggan, Masuk, Pegawai, Pemilik, dan Akun Saya) kini memakai satu identitas visual yang seragam (**Court Slate & Turf**) dengan tipografi `Plus Jakarta Sans`, kanvas atas gelap `#0F1D30`, dan sheet `#F2F5F8` melengkung di bawahnya.

Setiap ketentuan diberi salah satu label berikut:

- **SEKARANG**: sudah diterapkan di kode saat dokumen ini diperbarui.
- **TARGET**: arah perbaikan untuk tahap berikutnya; belum diterapkan.
- **TERBUKA**: belum diputuskan. Jangan ditebak saat implementasi.

Dokumen ini bukan laporan UAT dan bukan bukti persetujuan pemilik usaha.

## 1. Prinsip

1. **Foto venue asli.** Hero dan kartu lapangan pelanggan memakai foto Lola Sport di `public/images/`, bukan ilustrasi atau foto stok.
2. **Satu identitas lintas peran.** Pelanggan, Pegawai, Pemilik, dan halaman Masuk memakai palet, huruf, dan pola kanvas atas gelap + sheet terang yang sama agar perpindahan antarhalaman terasa satu produk utuh.
3. **Mobile lebih dulu.** Lebar `320` sampai `430 px` menjadi acuan utama, dengan adaptasi tablet (`600` sampai `859 px`) dan desktop (`>= 860 px` / `>= 960 px`). Halaman tidak boleh bergulir horizontal, kecuali strip tanggal atau pil filter yang memang dapat digeser.
4. **Status tidak bergantung pada warna.** Setiap status slot, status booking, status pembayaran, dan status akun selalu disertai teks, pola garis, atau titik/ikon.
5. **Satu aksi utama per kartu.** Aksi terima uang / simpan walk-in / pelanggan datang / buat akun memakai aksen hijau turf (`#146C43`); aksi utama non-uang memakai slate (`#1E3A5F`); aksi berbahaya (tolak, batal, nonaktifkan, keluar) memakai merah (`#B42318`).
6. **Tanpa dekorasi kosong.** Seluruh ikon memakai komponen SVG inline `<x-icon />`, tanpa animasi mengganggu, tanpa en dash atau em dash pada teks pengguna (`tests/Feature/CopyTest.php`).

## 2. Token (Court Slate & Turf)

| Token | Nilai | Peran |
| --- | --- | --- |
| Slate Deep (`--c-slate-deep`, `--s-slate-deep`, `--o-slate-deep`) | `#0F1D30` | Topbar, kanvas atas hero, navigasi desktop atas |
| Slate (`#1E3A5F`) / Hover (`#162C49`) | `#1E3A5F` / `#162C49` | Tombol utama, filter aktif, fokus keyboard, KPI utama pemilik |
| Slate Soft (`#EBF1F8`) / Border (`#5B7FA8`) | `#EBF1F8` / `#5B7FA8` | Latar badge `DP diterima`, kotak info, hover kartu |
| Turf (`#146C43`) / Hover (`#0F5132`) | `#146C43` / `#0F5132` | Slot terpilih, terima tunai, pelanggan datang, status aktif/lunas |
| Amber (`#8A4B00`) / Soft (`#FEF4E5`) / Border (`#B5721C`) | `#8A4B00` / `#FEF4E5` | Hitung mundur, menunggu verifikasi, peringatan, belum ganti sandi |
| Danger (`#B42318`) / Soft (`#FEECEB`) / Border (`#C94A40`) | `#B42318` / `#FEECEB` | Validasi error, tolak bukti, batal, nonaktif, keluar |
| WhatsApp (`#25D366`) / Teks (`#072E1A`) | `#25D366` / `#072E1A` | Aksi buka WhatsApp (`.c-btn-wa`, `.btn-wa`) |
| Ink / Body / Muted | `#101828` / `#344054` / `#556274` | Teks utama, isi, keterangan, placeholder (semua >= 5.6:1) |
| Canvas / Card / Soft | `#F2F5F8` / `#FFFFFF` / `#F4F7FA` | Sheet halaman, kartu putih datar, slot kosong |

Tipografi seluruh aplikasi memakai **Plus Jakarta Sans** dengan `font-variant-numeric: tabular-nums` (`.tnum`) untuk jam, tanggal, dan nominal Rupiah; monospace dipakai pada kode booking dan kata sandi sementara.

## 3. Struktur Halaman per Peran

- **SEKARANG: Pelanggan (`body.is-customer`):**
  - `/` (Jadwal): sticky topbar -> hero foto + strip tanggal 30 hari + dialog kalender -> sheet -> `Pesanan kamu` (bila ada) -> filter & kartu lapangan (`60 Menit`, `Semua / Siang / Malam`) -> `Cara pesan & aturan DP` -> footer.
  - `/pesan`, `/reservasi/{kode}`, `/cek`: sub-hero gelap -> konten ringkas dengan validasi inline Bahasa Indonesia, E-Ticket + demo QRIS + batal in-app, serta `Pesanan di perangkat ini` dan bantuan `Lupa kode booking?` di `/cek`.
- **SEKARANG: Pegawai (`body.is-staff`):**
  - Navigasi 4 tab (`Hari ini`, `Cek bayar`, `Pesanan`, `Lainnya`): bar jempol di bawah pada HP (`< 960px`), berubah menjadi bar pil gelap menempel di bawah topbar pada desktop (`>= 960px`). Pil nama di pojok kanan atas menuju `/akun`.
  - `/pegawai`: kanvas gelap dengan strip tanggal -> pencarian + 3 angka ringkas 1 baris di HP -> sakelar `Antrean tugas` / `Papan 4 lapangan` (pil per-lapangan + grid 2 kolom di HP; split matriks 4 lapangan + antrean di desktop `>= 1024px`). Ketuk `+ Kosong` langsung mengisi lapangan dan jam di `/pegawai/reservasi/baru`.
  - `/pegawai/verifikasi`, `/pegawai/reservasi/baru`, `/pegawai/reservasi/{kode}`, `/pegawai/lainnya`, `/pegawai/tutup-slot`: seragam kanvas gelap + sheet, tombol pilih cepat alasan tolak QRIS, tombol WA hijau, dan validasi inline Bahasa Indonesia.
- **SEKARANG: Pemilik (`body.is-owner`):**
  - Navigasi 4 tab (`Ringkasan`, `Transaksi`, `Penjaga`, `Pengaturan`): bar jempol di HP, bar pil gelap atas di desktop (`>= 960px`), ditambah pil nama pemilik di pojok kanan atas menuju `/akun` (1 ketuk untuk ubah sandi atau keluar tanpa scroll).
  - `/pemilik` (Ringkasan): pemilih periode di kanvas gelap -> 4 KPI -> grid 2 kolom di desktop (Uang masuk & grafik harian di kiri; Dicatat per penjaga, Jam paling ramai, Per lapangan di kanan).
  - `/pemilik/transaksi`: pemilih periode di kanvas gelap -> filter metode (`>= 44px`) -> ringkasan total + tombol `Unduh CSV (Excel)` -> grid kartu transaksi 2 kolom di desktop.
  - `/pemilik/lapangan` (Pengaturan): grid 2 kolom di desktop (`Aturan pemesanan` + daftar 4 lapangan ringkas yang bisa diketuk untuk ubah di kiri; pintasan `Akun penjaga`, `Akun saya`, dan tombol merah `Keluar` di kanan).
  - `/pemilik/akun` (Akun penjaga): banner sandi sementara 1x tampil + salin, form tambah akun dengan validasi inline, grid kartu penjaga 2 kolom di desktop, dan riwayat perubahan akun.
- **SEKARANG: Masuk (`body.is-auth`) dan Akun Saya (`/akun`):**
  - `/masuk`: kanvas gelap + kartu masuk terpusat, tombol tampil/sembunyikan kata sandi, validasi inline Bahasa Indonesia, kotak akun demo dengan tombol 1-ketuk `Pakai`, tanpa tautan `Masuk pegawai` yang menunjuk diri sendiri di footer.
  - `/akun`: seragam untuk pegawai dan pemilik (2 kolom di desktop pada mode normal, 1 kartu terpusat saat wajib ganti kata sandi sementara), tombol tampil/sembunyikan kata sandi pada setiap kolom sandi, dan tombol merah `Keluar`.

## 4. Bahasa, Format, dan Aksesibilitas

- Bahasa Indonesia ringkas, tanpa en dash atau em dash (`CopyTest.php`). Rentang memakai tanda hubung biasa berspasi (`11.00 - 13.00 WIB` lewat `rentang_jam()`).
- Seluruh kontrol interaktif memiliki target sentuh `>= 44x44 px`, `cursor: pointer`, label terlihat, fokus keyboard jelas, dan menghormati `prefers-reduced-motion: reduce`.
- Kontras teks, placeholder, badge, dan kanvas gelap diverifikasi dengan `contrast-check.py` (WCAG AA `>= 4.5:1`).

## 5. Keputusan Terbuka & Belum Diuji

- **Logo (TERBUKA):** `logo.webp` masih hasil potong foto; versi vektor dari pemilik belum ada.
- **Belum diuji:** pengujian perangkat HP fisik (iOS Safari / Android Chrome), pembaca layar (NVDA / VoiceOver), dan Core Web Vitals lapangan (LCP, INP, CLS) serta UAT pemilik usaha.
