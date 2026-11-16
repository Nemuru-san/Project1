# QZ Tray Setup Guide

QZ Tray adalah aplikasi desktop yang membuat browser bisa mencetak langsung ke printer, tanpa dialog print.

## Cara kerja cetak

Semua halaman print (`resources/views/prints/*`) memuat [`prints/partials/qz-tray-script.blade.php`](resources/views/prints/partials/qz-tray-script.blade.php).
Skrip itu **tidak** mengirim HTML ke QZ. Halaman diubah jadi teks lebar tetap lalu dikirim sebagai perintah
RAW ESC/P ke printer dot-matrix (LX-310), jadi printer memakai font bawaannya sendiri dan hasilnya tajam.

- Printer: otomatis pilih printer bernama `LX-310` bila ada, kalau tidak pakai printer default.
- Kepadatan huruf: `printWithQZTray({ cpi: 10 | 12 | 17 })` → 78 / 94 / 134 kolom.
- Panjang lembar continuous form: `pageLines` (default 33 baris = 14 cm).
- Struk thermal: `printWithQZTray({ escpos: true, width: 42 })` (80 mm, potong kertas otomatis).
- Tombol **Preview Teks** menampilkan teks persis seperti yang dikirim ke printer.
- Bila QZ gagal, otomatis jatuh ke cetak browser (`window.print()`).

## Instalasi

### 1. Server: buat sertifikat penandatangan (sekali saja)

```bash
php artisan qz:generate-certificate
```

Ini membuat:

- `storage/app/private/qz/private-key.pem`: **rahasia**, tidak ikut git, jangan dibagikan.
- `storage/app/private/qz/digital-certificate.txt`: sertifikat publik.

Setiap permintaan cetak ditandatangani server (`POST /qz/sign`, SHA512) dan sertifikatnya diambil dari
`GET /qz/certificate`. Keduanya hanya untuk user yang sudah login.

Lokasi file bisa diganti lewat `.env`: `QZ_CERTIFICATE_PATH`, `QZ_PRIVATE_KEY_PATH`, `QZ_PRIVATE_KEY_PASSPHRASE`.
Untuk membuat ulang: `php artisan qz:generate-certificate --force` (lalu ganti `override.crt` di semua PC).

Bila sertifikat belum dibuat, cetak tetap berjalan tanpa tanda tangan (QZ akan menampilkan dialog "Untrusted website").

### 2. Setiap PC yang mencetak

1. Download & install QZ Tray: https://qz.io/download/
2. Salin isi `digital-certificate.txt` (atau buka `/qz/certificate` saat login lalu simpan) ke folder instalasi QZ Tray
   dengan nama **`override.crt`**, mis. `C:\Program Files\QZ Tray\override.crt`.
3. Restart QZ Tray (klik kanan ikon di system tray → Exit, lalu buka lagi).
4. Saat cetak pertama, QZ menanyakan izin untuk situs ini: centang **Remember this decision** lalu **Allow**.
   Setelah itu cetak berjalan tanpa dialog.

## Troubleshooting

### Masih muncul "Untrusted website" / tidak bisa centang Remember
- Pastikan `override.crt` sama persis dengan sertifikat di server (kalau server membuat ulang sertifikat, ganti juga di PC).
- Pastikan QZ Tray sudah di-restart setelah menyalin `override.crt`.
- Cek `/qz/certificate` bisa dibuka saat login (404 = sertifikat belum dibuat di server).

### QZ Tray tidak terkoneksi
- Pastikan aplikasi QZ Tray sudah terinstall dan berjalan (ikon di system tray).

### Hasil cetak terpotong / terlalu lebar
- Gunakan **Preview Teks** untuk melihat teks yang dikirim.
- Coba `cpi` lebih besar (12 atau 17) untuk dokumen yang lebar.

### Printer tidak ditemukan
- QZ Tray hanya bisa mengakses printer yang terpasang di Windows.

## Catatan

`resources/js/utils/qz-tray.js` (`window.QZTray`, cetak HTML) dan komponen `x-qz-print-button` adalah cara lama dan
tidak dipakai halaman print. Halaman print memakai skrip mandiri di partial di atas.
