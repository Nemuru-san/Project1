<?php

namespace App\Console\Commands;

use App\Services\QzTraySigner;
use Illuminate\Console\Command;

class GenerateQzCertificate extends Command
{
    protected $signature = 'qz:generate-certificate
                            {--days=3650 : Masa berlaku sertifikat (hari)}
                            {--force : Timpa sertifikat yang sudah ada}';

    protected $description = 'Buat private key + sertifikat untuk menandatangani permintaan cetak QZ Tray';

    public function handle(QzTraySigner $signer): int
    {
        if ($signer->isConfigured() && ! $this->option('force')) {
            $this->warn('Sertifikat QZ Tray sudah ada. Pakai --force untuk membuat ulang (override.crt di semua PC harus diganti).');
            $this->line('Sertifikat: '.$signer->certificatePath());

            return self::FAILURE;
        }

        $name = config('app.name', 'ERP');
        $signer->generate($name.' QZ Tray', $name, (int) $this->option('days'));

        $this->info('Sertifikat QZ Tray berhasil dibuat.');
        $this->line('Private key : '.$signer->privateKeyPath().'  (RAHASIA, jangan dibagikan)');
        $this->line('Sertifikat  : '.$signer->certificatePath());
        $this->newLine();
        $this->line('Di setiap PC yang mencetak: salin isi sertifikat ke folder instalasi QZ Tray sebagai "override.crt"');
        $this->line('(mis. C:\\Program Files\\QZ Tray\\override.crt), lalu restart QZ Tray. Lihat QZ_TRAY_SETUP.md.');

        return self::SUCCESS;
    }
}
