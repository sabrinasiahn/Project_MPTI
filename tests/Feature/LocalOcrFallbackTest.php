<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{Arsip,User};
use App\Services\{DocumentReader,LocalDocumentOcr,PbtOcr};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http,Storage,DB};
class LocalOcrFallbackTest extends TestCase {
 use RefreshDatabase;
 private function fixture() {
  Storage::fake('public'); Storage::disk('public')->put('arsip/local.pdf',"%PDF-1.4\nfixture");
  $this->fakePdfRasterizer(); config(['services.omniroute.key'=>'test']); Http::preventStrayRequests();
  return Arsip::create(['nomor'=>'001','tahun'=>'2025','kecamatan'=>'Medan','kelurahan'=>'Mabar','nama_file'=>'local.pdf','pengunggah'=>'Seksi 1']);
 }
 public function test_auth_failure_uses_local_and_reuses_cache() {
  $a=$this->fixture(); Http::fake(['*'=>Http::response(['error'=>[]],401)]);
  $this->mock(LocalDocumentOcr::class)->shouldReceive('read')->once()->andReturn(['text'=>'No. 001 / 2025','engine'=>'local-tesseract']);
  $first=app(DocumentReader::class)->read($a);
  $this->assertSame('local-tesseract',$first['engine']);
  $this->assertFalse($first['reused']);
  $this->assertTrue(app(DocumentReader::class)->read($a)['reused']);
  Http::assertSentCount(1);
  $this->assertDatabaseHas('document_readings',['arsip_id'=>$a->id,'model'=>'local-tesseract']);
 }
 public function test_exact_command_reads_without_chat_provider_and_preserves_zeros() {
  $a=$this->fixture(); $u=User::create(['nama_seksi'=>'Seksi 3','username'=>'local-reader','password'=>'password','role'=>'pegawai']);
  DB::table('document_readings')->insert(['arsip_id'=>$a->id,'source_sha256'=>hash('sha256',Storage::disk('public')->get('arsip/local.pdf')),'text'=>'No. 001 / 2025','model'=>'local-tesseract','read_at'=>now()]);
  $this->actingAs($u)->postJson('/chatbot',['message'=>'baca dokumen nomor 001/2025'])->assertOk()->assertJsonPath('reused',true)->assertJsonPath('engine','local-tesseract');
  $this->actingAs($u)->postJson('/chatbot',['message'=>'baca dokumen arsip'.$a->id])->assertOk()->assertJsonPath('reused',true);
  $this->actingAs($u)->postJson('/chatbot',['message'=>'baca dokumen nomor 001 tahun 2025'])->assertOk()->assertJsonPath('reused',true);
  $this->actingAs($u)->postJson('/chatbot',['message'=>'baca dokumen nomor 1/2025'])->assertOk()->assertJsonPath('answer','Nomor/tahun persis tidak ditemukan.');
  Http::assertNothingSent();
 }
 public function test_no_key_reads_locally_without_network() {
  $a=$this->fixture(); config(['services.omniroute.key'=>'']);
  $this->mock(LocalDocumentOcr::class)->shouldReceive('read')->once()->andReturn(['text'=>'raw text','engine'=>'local-tesseract']);
  $this->assertSame('local-tesseract',app(DocumentReader::class)->read($a)['engine']);
  Http::assertNothingSent();
 }
 public function test_upload_fallback_does_not_guess_metadata() {
  $this->fixture(); Http::fake(['*'=>Http::response(['error'=>[]],401)]);
  $this->mock(LocalDocumentOcr::class)->shouldReceive('read')->once()->andReturn(['text'=>'No. 001 / 2025','engine'=>'local-tesseract']);
  $r=app(PbtOcr::class)->read(Storage::disk('public')->path('arsip/local.pdf'));
  foreach(['nomor','tahun','kecamatan','kelurahan'] as $key) $this->assertSame('',$r[$key]);
  $this->assertSame('No. 001 / 2025',$r['text']);
 }
}
