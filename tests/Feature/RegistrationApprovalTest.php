<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function form(): array
    {
        $password = bin2hex(random_bytes(12));

        return ['name' => 'Warga Uji', 'nik' => '0000000000000007', 'email' => 'uji@example.test',
            'password' => $password, 'password_confirmation' => $password];
    }

    public function test_nik_is_required_exactly_sixteen_ascii_digits_and_never_flashed(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('name="nik"', false);
        foreach ([null, str_repeat('1', 15), str_repeat('1', 17), str_repeat('1', 15).'a'] as $nik) {
            $this->post('/daftar', ['nik' => $nik] + $this->form())->assertSessionHasErrors('nik');
            $this->assertNull(session()->getOldInput('nik'));
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_is_private_unique_and_requires_explicit_approval(): void
    {
        $data = $this->form();
        $this->post('/daftar', $data + ['is_active' => 1, 'approved_at' => now(), 'can_manage' => 1, 'role' => 'lurah'])
            ->assertRedirect('/masuk')->assertSessionHas('success');
        $this->assertGuest();
        $user = User::sole();
        $this->assertFalse($user->is_active);
        $this->assertSame('warga', $user->role);
        $this->assertFalse($user->can_manage);
        $this->assertNull($user->approved_at);
        $this->assertSame($data['nik'], $user->nik);
        $this->assertNotSame($data['nik'], DB::table('users')->value('nik'));
        $this->assertArrayNotHasKey('nik', $user->toArray());
        $this->assertArrayNotHasKey('nik_hash', $user->toArray());
        $this->post('/daftar', ['email' => 'lain@example.test'] + $data)->assertSessionHasErrors('nik');
        $this->assertDatabaseCount('users', 1);
        $this->post('/masuk', $data)->assertSessionHasErrors('email');
        $this->assertGuest();
        $url = '/kelola/akun/'.$user->id;
        $manager = User::factory()->create(['role' => 'petugas', 'can_manage' => true]);
        $this->actingAs($manager)->get('/kelola/akun')->assertSee('Menunggu persetujuan')->assertDontSee($data['nik']);
        $this->get($url.'/verifikasi')->assertOk()->assertSee($data['nik'])->assertSee('Setujui akun');
        $this->post($url.'/status', ['is_active' => 1])->assertForbidden();
        $this->post($url, $data + ['role' => 'petugas', 'is_active' => 1])->assertForbidden();
        $this->post($url.'/verifikasi')->assertSessionHasErrors('confirmed');
        $this->assertFalse($user->refresh()->is_active);
        $this->post($url.'/verifikasi', ['confirmed' => 1])->assertRedirect('/kelola/akun');
        $this->assertSame($manager->id, $user->refresh()->approved_by);
        $this->assertNotNull($user->approved_at);
        $this->post($url.'/verifikasi', ['confirmed' => 1])->assertStatus(409);
        $this->post('/keluar');
        $this->post('/masuk', $data)->assertRedirect('/warga/pengajuan');
        $this->assertAuthenticatedAs($user);
        $this->actingAs($manager)->post($url.'/status', ['is_active' => 0])->assertRedirect();
        $this->post($url.'/verifikasi', ['confirmed' => 1])->assertStatus(409);
        $this->assertFalse($user->refresh()->is_active);
    }

    public function test_rejection_requires_confirmation_and_releases_only_the_pending_identity(): void
    {
        $data = $this->form();
        $this->post('/daftar', $data)->assertRedirect('/masuk');
        $pending = User::sole();
        $url = '/kelola/akun/'.$pending->id;
        $manager = User::factory()->create(['role' => 'petugas', 'can_manage' => true]);
        $this->actingAs($manager)->get($url.'/verifikasi')->assertSee($url.'/tolak')->assertSee('Tolak pendaftaran');
        $this->post($url.'/tolak', ['confirmed' => 1])->assertSessionHasErrors('confirm_rejection');
        $this->assertTrue($pending->refresh()->awaitingApproval());
        $this->post($url.'/tolak', ['confirm_rejection' => 1])->assertRedirect('/kelola/akun');
        $this->assertModelMissing($pending);
        $this->assertModelExists($manager);
        $this->post('/keluar');
        $this->post('/daftar', $data)->assertRedirect('/masuk');
        $replacement = User::where('email', $data['email'])->sole();
        $this->assertSame($data['nik'], $replacement->nik);
        $this->assertTrue($replacement->awaitingApproval());
        $this->assertFalse($replacement->is_active);
    }

    public function test_rejection_cannot_delete_approved_or_legacy_accounts(): void
    {
        $this->post('/daftar', $this->form());
        $approved = User::sole();
        $this->actingAs(User::factory()->create(['role' => 'petugas', 'can_manage' => true]));
        $this->post('/kelola/akun/'.$approved->id.'/verifikasi', ['confirmed' => 1, 'confirm_rejection' => 1, 'reject' => 1])
            ->assertRedirect('/kelola/akun');
        $this->assertNotNull($approved->refresh()->approved_at);
        foreach ([true, false] as $active) {
            $approved->is_active = $active;
            $approved->save();
            $legacy = User::factory()->create(['role' => 'warga', 'is_active' => $active, 'can_manage' => false]);
            foreach ([$approved, $legacy] as $account) {
                $this->post('/kelola/akun/'.$account->id.'/tolak', ['confirm_rejection' => 1])->assertStatus(409);
                $this->assertSame($active, $account->refresh()->is_active);
            }
        }
    }

    public function test_only_an_active_account_manager_can_review_approve_or_reject(): void
    {
        $this->post('/daftar', $this->form());
        $user = User::sole();
        $url = '/kelola/akun/'.$user->id.'/verifikasi';
        $reject = '/kelola/akun/'.$user->id.'/tolak';
        $this->get($url)->assertRedirect('/masuk');
        $this->post($reject, ['confirm_rejection' => 1])->assertRedirect('/masuk');
        foreach (['warga', 'petugas', 'lurah'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'can_manage' => false]));
            $this->get($url)->assertForbidden();
            $this->post($url, ['confirmed' => 1])->assertForbidden();
            $this->post($reject, ['confirm_rejection' => 1])->assertForbidden();
        }
        $inactive = User::factory()->create(['role' => 'petugas', 'can_manage' => true, 'is_active' => false]);
        $this->actingAs($inactive)->post($url, ['confirmed' => 1])->assertRedirect('/masuk');
        $this->actingAs($inactive)->post($reject, ['confirm_rejection' => 1])->assertRedirect('/masuk');
        $this->assertFalse($user->refresh()->is_active);
    }
}
