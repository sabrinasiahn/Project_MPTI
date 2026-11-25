<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use RuntimeException;
class GeminiClient
{
 public function generate(array $payload, ?float $deadline=null): array
 {
  if($deadline!==null && hrtime(true)/1e9 >= $deadline) throw new RuntimeException('Waktu pencarian habis.',504);
  $key=self::key();
  if(!$key) throw new RuntimeException('Kunci OmniRoute belum diatur.');
  $base=rtrim(config('services.omniroute.base_url','https://omni.seikouverse.com/v1'),'/');
  $model=self::model();
  $messages=[]; $toolIds=[];
  if(isset($payload['systemInstruction']['parts'])) $messages[]=['role'=>'system','content'=>implode("\n",array_column($payload['systemInstruction']['parts'],'text'))];
  foreach($payload['contents']??[] as $ci=>$c) { $parts=[]; foreach($c['parts']??[] as $p) { if(($p['inlineData']['mimeType']??'')==='application/pdf') { $parts=array_merge($parts,$this->pdfImages($p['inlineData']['data'],$deadline)); } else $parts[]=$p; } $payload['contents'][$ci]['parts']=$parts; }
  foreach($payload['contents']??[] as $ci=>$c) {
   $role=($c['role']??'user')==='model'?'assistant':'user'; $content=[]; $calls=[]; $responses=[];
   foreach($c['parts']??[] as $pi=>$p) {
    if(isset($p['text'])) $content[]=['type'=>'text','text'=>$p['text']];
    elseif(isset($p['inlineData'])) $content[]=['type'=>'image_url','image_url'=>['url'=>'data:'.$p['inlineData']['mimeType'].';base64,'.$p['inlineData']['data']]];
    elseif(isset($p['functionCall'])) { $f=$p['functionCall']; $id=$f['id']??"call_{$ci}_{$pi}"; $toolIds[$f['name']][]=$id; $calls[]=['id'=>$id,'type'=>'function','function'=>['name'=>$f['name'],'arguments'=>json_encode($this->objectArgs($f['args']??new \stdClass))]]; }
    elseif(isset($p['functionResponse'])) { $f=$p['functionResponse']; $queue=$toolIds[$f['name']]??[]; $id=$f['id']??($queue[0]??null); $index=array_search($id,$queue,true); if($index===false) throw new RuntimeException('ID hasil alat tidak valid.'); unset($queue[$index]); $toolIds[$f['name']]=array_values($queue); $queued=$id; $responses[]=['role'=>'tool','tool_call_id'=>$f['id']??$queued,'content'=>json_encode($f['response']??new \stdClass)]; }
   }
   if($content||$calls) { $message=['role'=>$role,'content'=>$content?(count($content)===1&&$content[0]['type']==='text'?$content[0]['text']:$content):null]; if($calls) $message['tool_calls']=$calls; $messages[]=$message; }
   foreach($responses as $response) $messages[]=$response;
  }
  $body=['model'=>$model,'messages'=>$messages,'temperature'=>$payload['generationConfig']['temperature']??0,'max_tokens'=>4096];
  if(isset($payload['tools'])) { $body['tools']=[]; foreach($payload['tools'] as $t) foreach($t['functionDeclarations']??[] as $f) $body['tools'][]=['type'=>'function','function'=>['name'=>$f['name'],'description'=>$f['description']??'','parameters'=>$this->lowerTypes($f['parameters']??['type'=>'object','properties'=>new \stdClass])]]; }
  if(($payload['generationConfig']['responseMimeType']??'')==='application/json') $body['response_format']=['type'=>'json_object'];
  $remaining=$deadline===null?60:$deadline-hrtime(true)/1e9;
  if($remaining<=0) throw new RuntimeException('Waktu pencarian habis.',504);
  try { $r=Http::withOptions(['verify'=>base_path('tools/cacert.pem')])->withToken($key)->withHeaders(['User-Agent'=>'curl/8.5.0'])->connectTimeout(min(10,$remaining))->timeout(min(60,$remaining))->post($base.'/chat/completions',$body); }
  catch(\Illuminate\Http\Client\ConnectionException $e) { throw new RuntimeException('OmniRoute tidak dapat dihubungi.',504); }
  if($deadline!==null && hrtime(true)/1e9 >= $deadline) throw new RuntimeException('Waktu pencarian habis.',504);
  if(!$r->successful()) throw new RuntimeException('OmniRoute gagal (HTTP '.$r->status().').',$r->status());
  $choice=$r->json('choices.0'); if(!$choice || ($choice['finish_reason']??'stop')==='length') throw new RuntimeException('OmniRoute tidak menyelesaikan permintaan.');
  $m=$choice['message']??[]; $parts=[]; if(is_string($m['content']??null)&&$m['content']!=='') $parts[]=['text'=>$m['content']]; foreach($m['tool_calls']??[] as $t) $parts[]=['functionCall'=>['id'=>$t['id'],'name'=>$t['function']['name'],'args'=>$this->decodeArgs($t['function']['arguments'])]]; return ['role'=>'model','parts'=>$parts];
 }
 protected function pdfImages(string $data, ?float $deadline): array
 {
  if($deadline!==null && hrtime(true)/1e9 >= $deadline) throw new RuntimeException('Waktu pencarian habis.',504);
  $dir=sys_get_temp_dir().'/pbt-visual-'.bin2hex(random_bytes(10));
  if(!mkdir($dir,0700)) throw new RuntimeException('Folder OCR tidak tersedia.');
  try {
   $bytes=base64_decode($data,true);
   if($bytes===false || strlen($bytes)>5*1024*1024) throw new RuntimeException('PDF maksimal 5 MB.');
   file_put_contents($dir.'/input.pdf',$bytes);
   $p=new \Symfony\Component\Process\Process([base_path('tools/ghostscript/bin/gswin64c.exe'),'-dSAFER','-dBATCH','-dNOPAUSE','-dFirstPage=1','-dLastPage=11','-sDEVICE=pnggray','-r150','-g2400x2400','-dPDFFitPage','-dFIXEDMEDIA','-sOutputFile='.$dir.'/page-%03d.png',$dir.'/input.pdf']);
   $p->setTimeout($deadline===null?60:max(1,min(60,$deadline-hrtime(true)/1e9))); $p->mustRun();
   $images=glob($dir.'/page-*.png');
   if(!$images || count($images)>10) throw new RuntimeException('OCR dibatasi 10 halaman, tanpa hasil parsial.');
   $parts=[]; $total=0;
   foreach($images as $image) { $total+=filesize($image); if($total>20*1024*1024) throw new RuntimeException('Gambar OCR terlalu besar.'); $parts[]=['inlineData'=>['mimeType'=>'image/png','data'=>base64_encode(file_get_contents($image))]]; }
   return $parts;
  } finally { foreach(glob($dir.'/*')?:[] as $f) unlink($f); rmdir($dir); }
 }
 public static function key(): ?string { return config('services.omniroute.key'); }
 public static function model(): string { return config('services.omniroute.model','zed-hosted/gemini-3.8-flash'); }
 public static function jsonObject(string $text): ?array {
  $text=trim($text);
  if(preg_match('/\A```(?:json)?\s*\R(.*?)\R```\z/s',$text,$m)) $text=$m[1];
  $object=json_decode($text);
  return $object instanceof \stdClass ? json_decode($text,true) : null;
 }
 private function objectArgs(mixed $args): object {
  if($args instanceof \stdClass) return $args;
  if(!is_array($args) || ($args!==[] && array_is_list($args))) throw new RuntimeException('Argumen alat harus objek JSON.');
  return (object)$args;
 }
 private function decodeArgs(string $json): array {
  try { $args=json_decode($json,false,512,JSON_THROW_ON_ERROR); } catch(\JsonException $e) { throw new RuntimeException('Argumen alat bukan JSON valid.',0,$e); }
  if(!$args instanceof \stdClass) throw new RuntimeException('Argumen alat harus objek JSON.');
  return json_decode($json,true);
 }
 private function lowerTypes(array $v):array { foreach($v as $k=>$x) { if($k==='type'&&is_string($x)) $v[$k]=strtolower($x); elseif($k==='properties' && $x===[]) $v[$k]=new \stdClass; elseif(is_array($x)) $v[$k]=$this->lowerTypes($x); } return $v; }
}
