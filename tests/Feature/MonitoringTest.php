<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->loadEnvironmentFrom('phpunit-in-memory-only');
        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->make(Kernel::class)->bootstrap();
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        if (config('database.default') !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \LogicException('Pengujian monitoring hanya boleh memakai SQLite :memory:.');
        }

        return $app;
    }

    public function test_hanya_petugas_dan_lurah_dapat_membuka_monitoring(): void
    {
        $this->get('/monitoring')->assertRedirect('/masuk');
        $this->actingAs(User::factory()->create(['role' => 'warga']))->get('/monitoring')->assertForbidden();

        foreach (['petugas', 'lurah'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/monitoring')
                ->assertOk()->assertSeeText('Monitoring pelayanan')
                ->assertSeeText('Belum ada pengajuan')->assertSeeText('Belum ada pengaduan');
        }
        $this->post('/monitoring')->assertStatus(405);
    }

    private function transactions(): void
    {
        $owner = User::factory()->create(['name' => 'Identitas Rahasia']);
        $service = DB::table('services')->insertGetId([
            'code' => 'pm1', 'name' => 'Nama layanan baru', 'category' => 'Umum',
            'description' => 'Alamat kantor', 'fields' => '[]', 'requirements' => '[]', 'active' => false,
        ]);
        foreach ([
            ['completed', '2026-11-10 00:00:00'],
            ['received', '2026-11-10 23:59:59'],
            ['received', '2026-11-11 00:00:00'],
            ['draft', '2026-11-10 08:30:00'],
            ['revision', '2026-11-09 11:00:00'],
        ] as $index => [$status, $at]) {
            $id = DB::table('applications')->insertGetId([
                'user_id' => $owner->id, 'service_id' => $service, 'reference' => 'PRIVAT-PM-'.$index,
                'status' => $status, 'snapshot' => '{"name":"Surat Keterangan Umum"}',
                'data' => '{"nama":"Isian rahasia"}', 'created_at' => $at, 'updated_at' => '2026-11-15 08:00:00',
            ]);
        }
        // Draf dibuat sehari sebelumnya. Kirim ulang tidak menambah hitungan atau menggeser periode.
        foreach (['2026-11-10 09:30:00', '2026-11-12 09:30:00'] as $sent) {
            DB::table('application_events')->insert([
                'application_id' => $id, 'actor_id' => $owner->id, 'actor_name' => $owner->name,
                'action' => 'Pengajuan dikirim', 'status' => 'submitted', 'created_at' => $sent,
            ]);
        }

        $water = DB::table('complaint_categories')->insertGetId(['name' => 'Drainase', 'active' => false]);
        $road = DB::table('complaint_categories')->insertGetId(['name' => 'Jalan rusak']);
        foreach ([
            [$water, '002', '003', 'resolved', '2026-11-10 00:00:00'],
            [$water, '002', '003', 'submitted', '2026-11-10 11:00:00'],
            [$road, '002', '004', 'outside', '2026-11-10 23:59:59'],
            [$road, '003', '003', 'duplicate', '2026-11-09 23:59:59'],
            [$road, '002', '003', 'resolved', '2026-11-11 00:00:00'],
        ] as $index => [$category, $rt, $rw, $status, $at]) {
            DB::table('complaints')->insert([
                'user_id' => $owner->id, 'complaint_category_id' => $category, 'reference' => 'PRIVAT-ADU-'.$index,
                'title' => 'Judul rahasia', 'description' => 'Uraian rahasia', 'location' => 'Alamat rahasia',
                'rt' => $rt, 'rw' => $rw, 'status' => $status, 'created_at' => $at, 'updated_at' => '2026-11-15 08:00:00',
            ]);
        }
    }

    public function test_periode_inklusif_memakai_pengiriman_pertama_dan_status_terkini_tanpa_identitas(): void
    {
        $this->transactions();
        $response = $this->actingAs(User::factory()->create(['role' => 'petugas']))
            ->get('/monitoring?from=2026-11-10&to=2026-11-10')->assertOk()
            ->assertSeeText('Surat Keterangan Umum')->assertDontSeeText('Nama layanan baru')
            ->assertSeeText('Drainase')->assertSeeText('Jalan rusak')->assertSeeText('RT 002 / RW 003')
            ->assertDontSee('PRIVAT-')->assertDontSee('Identitas Rahasia')->assertDontSee('rahasia')
            ->assertDontSee('/rekap/pdf');

        $this->assertEqualsCanonicalizing(['completed', 'received', 'revision'], array_keys($response->viewData('applications')));
        $this->assertSame(['Surat Keterangan Umum' => 3], $response->viewData('services'));
        $this->assertSame(['Drainase' => 2, 'Jalan rusak' => 1], $response->viewData('categories'));
        $this->assertSame(['RT 002 / RW 003' => 2, 'RT 002 / RW 004' => 1], $response->viewData('regions'));
        $this->assertEqualsCanonicalizing(['resolved', 'submitted', 'outside'], array_keys($response->viewData('complaints')));
    }

    public function test_filter_status_dan_wilayah_menghitung_ulang_tiap_kelompok(): void
    {
        $this->transactions();
        $this->actingAs(User::factory()->create(['role' => 'lurah']));
        $url = '/monitoring?application_status=received&complaint_status=resolved&rt=2&rw=03';
        $this->get($url)->assertOk()->assertSeeText('Diterima Warga')
            ->assertViewHas('applications', ['received' => 2])
            ->assertViewHas('complaints', ['resolved' => 2])
            ->assertViewHas('categories', ['Drainase' => 1, 'Jalan rusak' => 1])
            ->assertViewHas('regions', ['RT 002 / RW 003' => 2]);
        $this->get($url.'&from=2026-11-10&to=2026-11-10')
            ->assertViewHas('applications', ['received' => 1])
            ->assertViewHas('regions', ['RT 002 / RW 003' => 1]);
        $this->get('/monitoring?rw=004')->assertViewHas('regions', ['RT 002 / RW 004' => 1]);
        $this->get('/monitoring?rt=003')->assertViewHas('regions', ['RT 003 / RW 003' => 1]);
        $this->get('/monitoring?rw=999')->assertSeeText('Belum ada pengaduan')
            ->assertViewHas('services', ['Surat Keterangan Umum' => 4]);
    }

    public function test_filter_menolak_tanggal_dan_pilihan_tidak_valid(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'lurah']));
        $this->from('/monitoring')->get('/monitoring?from=2026-11-11&to=2026-11-10')
            ->assertRedirect('/monitoring')->assertSessionHasErrors('to');
        $this->getJson('/monitoring?from=2026-02-30&to=2026-03-01')->assertUnprocessable()->assertJsonValidationErrors('from');
        $this->getJson('/monitoring?from=2026-11-11')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/monitoring?rt=000&rw=1000&application_status=draft&complaint_status=invalid')
            ->assertUnprocessable()->assertJsonValidationErrors(['rt', 'rw', 'application_status', 'complaint_status']);
    }

    public function test_hanya_lurah_aktif_dapat_mengakses_rekap_dan_pdf(): void
    {
        foreach (['/rekap', '/rekap/pdf'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
        foreach (['warga', 'petugas'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'can_manage' => true]));
            $this->get('/rekap')->assertForbidden();
            $this->get('/rekap/pdf?role=lurah')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'lurah', 'is_active' => false]));
        $this->get('/rekap/pdf')->assertRedirect('/masuk');
    }

    public function test_lurah_melihat_rekap_dan_mengunduh_pdf_agregat_dengan_filter_yang_sama(): void
    {
        $this->transactions();
        $this->actingAs(User::factory()->create(['role' => 'lurah']));
        $query = '?from=2026-11-10&to=2026-11-10&rt=002&rw=003&application_status=received&complaint_status=resolved';
        $this->get('/rekap'.$query)->assertOk()->assertSeeText('Rekapitulasi')
            ->assertSeeText('Unduh PDF')->assertSee('/rekap/pdf')->assertSeeText('Drainase')
            ->assertDontSee('Jalan rusak')->assertDontSee('PRIVAT-')->assertDontSee('rahasia')
            ->assertViewHas('applications', ['received' => 1])->assertViewHas('complaints', ['resolved' => 1]);

        $pdf = $this->get('/rekap/pdf'.$query)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('rekap-2026-11-10-2026-11-10.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertStringEndsWith('%%EOF', trim($pdf->getContent()));
        $this->post('/rekap/pdf')->assertStatus(405);
        $this->post('/rekap')->assertStatus(405);
        foreach (['/rekap', '/rekap/pdf'] as $url) {
            $this->getJson($url.'?from=2026-12-20&to=2026-12-10')->assertUnprocessable()->assertJsonValidationErrors('to');
        }
    }
}
