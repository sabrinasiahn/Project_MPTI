<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use App\Models\User;
use App\Services\PbtTools;

class SmartPbtTest extends TestCase
{
    use RefreshDatabase;

    private function akun(string $seksi = 'Seksi 1'): User
    {
        return User::create(['nama_seksi' => $seksi, 'username' => uniqid('uji'), 'password' => 'UjiAman123!', 'role' => 'pegawai']);
    }

    public function test_registrasi_menolak_nomor_dan_email_tidak_sesuai(): void
    {
        foreach (['+628****7890', '0812-34567890'] as $nomor) {
            $this->post('/register', ['nama_seksi' => 'Seksi 3', 'username' => 'uji', 'no_hp' => $nomor, 'email' => 'uji@yahoo.com', 'password' => 'UjiAman123!', 'confirm_password' => 'UjiAman123!'])->assertSessionHasErrors(['no_hp', 'email']);
        }
    }

    public function test_ocr_dibatasi_untuk_pengelola(): void
    {
        $this->actingAs($this->akun('Seksi 3'))->postJson('/pbt/ocr')->assertForbidden();
    }

    public function test_ocr_memvalidasi_dan_merapikan_hasil(): void
    {
        $this->fakePdfRasterizer(); config(['services.omniroute.key' => 'kunci-uji']);
        Http::fake(['*' => Http::response(['choices'=>[['finish_reason'=>'stop','message'=>['content'=>json_encode(['nomor'=>'1000','tahun'=>'2025','kecamatan'=>'MEDAN DELI','kelurahan'=>'MABAR'])]]]])]);
        $file = UploadedFile::fake()->createWithContent('pbt.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
        $this->actingAs($this->akun())->postJson('/pbt/ocr', ['file' => $file])->assertOk()->assertJsonPath('data.kecamatan', 'Medan Deli')->assertJsonPath('data.nomor', '1000');
    }

    public function test_alat_rahasia_menolak_seksi_tiga(): void
    {
        $tools = new PbtTools($this->akun('Seksi 3'));
        foreach (['jumlah_arsip', 'pengajuan_menunggu', 'jatuh_tempo'] as $name) {
            $this->assertSame('Akses ditolak. Fitur ini tidak tersedia untuk peran Anda.', $tools->run($name, [])['error']);
        }
    }
}
