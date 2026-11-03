# QZ Tray Setup Guide

## Instalasi & Setup

### 1. Install Dependencies
```bash
npm install
```

### 2. Download & Install QZ Tray
QZ Tray adalah aplikasi desktop yang memungkinkan printing langsung ke printer.

Download dari: https://qz.io/downloads/

Pilih versi sesuai OS Anda (Windows, macOS, atau Linux) dan install.

### 3. Konfigurasi

Tidak ada konfigurasi khusus. QZ Tray akan berjalan di background dan mendengarkan koneksi dari aplikasi web.

## Penggunaan

### Di Print View (Blade Template)

Toolbar button sudah di-update dengan QZ Tray support:

```html
<div class="toolbar">
    <button class="primary" @click="printWithQZ()">Cetak Invoice (QZ Tray)</button>
    <button class="secondary" onclick="window.print()">Cetak via Browser</button>
    <button onclick="window.close()">Tutup</button>
</div>
```

### Di Livewire Component

Gunakan Blade component `qz-print-button`:

```blade
<x-qz-print-button variant="primary" copies="1">
    Cetak dengan QZ Tray
</x-qz-print-button>
```

### JavaScript API

Di file JavaScript, gunakan global `window.QZTray`:

```javascript
// Print HTML content
await window.QZTray.printHTML(htmlContent, {
    printerName: 'Printer Name', // optional
    copies: 1,
    landscape: false,
    margins: { top: 0, right: 0, bottom: 0, left: 0 }
});

// Print from URL
await window.QZTray.printURL(url, {
    printerName: 'Printer Name',
    copies: 1
});

// Get list of available printers
const printers = await window.QZTray.getPrinters();

// Get default printer
const defaultPrinter = await window.QZTray.getDefaultPrinter();

// Disconnect
await window.QZTray.disconnect();
```

## Troubleshooting

### QZ Tray tidak terkoneksi
- Pastikan aplikasi QZ Tray sudah terinstall dan berjalan
- Cek di system tray apakah QZ Tray ada
- Restart aplikasi QZ Tray jika perlu

### Print tidak jalan
- Pastikan printer sudah connected dan online
- Check console browser untuk error message
- Try fallback ke browser print dialog (tombol "Cetak via Browser")

### Printer tidak ditemukan
- Pastikan printer sudah configured di system
- QZ Tray hanya bisa akses printer yang visible di system

## Files Modified

- `package.json` - Added qz-tray dependency
- `resources/js/app.js` - Import QZ Tray utility
- `resources/js/utils/qz-tray.js` - QZ Tray helper functions
- `resources/views/components/qz-print-button.blade.php` - Blade component for print button
- `resources/views/prints/sales-invoice.blade.php` - Updated print template
- `resources/views/prints/partials/nota-style.blade.php` - Added secondary button style

## Status

✅ **SELESAI** - Semua print templates sudah di-update dengan QZ Tray button.

### Updated Templates:
✅ sales-invoice.blade.php
✅ delivery-order.blade.php
✅ goods-receive.blade.php
✅ purchase-invoice.blade.php
✅ purchase-order.blade.php
✅ transfer-stock.blade.php
✅ direct-sale-receipt.blade.php
✅ purchase-return.blade.php
✅ purchase-return-invoice.blade.php
✅ sales-return.blade.php
✅ sales-return-invoice.blade.php
✅ transaction-report.blade.php

## Next Steps - Optional Enhancements

1. **Printer Selection Dialog** - Tambah dropdown untuk select printer sebelum print
2. **Printer Configuration** - UI untuk setup default printer, margin, landscape/portrait
3. **Print Queue History** - Track print history untuk audit/reporting
4. **Batch Printing** - Cetak multiple dokumen sekaligus
