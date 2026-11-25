<?php
namespace App\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class LocalDocumentOcr
{
    public function read(string $path, ?float $deadline = null): array
    {
        $deadline ??= hrtime(true) / 1e9 + 140;
        $gs = $this->binary(array_merge([base_path('tools/ghostscript/bin/gswin64c.exe')], glob('C:/Program Files/gs/*/bin/gswin64c.exe') ?: []));
        $tesseract = $this->binary([base_path('tools/tesseract/tesseract.exe'), 'C:/Program Files/Tesseract-OCR/tesseract.exe']);
        $dir = sys_get_temp_dir().'/pbt-ocr-'.bin2hex(random_bytes(12));
        if (!mkdir($dir, 0700)) { throw new RuntimeException('Folder OCR sementara tidak tersedia.'); }
        try {
            $images = [$path];
            if (mime_content_type($path) === 'application/pdf') {
                $this->run([$gs,'-dSAFER','-dBATCH','-dNOPAUSE','-dFirstPage=1','-dLastPage=11','-sDEVICE=pnggray','-r200','-sOutputFile='.$dir.'/page-%03d.png',$path], $deadline);
                $images = glob($dir.'/page-*.png');
                if (!$images || count($images) > 10) { throw new RuntimeException('OCR lokal dibatasi 10 halaman. Tidak ada hasil parsial yang disimpan.'); }
            }
            $language = is_file(dirname($tesseract).'/tessdata/ind.traineddata') ? 'ind+eng' : 'eng';
            $pages = [];
            foreach ($images as $image) {
                $pages[] = trim($this->run([$tesseract,$image,'stdout','--tessdata-dir',dirname($tesseract).'/tessdata','-l',$language,'--psm','11'], $deadline));
            }
            $text = trim(implode("\n\n",$pages));
            if ($text === '' || strlen($text) > 200000) { throw new RuntimeException('OCR lokal tidak menemukan teks terbaca. Tidak ada hasil yang disimpan.'); }
            return ['text'=>$text,'engine'=>'local-tesseract'];
        } finally {
            foreach (glob($dir.'/*') ?: [] as $file) { unlink($file); }
            rmdir($dir);
        }
    }

    private function binary(array $paths): string
    {
        foreach ($paths as $path) { if (is_file($path)) { return $path; } }
        throw new RuntimeException('Mesin OCR lokal belum tersedia. Hubungi administrator.');
    }

    private function run(array $command, float $deadline): string
    {
        $remaining = $deadline - hrtime(true) / 1e9;
        if ($remaining <= 0) { throw new RuntimeException('OCR lokal melewati batas waktu.',504); }
        $process = new Process($command, null, null, null, min(90,$remaining));
        try { $process->mustRun(); }
        catch (\Symfony\Component\Process\Exception\ExceptionInterface $e) { throw new RuntimeException('OCR lokal gagal membaca berkas atau melewati batas waktu.',0,$e); }
        return $process->getOutput();
    }
}
