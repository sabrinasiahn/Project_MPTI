<?php
namespace App\Http\Controllers;

use App\Services\PbtOcr;
use Illuminate\Http\Request;

class OcrController extends Controller
{
    public function __invoke(Request $request, PbtOcr $ocr)
    {
        $user = $request->user();
        abort_unless($user->role === 'admin' || in_array(strtolower($user->nama_seksi), ['seksi 1', 'pemetaan']), 403);
        $request->validate(['file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120'], [
            'file.required' => 'Pilih berkas terlebih dahulu.', 'file.mimes' => 'Gunakan berkas PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);
        try {
            return response()->json(['data' => $ocr->read($request->file('file')->getRealPath()), 'message' => 'Periksa hasil OCR sebelum menyimpan.']);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }
    }
}
