<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ComplaintCategory;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManagementTest extends TestCase
{
    use RefreshDatabase;

    private function manager(bool $active = true): User
    {
        return User::factory()->create(['role' => 'petugas', 'is_active' => $active, 'can_manage' => false]);
    }

    private function definition(): array
    {
        return [
            'code' => 'surat_uji', 'name' => 'Surat Uji', 'category' => 'Administrasi', 'description' => 'Untuk pengujian.',
            'active' => 1, 'physical' => 1, 'approval_role' => 'lurah', 'requires_signature' => 1,
            'fields' => [
                ['key' => 'nama', 'label' => 'Nama pemohon', 'type' => 'text', 'required' => '1'],
                ['key' => 'alasan', 'label' => 'Alasan', 'type' => 'select', 'required' => '0', 'options' => "Sekolah\r\nKerja"],
            ],
            'requirements' => [['key' => 'form', 'label' => 'Formulir', 'required' => '1', 'template' => 'f102.pdf']],
        ];
    }

    public function test_service_editor_only_versions_changes_and_preserves_existing_applications(): void
    {
        $data = $this->definition();
        $this->actingAs($this->manager())->get('/kelola/layanan/tambah')->assertOk()->assertSee('Tambah persyaratan');
        $this->post('/kelola/layanan', $data)->assertSessionHasNoErrors()->assertRedirect('/kelola/layanan');
        $service = Service::sole();
        $this->assertSame(1, $service->version);
        $this->assertSame(['Sekolah', 'Kerja'], $service->fields[1]['options']);
        $this->assertFalse($service->fields[1]['required']);
        $this->get('/kelola/layanan')->assertOk()->assertSee('Surat Uji');
        $path = "/kelola/layanan/$service->id";
        $this->get("$path/ubah")->assertOk()->assertSee('fields[0][key]', false)
            ->assertSee('requirements[0][label]', false)->assertSee('f102.pdf')->assertSee('Sekolah');
        $snapshot = $service->toArray();
        $application = Application::create([
            'reference' => 'UJI-KELOLA', 'user_id' => User::factory()->create()->id, 'service_id' => $service->id,
            'status' => 'submitted', 'snapshot' => $snapshot, 'data' => ['nama' => 'Uji'],
        ]);
        $data['version'] = 1;
        unset($data['requirements'][0]['template']);
        $this->post($path, $data)->assertSessionHasNoErrors()->assertRedirect('/kelola/layanan');
        $this->assertSame(1, $service->refresh()->version);
        $changes = ['approval_role' => 'petugas', 'requires_signature' => 0, 'active' => 0] + $data;
        $this->post($path, $changes)->assertSessionHasNoErrors()->assertRedirect('/kelola/layanan');
        $this->assertSame(2, $service->refresh()->version);
        $this->assertSame('petugas', $service->approval_role);
        $this->assertFalse($service->active);
        $this->assertSame('f102.pdf', $service->requirements[0]['template']);
        $this->post($path, $data)->assertSessionHasErrors('version');
        $this->assertSame(2, $service->fresh()->version);
        $this->post($path, ['version' => 2, 'requirements' => [], 'approval_role' => null, 'requires_signature' => 0, 'physical' => 0] + $data)
            ->assertSessionHasNoErrors()->assertRedirect('/kelola/layanan');
        $this->assertSame(3, $service->refresh()->version);
        $this->assertSame([], $service->requirements);
        $this->assertNull($service->approval_role);
        $this->assertTrue($service->active);
        $this->assertSame($snapshot, $application->fresh()->snapshot);
    }

    public function test_malformed_service_configuration_cannot_be_published(): void
    {
        $this->actingAs($this->manager());
        foreach ([
            ['approval_role', 'warga'], ['fields.0.key', 'ada.titik'], ['fields.0.key', str_repeat('a', 41)],
            ['fields.1.key', 'nama'], ['fields.0.type', 'html'], ['fields.1.options', "\r\n"],
            ['requirements.0.key', '../abc'], ['requirements.0.template', 'https://example.test/f102.pdf'],
            ['requirements.0.template', 'lain.pdf'], ['requirements.0.template', '../f103.pdf'],
        ] as [$key, $value]) {
            $data = $this->definition();
            data_set($data, $key, $value);
            $this->postJson('/kelola/layanan', $data)->assertUnprocessable()->assertJsonValidationErrors($key);
        }
        $this->assertDatabaseCount('services', 0);
    }

    public function test_categories_can_be_renamed_disabled_and_reactivated_without_replacement(): void
    {
        $this->actingAs($this->manager())->get('/kelola/kategori')->assertOk()->assertSee('Tambah kategori');
        $data = ['name' => 'Penerangan jalan', 'active' => 1];
        $this->post('/kelola/kategori', $data)->assertSessionHasNoErrors()->assertRedirect('/kelola/kategori');
        $category = ComplaintCategory::sole();
        $path = "/kelola/kategori/$category->id";
        $this->get("$path/ubah")->assertOk()->assertSee('Ubah kategori')->assertSee($category->name);
        $this->post('/kelola/kategori', $data)->assertSessionHasErrors('name');
        $this->post($path, ['name' => 'Lampu jalan', 'active' => 0])->assertSessionHasNoErrors()->assertRedirect('/kelola/kategori');
        $this->assertSame('Lampu jalan', $category->refresh()->name);
        $this->assertFalse($category->active);
        $this->post($path, ['name' => 'Lampu jalan', 'active' => 1])->assertSessionHasNoErrors()->assertRedirect('/kelola/kategori');
        $this->assertTrue($category->fresh()->active);
        $this->assertDatabaseCount('complaint_categories', 1);
    }

    public function test_staff_whose_role_just_changed_cannot_write_with_a_stale_session(): void
    {
        $this->manager();
        $actor = $this->manager();
        $this->actingAs($actor);
        User::whereKey($actor->id)->update(['role' => 'warga']);
        $this->post('/kelola/layanan', $this->definition())->assertForbidden();
        $this->post('/kelola/kategori', ['name' => 'Jalan', 'active' => 1])->assertForbidden();
        $this->post("/kelola/akun/$actor->id/status", ['is_active' => 0])->assertForbidden();
        $this->assertTrue($actor->fresh()->is_active);
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('complaint_categories', 0);
    }

    public function test_a_second_manager_can_take_over_without_the_first_retaining_access(): void
    {
        $first = $this->manager();
        $second = $this->manager();
        $this->actingAs($first)->post("/kelola/akun/$first->id", [
            'name' => $first->name, 'email' => $first->email, 'role' => 'warga', 'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/profil');
        $this->get('/kelola/akun')->assertForbidden();
        $this->actingAs($second)->get('/kelola/akun')->assertOk();
    }

    public function test_service_code_is_stable_and_optional_json_keys_do_not_create_a_spurious_version(): void
    {
        $this->actingAs($this->manager());
        $data = $this->definition();
        $data['fields'] = [['key' => 'nomor', 'label' => 'Nomor', 'type' => 'tel', 'required' => true]];
        $data['requirements'] = [['key' => 'foto', 'label' => 'Foto', 'required' => false]];
        $service = Service::create($data + ['version' => 7]);
        $path = "/kelola/layanan/$service->id";
        $data['version'] = 7;
        $this->post($path, ['code' => 'baru'] + $data)->assertSessionHasErrors('code');
        $this->post($path, $data)->assertSessionHasNoErrors()->assertRedirect('/kelola/layanan');
        $this->assertSame(7, $service->refresh()->version);
        $this->assertSame('surat_uji', $service->code);
    }

    public function test_staff_have_equal_access_regardless_of_the_legacy_flag(): void
    {
        foreach ([false, true] as $legacy) {
            $actor = User::factory()->create(['role' => 'petugas', 'is_active' => true, 'can_manage' => $legacy]);
            $this->actingAs($actor)->get('/profil')->assertOk()->assertSee('Kelola akun')->assertDontSee('· Pengelola');
            $this->get('/kelola/akun')->assertOk()->assertDontSee('>Pengelola<', false);
            $this->get('/kelola/akun/tambah')->assertOk()->assertDontSee('can_manage', false);
            $this->get('/kelola/layanan')->assertOk();
            $this->get('/kelola/kategori')->assertOk();
            $name = 'Kategori '.($legacy ? 'satu' : 'dua');
            $this->post('/kelola/kategori', ['name' => $name, 'active' => 1])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('complaint_categories', ['name' => $name]);
        }
    }

    public function test_management_requires_an_active_petugas(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->get('/kelola/akun')->assertRedirect('/masuk');
        foreach (['warga', 'lurah'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true, 'can_manage' => true]);
            $this->actingAs($user);
            foreach (['akun', 'layanan', 'kategori'] as $section) {
                $this->get("/kelola/$section")->assertForbidden();
                $this->post("/kelola/$section")->assertForbidden();
            }
            $this->post("/kelola/akun/$user->id", ['can_manage' => 1])->assertForbidden();
        }
        $this->actingAs($this->manager(false))->get('/kelola/akun')->assertRedirect('/masuk');
        $this->assertGuest();
    }

    public function test_last_active_staff_cannot_be_disabled_or_demoted(): void
    {
        $actor = $this->manager();
        $this->manager(false);
        $this->actingAs($actor);
        $data = $actor->only('name', 'email', 'role', 'is_active');
        foreach ([['is_active' => false], ['role' => 'lurah']] as $change) {
            $this->post("/kelola/akun/$actor->id", $change + $data)->assertSessionHasErrors('role');
        }
        $this->post("/kelola/akun/$actor->id/status", ['is_active' => 0])->assertSessionHasErrors('role');
        $this->assertSame($data, $actor->fresh()->only(array_keys($data)));
    }

    public function test_manager_creates_finds_and_edits_accounts_without_deleting_history(): void
    {
        $actor = $this->manager();
        $this->actingAs($actor)->get('/kelola/akun/tambah')->assertOk()->assertSee('Konfirmasi kata sandi');
        $data = [
            'name' => 'Petugas Uji', 'email' => 'petugas@example.test', 'role' => 'petugas',
            'is_active' => 1, 'password' => 'Contoh-Uji-3434', 'password_confirmation' => 'Contoh-Uji-3434',
        ];
        $this->post('/kelola/akun', ['role' => 'admin'] + $data)->assertSessionHasErrors('role');
        $this->post('/kelola/akun', ['password_confirmation' => 'beda'] + $data)->assertSessionHasErrors('password');
        $this->post('/kelola/akun', $data)->assertSessionHasNoErrors()->assertRedirect('/kelola/akun');
        $account = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $account->password));
        $this->actingAs($account)->get('/kelola/akun')->assertOk();
        $this->actingAs($actor);
        $this->get('/kelola/akun?q=petugas%40example.test')->assertOk()->assertSee($account->email)
            ->assertDontSee("/kelola/akun/$actor->id/ubah", false);
        $this->get("/kelola/akun/$account->id/ubah")->assertOk()->assertSee($account->name)->assertDontSee($account->password);
        $this->post("/kelola/akun/$account->id", [
            'name' => 'Nama Baru', 'email' => $account->email, 'role' => 'lurah', 'is_active' => 1, 'password' => '',
        ])->assertSessionHasNoErrors()->assertRedirect('/kelola/akun');
        $this->assertSame($account->password, $account->fresh()->password);
        $this->actingAs($account->fresh())->get('/kelola/akun')->assertForbidden();
        $this->actingAs($actor);
        foreach ([0, 1] as $active) {
            $this->post("/kelola/akun/$account->id/status", ['is_active' => $active])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['id' => $account->id, 'name' => 'Nama Baru', 'role' => 'lurah', 'is_active' => $active]);
        }
    }
}
