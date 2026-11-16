<?php

namespace App\Http\Controllers;

use App\Services\QzTraySigner;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Endpoint yang dipanggil skrip QZ Tray di halaman print:
 * sertifikat publik dan tanda tangan atas setiap permintaan cetak.
 */
class QzTrayController extends Controller
{
    public function certificate(QzTraySigner $signer): Response
    {
        $certificate = $signer->certificate();

        abort_if($certificate === null, 404, 'Sertifikat QZ Tray belum dibuat.');

        return response($certificate, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }

    public function sign(Request $request, QzTraySigner $signer): Response
    {
        $data = $request->validate(['request' => ['required', 'string', 'max:65535']]);

        abort_unless($signer->isConfigured(), 404, 'Sertifikat QZ Tray belum dibuat.');

        return response($signer->sign($data['request']), 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
