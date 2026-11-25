<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\{Arsip, User};
use App\Services\PbtTools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Http, Storage};

class DocumentReadingTest extends TestCase
{
    use RefreshDatabase;

    private function setupDocument(): array
    {
        Storage::fake('public');
        Storage::disk('public')->put('arsip/read.pdf', "%PDF-1.4\noriginal\n%%EOF");
        $this->fakePdfRasterizer(); config(['services.omniroute.key' => 'test-key']);
        Http::preventStrayRequests();
        $user = User::create(['nama_seksi'=>'Seksi 3','username'=>'reader','password'=>'test-password','role'=>'pegawai']);
        $archive = Arsip::create(['nomor'=>'001','tahun'=>'2025','kecamatan'=>'Medan','kelurahan'=>'Mabar','nama_file'=>'read.pdf','pengunggah'=>'Seksi 1']);
        return [new PbtTools($user), $archive];
    }

    private function response(string $text): array
    {
        return ['choices'=>[['finish_reason'=>'stop','message'=>['content'=>json_encode(['text'=>$text])]]]];
    }

    public function test_read_is_persisted_and_reused_without_provider(): void
    {
        [$tools,$a]=$this->setupDocument();
        Http::fake(['*'=>Http::response($this->response('Luas 150 m2'))]);
        $first=$tools->run('baca_dokumen',['arsip_id'=>(string)$a->id]);
        $this->assertSame('Luas 150 m2',$first['text'] ?? null);
        $this->assertFalse($first['reused']);
        $this->assertDatabaseHas('document_readings',['arsip_id'=>$a->id,'text'=>'Luas 150 m2','source_sha256'=>hash('sha256',Storage::disk('public')->get('arsip/read.pdf'))]);
        $second=(new PbtTools(User::first()))->run('baca_dokumen',['arsip_id'=>(string)$a->id]);
        $this->assertTrue($second['reused']);
        $this->assertSame($first['text'],$second['text']);
        Http::assertSentCount(1);
    }

    public function test_changed_source_requires_new_read(): void
    {
        [$tools,$a]=$this->setupDocument();
        Http::fake(['*'=>Http::sequence()->push($this->response('Lama'))->push($this->response('Baru'))]);
        $tools->run('baca_dokumen',['arsip_id'=>(string)$a->id]);
        Storage::disk('public')->put('arsip/read.pdf',"%PDF-1.4\nchanged\n%%EOF");
        $result=$tools->run('baca_dokumen',['arsip_id'=>(string)$a->id]);
        $this->assertSame('Baru',$result['text'] ?? null);
        $this->assertFalse($result['reused']);
        $this->assertDatabaseCount('document_readings',1);
        Http::assertSentCount(2);
    }

    public function test_provider_error_or_empty_output_is_not_success(): void
    {
        [$tools,$a]=$this->setupDocument();
        Http::fake(['*'=>Http::sequence()->push(['error'=>[]],403)->push($this->response(''))]);
        foreach ([1,2] as $attempt) {
            $this->assertArrayHasKey('error',$tools->run('baca_dokumen',['arsip_id'=>(string)$a->id]));
            $this->assertDatabaseCount('document_readings',0);
        }
        Http::assertSentCount(2);
    }

    public function test_guest_cannot_read_and_unknown_id_never_calls_provider(): void
    {
        [$tools,$a]=$this->setupDocument();
        $this->postJson('/chatbot',['message'=>'baca dokumen'])->assertUnauthorized();
        $this->assertArrayHasKey('error',$tools->run('baca_dokumen',['arsip_id'=>'99999']));
        $this->assertArrayHasKey('error',$tools->run('baca_dokumen',[]));
        Http::assertNothingSent();
    }
}
