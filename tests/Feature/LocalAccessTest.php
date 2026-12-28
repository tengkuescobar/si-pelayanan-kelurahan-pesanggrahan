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
        $this->post('/daftar', ['name' => 'Pemohon contoh', 'nik' => '0000000000000001', 'email' => 'tes@demo.test', 'role' => 'petugas', 'password' => 'Demo!bukanasli91', 'password_confirmation' => 'Demo!bukanasli91'])->assertRedirect('/masuk');
        $this->assertGuest();
        $user = User::sole();
        $this->assertSame('warga', $user->role);
        $manager = User::factory()->create(['role' => 'petugas', 'can_manage' => true]);
        $this->actingAs($manager)->post('/kelola/akun/'.$user->id.'/verifikasi', ['confirmed' => 1])->assertRedirect('/kelola/akun');
        $this->app['auth']->forgetGuards();
        $this->post('/masuk', ['email' => 'tes@demo.test', 'password' => 'Demo!bukanasli91'])->assertRedirect('/layanan/1/ajukan');
        $this->post('/keluar');
        $this->get('/masuk?lanjut=//evil.invalid')->assertOk();
        $this->post('/masuk', ['email' => 'tes@demo.test', 'password' => 'Demo!bukanasli91'])->assertRedirect('/warga/pengajuan');
    }
}
