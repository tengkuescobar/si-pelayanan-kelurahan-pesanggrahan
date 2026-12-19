<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_cannot_seed_the_wrong_database_or_publish_credentials(): void
    {
        $this->artisan('portal:akun-demo')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_citizen_keeps_service_destination_and_cannot_steal_roles(): void
    {
        $this->seed();
        $this->get('/layanan/1/ajukan')->assertRedirect('/masuk');
        $this->post('/daftar', ['name' => 'Pemohon contoh', 'email' => 'tes@demo.test', 'role' => 'petugas', 'password' => 'Demo!bukanasli91', 'password_confirmation' => 'Demo!bukanasli91'])->assertRedirect('/layanan/1/ajukan');
        $this->assertSame('warga', User::sole()->role);
        $this->post('/keluar');
        $this->get('/masuk?lanjut=//evil.invalid')->assertOk();
        $this->post('/masuk', ['email' => 'tes@demo.test', 'password' => 'Demo!bukanasli91'])->assertRedirect('/warga/pengajuan');
    }
}
