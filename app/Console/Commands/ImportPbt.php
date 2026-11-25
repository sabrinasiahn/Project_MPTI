<?php
namespace App\Console\Commands;

use App\Models\Arsip;
use App\Services\PbtOcr;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportPbt extends Command
{
    protected $signature = 'pbt:import {folder} {--tahun=} {--jeda=5}';
    protected $description = 'Impor PDF PBT melalui OCR dengan laporan CSV';

    public function handle(PbtOcr $ocr): int
    {
        $folder = realpath($this->argument('folder'));
        if (!$folder || !is_dir($folder)) { $this->error('Folder tidak ditemukan.'); return 1; }
        $report = storage_path('app/laporan-pbt-'.date('Ymd-His').'.csv');
        $csv = fopen($report, 'w');
        fputcsv($csv, ['file','nomor','tahun','kecamatan','kelurahan','hasil']);
        foreach (new \DirectoryIterator($folder) as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'pdf') { continue; }
            $data = ['nomor'=>'','tahun'=>'','kecamatan'=>'','kelurahan'=>''];
            try {
                $data = $ocr->read($file->getPathname());
                if ($this->option('tahun') && $data['tahun'] !== (string)$this->option('tahun')) { throw new \RuntimeException('Tahun OCR tidak sesuai filter.'); }
                if (Arsip::where('nomor', $data['nomor'])->where('tahun', $data['tahun'])->exists()) { $status = 'Duplikat, dilewati'; }
                else {
                    $name = preg_replace('/[^a-zA-Z0-9_-]/','_', $data['nomor'].'_'.$data['tahun']).'_'.bin2hex(random_bytes(5)).'.pdf';
                    Storage::disk('public')->put('arsip/'.$name, file_get_contents($file->getPathname()));
                    try { Arsip::create($data + ['nama_file'=>$name,'pengunggah'=>'Impor OCR','status'=>'Aktif','status_pinjam'=>'Tersedia']); }
                    catch (\Throwable $e) { Storage::disk('public')->delete('arsip/'.$name); throw $e; }
                    $status = 'Berhasil';
                }
            } catch (\Throwable $e) { $status = 'Gagal: '.$e->getMessage(); }
            fputcsv($csv, [$file->getFilename(),$data['nomor'],$data['tahun'],$data['kecamatan'],$data['kelurahan'],$status]);
            $this->line($file->getFilename().': '.$status);
            sleep(max(0, (int)$this->option('jeda')));
        }
        fclose($csv);
        $this->info('Laporan: '.$report);
        return 0;
    }
}
