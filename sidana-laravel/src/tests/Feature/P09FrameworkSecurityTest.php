<?php

namespace Tests\Feature;

use App\Models\Pengumuman;
use App\Models\User;

/** Pertemuan 9 — Mass Assignment, SQL Injection, XSS, konfigurasi. */
class P09FrameworkSecurityTest extends SidanaTestCase
{
    public function test_registrasi_mengabaikan_field_role_dan_organisasi(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup', 'nim' => '2209999999', 'email' => 'penyusup@sidana.test',
            'password' => 'Rahasia2026', 'password_confirmation' => 'Rahasia2026',
            'role' => 'admin', 'is_active' => 1, 'organisasi_id' => 1,
        ])->assertRedirect('/');

        $u = User::where('email', 'penyusup@sidana.test')->first();
        $this->assertSame('mahasiswa', $u->role);
        $this->assertNull($u->organisasi_id);
    }

    public function test_edit_profil_tidak_bisa_mengubah_role(): void
    {
        $budi = $this->akun('budi');
        $this->actingAs($budi)->patch('/profil', [
            'name' => 'Budi S', 'role' => 'keuangan', 'organisasi_id' => 3,
        ])->assertSessionHasNoErrors();

        $budi->refresh();
        $this->assertSame('Budi S', $budi->name);
        $this->assertSame('mahasiswa', $budi->role);
    }

    public function test_pencarian_memperlakukan_input_sebagai_data(): void
    {
        $res = $this->actingAs($this->akun('budi'))->get('/proposal?q='.urlencode("' OR '1'='1"));
        $res->assertOk()->assertSee('Tidak ada proposal');
        // Proposal organisasi lain tidak ikut muncul.
        $res->assertDontSee('Kontes Robot');
    }

    public function test_parameter_sort_di_luar_allowlist_diabaikan(): void
    {
        $this->actingAs($this->akun('budi'))
            ->get('/proposal?sort='.urlencode('(SELECT password FROM users)'))
            ->assertOk();
    }

    public function test_pengumuman_berisi_html_ditampilkan_sebagai_teks(): void
    {
        $p = new Pengumuman(['judul' => 'Uji', 'isi' => '<script>alert(1)</script><b>tebal</b>']);
        $p->user_id = $this->akun('verifikator')->id;
        $p->save();

        $this->actingAs($this->akun('budi'))->get('/pengumuman')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_mahasiswa_tidak_bisa_menulis_pengumuman(): void
    {
        $this->actingAs($this->akun('budi'))
            ->post('/pengumuman', ['judul' => 'x', 'isi' => 'y'])->assertForbidden();
    }

    public function test_header_keamanan_terpasang(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_konfigurasi_produksi_debug_mati(): void
    {
        // .env.example (template produksi) harus mematikan debug.
        $env = file_get_contents(base_path('.env.example'));
        $this->assertMatchesRegularExpression('/^APP_DEBUG=false$/m', $env);
        $this->assertMatchesRegularExpression('/^APP_ENV=production$/m', $env);
    }

    public function test_login_gagal_dibatasi_rate_limit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'budi@sidana.test', 'password' => 'salah'.$i]);
        }
        $this->post('/login', ['email' => 'budi@sidana.test', 'password' => 'salah'])->assertStatus(429);
    }
}
