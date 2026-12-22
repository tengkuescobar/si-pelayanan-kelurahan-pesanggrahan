<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PortalFilterRegressionTest extends TestCase
{
    use RefreshDatabase;

    public static function filters(): array
    {
        return [
            'UC07_TC008' => ['warga', '/warga/pengaduan', 'status'],
            'UC08_TC010' => ['petugas', '/petugas/pengaduan', 'status'],
            'UC09_TC012' => ['lurah', '/monitoring', 'complaint_status'],
            'monitoring petugas' => ['petugas', '/monitoring', 'complaint_status'],
            'UC10_TC012' => ['lurah', '/rekap', 'complaint_status'],
            'UC10_TC030' => ['lurah', '/rekap/pdf', 'complaint_status'],
            'UC11_TC024' => ['petugas', '/kelola/akun', 'q'],
        ];
    }

    #[DataProvider('filters')]
    public function test_invalid_filter_returns_to_clean_html_form(string $role, string $path, string $field): void
    {
        $this->actingAs(User::factory()->create(['role' => $role, 'can_manage' => $field === 'q']));
        $form = $path === '/rekap/pdf' ? '/rekap' : $path;
        $good = $field === 'q' ? str_repeat('a', 100) : 'submitted';
        $bad = $path.'?'.$field.'='.($field === 'q' ? $good.'a' : 'tidak-ada');
        $this->get($path.'?'.$field.'='.$good)->assertOk();
        $this->getJson($bad)->assertUnprocessable()->assertJsonValidationErrors($field);
        $html = $this->withSession(['_previous.url' => url($bad)])->get($bad);
        $html->assertRedirect($form)->assertSessionHasErrors($field);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $html->getCookie($cookie)->getValue())
            ->get($form)->assertOk()->assertSee('Periksa kembali isian Anda');
    }

    public function test_report_uses_snapshot_text_and_falls_back_for_empty_names(): void
    {
        $user = User::factory()->create(['role' => 'lurah']);
        $service = DB::table('services')->insertGetId([
            'code' => 'sim', 'name' => 'Nama baru', 'category' => 'Umum', 'description' => 'Simulasi',
            'fields' => '[]', 'requirements' => '[]', 'active' => false,
        ]);
        $label = 'Izin "Usaha" / NIB';
        foreach ([['name' => $label], ['name' => ''], []] as $i => $snapshot) {
            DB::table('applications')->insert([
                'user_id' => $user->id, 'service_id' => $service, 'reference' => 'SIM-'.$i,
                'status' => 'submitted', 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR),
                'data' => '{}', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        foreach (['/monitoring', '/rekap'] as $path) {
            $this->actingAs($user)->get($path)->assertOk()->assertViewHas('services', ['Nama baru' => 2, $label => 1]);
        }
    }
}
