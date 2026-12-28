<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_access_is_owner_scoped_and_registration_cannot_grant_privileges(): void
    {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->get('/warga/pengajuan')->assertRedirect('/masuk');
        $this->post('/daftar', ['name' => 'Warga Tes', 'nik' => '0000000000000002', 'email' => 'akun@example.test', 'password' => 'Teknik-Uji-8080', 'password_confirmation' => 'Teknik-Uji-8080', 'role' => 'lurah', 'can_manage' => true])->assertRedirect();
        $u = User::firstOrFail();
        $this->assertGuest();
        $this->assertFalse($u->is_active);
        $manager = User::factory()->create(['role' => 'petugas', 'can_manage' => true]);
        $this->actingAs($manager)->post('/kelola/akun/'.$u->id.'/verifikasi', ['confirmed' => 1])->assertRedirect('/kelola/akun');
        $this->post('/keluar');
        $this->post('/masuk', ['email' => $u->email, 'password' => 'Teknik-Uji-8080'])->assertRedirect('/warga/pengajuan');
        $this->assertAuthenticatedAs($u);
        $this->assertSame('warga', $u->role);
        $this->assertFalse($u->can_manage);
        $this->get('/petugas/pengajuan')->assertForbidden();
        $this->get('/lurah/pengesahan')->assertForbidden();
        $other = User::factory()->create();
        Inbox::send($other->id, 'Khusus', 'Privat pengajuan', '/warga/pengajuan');
        $this->get('/notifikasi')->assertOk()->assertDontSee('Privat pengajuan');
        $this->post('/notifikasi/1')->assertNotFound();
        $this->actingAs($other)->post('/notifikasi/1')->assertRedirect('/warga/pengajuan');
        $this->assertNotNull(\DB::table('notices')->first()->read_at);
        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_staff_access_inactive_sessions_and_tracking(): void
    {
        $u = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($u)->get('/kelola/akun')->assertForbidden();
        $u->forceFill(['is_active' => false])->save();
        $this->get('/profil')->assertRedirect('/masuk');
        $this->assertGuest();
        $this->get('/lacak?nomor=tidakada')->assertOk()->assertSee('tidak ditemukan');
    }
}
