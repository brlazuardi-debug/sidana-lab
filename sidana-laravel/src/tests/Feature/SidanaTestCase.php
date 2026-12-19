<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class SidanaTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['sidana.latensi_bank_ms' => 0]);
        $this->seed(DatabaseSeeder::class);
    }

    protected function akun(string $nama): User
    {
        return User::where('email', "{$nama}@sidana.test")->firstOrFail();
    }

    protected function proposalMilik(string $nama, ?string $status = null): Proposal
    {
        return Proposal::where('user_id', $this->akun($nama)->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->firstOrFail();
    }
}
