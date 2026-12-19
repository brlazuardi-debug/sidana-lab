<?php

namespace Tests\Feature;

use App\Models\Proposal;
use Laravel\Sanctum\Sanctum;

/** Pertemuan 12 — API Security (Sanctum), BOLA, BFLA, rate limit. */
class P12ApiSecurityTest extends SidanaTestCase
{
    public function test_tanpa_token_mendapat_401_json(): void
    {
        $this->getJson('/api/v1/pengajuan')->assertUnauthorized();
        $this->get('/api/v1/pengajuan')->assertUnauthorized(); // tanpa header Accept pun tetap JSON 401
    }

    public function test_bola_proposal_organisasi_lain_ditolak(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['pengajuan:read']);
        $milikSiti = $this->proposalMilik('siti');
        $milikBudi = $this->proposalMilik('budi');

        $this->getJson("/api/v1/pengajuan/{$milikSiti->id}")->assertForbidden();
        $this->getJson("/api/v1/pengajuan/{$milikBudi->id}")->assertOk()->assertJsonPath('data.id', $milikBudi->id);
    }

    public function test_enumerasi_id_tidak_membocorkan_data(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['pengajuan:read']);
        $orgBudi = $this->akun('budi')->organisasi_id;

        foreach (Proposal::pluck('organisasi_id', 'id') as $id => $org) {
            $this->getJson("/api/v1/pengajuan/{$id}")->assertStatus($org === $orgBudi ? 200 : 403);
        }
    }

    public function test_respons_tidak_memuat_data_sensitif(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['pengajuan:read']);
        $p = $this->proposalMilik('budi');

        $json = $this->getJson("/api/v1/pengajuan/{$p->id}")->assertOk()->getContent();
        foreach (['password', 'nik', 'no_rekening', 'pin', 'remember_token', 'stored_path', 'email'] as $kunci) {
            $this->assertStringNotContainsString("\"{$kunci}\"", $json, "Field {$kunci} bocor");
        }
    }

    public function test_token_tanpa_ability_yang_sesuai_ditolak(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['profil:read']);
        $this->getJson('/api/v1/pengajuan')->assertForbidden();
        $this->postJson('/api/v1/dompet/tarik', ['jumlah' => 10000, 'pin' => '246810'])->assertForbidden();
    }

    public function test_bfla_endpoint_admin_ditolak_untuk_mahasiswa(): void
    {
        // Bahkan jika mahasiswa entah bagaimana memiliki token ber-ability admin:users,
        // pemeriksaan peran (can:akses-admin) tetap menolak.
        Sanctum::actingAs($this->akun('budi'), ['admin:users']);
        $this->getJson('/api/v1/admin/pengguna')->assertForbidden();

        Sanctum::actingAs($this->akun('admin'), ['admin:users']);
        $this->getJson('/api/v1/admin/pengguna')->assertOk();
    }

    public function test_patch_profil_api_tidak_bisa_mengubah_role(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['profil:update']);
        $this->patchJson('/api/v1/profil', ['name' => 'Budi', 'role' => 'admin'])->assertOk()
            ->assertJsonPath('data.peran', 'mahasiswa');
    }

    public function test_login_api_memberi_token_baca_saja_dan_berkedaluwarsa(): void
    {
        $res = $this->postJson('/api/v1/login', ['email' => 'budi@sidana.test', 'password' => 'Sidana2026'])
            ->assertOk()->json();

        $this->assertSame(['pengajuan:read', 'profil:read', 'dompet:read'], $res['abilities']);
        $this->assertNotNull($res['expires_at']);

        $this->withToken($res['token'])->postJson('/api/v1/dompet/tarik', ['jumlah' => 10000, 'pin' => '246810'])
            ->assertForbidden();
    }

    public function test_brute_force_pin_lewat_api_dibatasi(): void
    {
        Sanctum::actingAs($this->akun('budi'), ['dompet:withdraw']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/dompet/tarik', ['jumlah' => 10000, 'pin' => sprintf('%06d', $i)])->assertStatus(422);
        }
        $this->postJson('/api/v1/dompet/tarik', ['jumlah' => 10000, 'pin' => '246810'])->assertStatus(429);
    }

    public function test_token_dicabut_tidak_bisa_dipakai_lagi(): void
    {
        $token = $this->postJson('/api/v1/login', ['email' => 'budi@sidana.test', 'password' => 'Sidana2026'])->json('token');
        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/profil')->assertUnauthorized();
    }
}
