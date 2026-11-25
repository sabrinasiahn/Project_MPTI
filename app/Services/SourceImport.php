<?php
namespace App\Services;
use App\Models\Arsip;
use Illuminate\Support\Facades\Storage;
class SourceImport
{
 public function import(string $source, string $path, callable $ocr): array {
  if(!preg_match('/^[A-Za-z0-9_-]+$/D',$source)) throw new \RuntimeException('Invalid source ID');
  $hash=hash_file('sha256',$path);$disk=Storage::disk('public');
  foreach(Arsip::cursor() as $row){
   $existing=$disk->path('arsip/'.$row->nama_file);
   if(is_file($existing) && hash_file('sha256',$existing)===$hash)
    return ['status'=>'duplicate_verified','reason'=>'sha256_equal','archive_id'=>$row->id,'sha256'=>$hash];
  }
  $data=$ocr($path);$name='drive_'.$source.'.pdf';
  if(Arsip::where('nama_file',$name)->exists()) throw new \RuntimeException('Source content changed; manual review required');
  if(!$disk->put('arsip/'.$name,file_get_contents($path))) throw new \RuntimeException('File copy failed');
  $row=Arsip::create($data+['nama_file'=>$name,'pengunggah'=>'Impor OCR','status'=>'Aktif','status_pinjam'=>'Tersedia']);
  return ['status'=>'imported','archive_id'=>$row->id,'sha256'=>$hash,'metadata'=>$data];
 }
}
