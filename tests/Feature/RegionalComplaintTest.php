<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegionalComplaintTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $staff;
    private ComplaintCategory $category;

    public function createApplication()
    {
        // Jangan muat konfigurasi lokal atau menyentuh basis data di luar memori.
        $app = require dirname(__DIR__, 2).'/bootstrap/app.php';
        $app->loadEnvironmentFrom('phpunit-in-memory-only');
        $this->traitsUsedByTest = class_uses_recursive(static::class);
        $app->make(Kernel::class)->bootstrap();
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        if (config('database.default') !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \LogicException('Pengujian hanya boleh memakai SQLite :memory:.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::set('local', Storage::fake('pengaduan-'.getmypid()));
        $this->owner = User::factory()->create(['role' => 'warga', 'is_active' => true]);
        $this->staff = User::factory()->create(['role' => 'petugas', 'is_active' => true]);
        $this->category = ComplaintCategory::create(['name' => 'Drainase', 'active' => true]);
    }

    private function photo(): UploadedFile
    {
        // PNG 1 x 1 yang sah tanpa ekstensi GD.
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGPg6ZgJAAHRAS4tnB87AAAAAElFTkSuQmCC'
        ));
    }

    private function report(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Saluran air tersumbat', 'location' => 'Depan taman uji',
            'complaint_category_id' => $this->category->id, 'rt' => '02', 'rw' => '3',
            'description' => 'Air meluap setiap hujan dan menggenangi jalan.',
        ];
    }

    private function submit(array $overrides = []): Complaint
    {
        $response = $this->actingAs($this->owner)->post('/warga/pengaduan', $this->report($overrides));
        $response->assertSessionHasNoErrors()->assertRedirect();
        $ticket = Complaint::latest('id')->firstOrFail();
        $response->assertRedirect('/warga/pengaduan/'.$ticket->id);

        return $ticket;
    }

    public function test_hanya_warga_bisa_mengirim_laporan_dan_mendapat_tiket_tanpa_foto(): void
    {
        $this->get('/pengaduan')->assertOk()->assertSee('/masuk?lanjut=')->assertSee('pungli')->assertDontSee('name="description"', false);
        $this->post('/warga/pengaduan', $this->report())->assertRedirect('/masuk');
        $this->actingAs($this->staff)->get('/pengaduan')->assertOk()->assertDontSee('name="description"', false);
        $this->post('/warga/pengaduan', $this->report())->assertForbidden();
        $this->actingAs($this->owner)->get('/pengaduan')->assertOk()->assertSee('Drainase')->assertSee('name="rt"', false);
        $ticket = $this->submit(['user_id' => $this->staff->id, 'status' => 'resolved', 'reference' => 'PALSU']);
        $this->assertSame($this->owner->id, $ticket->user_id);
        $this->assertSame(['002', '003', 'submitted'], [$ticket->rt, $ticket->rw, $ticket->status]);
        $this->assertMatchesRegularExpression('/^ADU-[A-F0-9]{20}$/', $ticket->reference);
        $this->assertDatabaseHas('complaint_events', ['complaint_id' => $ticket->id, 'actor_id' => $this->owner->id, 'file_path' => null]);
        $this->assertDatabaseHas('notices', ['user_id' => $this->owner->id, 'url' => '/warga/pengaduan/'.$ticket->id]);
        $this->get('/warga/pengaduan')->assertOk()->assertSee($ticket->reference);
        $this->get('/warga/pengaduan/'.$ticket->id)->assertOk()->assertSee($ticket->description)->assertSee('RT 002')->assertSee('Riwayat tindak lanjut');
    }

    public function test_kategori_nonaktif_rt_rw_dan_lampiran_tidak_sah_ditolak(): void
    {
        $this->actingAs($this->owner);
        $this->category->update(['active' => false]);
        $this->get('/pengaduan')->assertOk()->assertDontSee('Drainase');
        $this->post('/warga/pengaduan', $this->report())->assertSessionHasErrors('complaint_category_id');
        $this->category->update(['active' => true]);
        foreach ([['000', '1000'], ['1a', '-2'], ['', '0']] as [$rt, $rw]) {
            $this->post('/warga/pengaduan', $this->report(compact('rt', 'rw')))->assertSessionHasErrors(['rt', 'rw']);
        }
        Storage::disk('local')->put('palsu.jpg', 'Bukan gambar.');
        $fake = new UploadedFile(Storage::disk('local')->path('palsu.jpg'), 'palsu.jpg', 'image/jpeg', null, true);
        foreach ([$fake, $this->photo()->size(2049), 'bukan unggahan'] as $evidence) {
            $this->post('/warga/pengaduan', $this->report(['evidence' => $evidence]))->assertSessionHasErrors('evidence');
        }
        $this->assertDatabaseCount('complaints', 0);
        $this->assertDatabaseCount('notices', 0);
    }

    public function test_bukti_privat_terikat_ke_tiket_pemilik_dan_riwayat_yang_benar(): void
    {
        $this->get('/warga/pengaduan/1/bukti/1')->assertRedirect('/masuk');
        $ticket = $this->submit(['evidence' => $this->photo()]);
        $event = $ticket->events()->firstOrFail();
        $this->assertNotEmpty($event->file_path);
        Storage::disk('local')->assertExists($event->file_path);
        $url = '/warga/pengaduan/'.$ticket->id;
        $download = $url.'/bukti/'.$event->id;
        $this->get($url)->assertOk()->assertSee($download)->assertDontSee($event->file_path);
        $this->get($download)->assertOk()->assertDownload()->assertHeader('X-Content-Type-Options', 'nosniff');
        $other = User::factory()->create(['role' => 'warga']);
        $this->actingAs($other)->get('/warga/pengaduan')->assertOk()->assertDontSee($ticket->reference);
        $this->get($url)->assertNotFound();
        $this->get($download)->assertNotFound();
        $this->post('/warga/pengaduan', $this->report())->assertRedirect();
        $this->get('/warga/pengaduan/'.Complaint::max('id').'/bukti/'.$event->id)->assertNotFound();
        $staffDownload = '/petugas/pengaduan/'.$ticket->id.'/bukti/'.$event->id;
        $this->get($staffDownload)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'lurah']))->get($staffDownload)->assertForbidden();
        $this->actingAs($this->staff)->get($staffDownload)->assertDownload();
        Storage::disk('local')->put($event->file_path, 'berubah');
        $this->get($staffDownload)->assertStatus(409);
        Storage::disk('local')->delete($event->file_path);
        $this->get($staffDownload)->assertNotFound();
    }

    private function assignment(User $to): array
    {
        return [
            'sequence' => 1, 'action' => 'valid', 'assignee_id' => $to->id, 'priority' => 'high',
            'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'), 'note' => 'Lokasi sudah dikonfirmasi.',
            'internal_note' => 'Kode tim internal 89.',
        ];
    }

    public function test_penugasan_terbatas_perkembangan_dan_hasil_tidak_menimpa_bukti_awal(): void
    {
        $ticket = $this->submit(['evidence' => $this->photo()]);
        $url = '/petugas/pengaduan/'.$ticket->id;
        $ownerUrl = '/warga/pengaduan/'.$ticket->id;
        $handler = User::factory()->create(['role' => 'petugas']);
        $unrelated = User::factory()->create(['role' => 'petugas']);
        $assign = $this->assignment($handler);
        $this->post($url, $assign)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'lurah']))->post($url, $assign)->assertForbidden();
        $this->actingAs($this->staff)->get('/petugas/pengaduan?status=submitted')->assertOk()->assertSee($ticket->reference);
        $this->get($url)->assertOk()->assertSee('Verifikasi pengaduan')->assertSee($handler->name);
        $this->post($url, $assign)->assertSessionHasNoErrors()->assertRedirect($url);
        $this->assertDatabaseHas('notices', ['user_id' => $handler->id, 'url' => $url]);
        $this->assertSame('assigned', $ticket->refresh()->status);
        $this->assertSame('high', $ticket->priority);
        $this->assertSame($assign['due_at'], $ticket->due_at->format('Y-m-d\TH:i'));
        $this->get($url)->assertOk()->assertSee($assign['internal_note'])->assertDontSee('name="action"', false);
        $progress = ['sequence' => 2, 'action' => 'progress', 'note' => 'Pembersihan saluran dimulai.'];
        $this->post($url, $progress)->assertForbidden();
        $this->actingAs($unrelated)->get('/petugas/pengaduan')->assertOk()->assertDontSee($ticket->reference);
        $this->get($url)->assertNotFound();
        $this->get($url.'/bukti/'.$ticket->events->first()->id)->assertNotFound();
        $this->actingAs($handler)->get($url)->assertOk()->assertSee('Catat perkembangan');
        $this->post($url, $progress)->assertSessionHasNoErrors();
        $this->post($url, $progress)->assertSessionHasErrors('sequence');
        $this->get($url)->assertOk()->assertSee('Selesaikan pengaduan');
        $result = ['sequence' => 3, 'action' => 'resolve', 'note' => 'Saluran sudah bersih dan air mengalir.'];
        $this->post($url, $result)->assertSessionHasErrors('evidence');
        $this->post($url, $result + ['evidence' => $this->photo()])->assertSessionHasNoErrors()->assertRedirect($url);
        $this->post($url, $result + ['evidence' => $this->photo()])->assertSessionHasErrors('sequence');
        $ticket->refresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->completed_at);
        $this->assertSame(['submitted', 'assigned', 'in_progress', 'resolved'], $ticket->events->pluck('status')->all());
        $this->assertNotSame($ticket->events->first()->file_path, $ticket->events->last()->file_path);
        $this->assertCount(2, Storage::disk('local')->allFiles('complaints'));
        $this->assertSame(4, DB::table('notices')->where('user_id', $this->owner->id)->count());
        $this->actingAs($this->owner)->get($ownerUrl)->assertOk()->assertSee($result['note'])
            ->assertDontSee($assign['internal_note'])->assertDontSee('name="action"', false)->assertSee('Unduh bukti penanganan');
        $this->get($ownerUrl.'/bukti/'.$ticket->events->last()->id)->assertDownload();
        $this->get('/warga/pengaduan?status=submitted')->assertOk()->assertDontSee($ticket->reference);
    }

    public function test_penugasan_tidak_sah_dan_lompatan_status_ditolak(): void
    {
        $ticket = $this->submit();
        $url = '/petugas/pengaduan/'.$ticket->id;
        $this->actingAs($this->staff);
        $inactive = User::factory()->create(['role' => 'petugas', 'is_active' => false]);
        $this->post($url, $this->assignment($inactive))->assertSessionHasErrors('assignee_id');
        $this->post($url, ['due_at' => now()->subDay()->format('Y-m-d\TH:i'), 'priority' => 'palsu'] + $this->assignment($this->owner))
            ->assertSessionHasErrors(['assignee_id', 'due_at', 'priority']);
        $this->post($url, $this->assignment($this->staff))->assertSessionHasNoErrors();
        $this->post($url, ['action' => 'resolve', 'sequence' => 2, 'note' => 'Selesai', 'evidence' => $this->photo()])->assertSessionHasErrors('action');
        $this->assertSame('assigned', $ticket->refresh()->status);
        $this->assertDatabaseCount('complaint_events', 2);
        $this->assertEmpty(Storage::disk('local')->allFiles('complaints'));
        $this->staff->update(['is_active' => false]);
        $this->get($url)->assertRedirect('/masuk');
        $replacement = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($replacement)->get($url)->assertOk()->assertSee('Tugaskan ulang');
        $this->post($url, ['action' => 'reassign', 'sequence' => 2] + $this->assignment($replacement))->assertSessionHasNoErrors();
        $this->assertSame($replacement->id, $ticket->refresh()->assignee_id);
    }

    public function test_duplikat_dan_luar_kewenangan_perlu_alasan_dan_arahan_lalu_terkunci(): void
    {
        foreach (['duplicate', 'outside'] as $action) {
            $ticket = $this->submit();
            $url = '/petugas/pengaduan/'.$ticket->id;
            $data = ['action' => $action, 'sequence' => 1];
            $this->actingAs($this->staff)->post($url, $data)->assertSessionHasErrors('note');
            $data['note'] = $action === 'duplicate' ? 'Masalah ini sudah dilaporkan.' : 'Lokasi di luar wilayah.';
            if ($action === 'outside') {
                $this->post($url, $data)->assertSessionHasErrors('guidance');
                $data['guidance'] = 'Silakan hubungi kelurahan setempat.';
            }
            $this->post($url, $data)->assertSessionHasNoErrors()->assertRedirect($url);
            $ticket->refresh();
            $this->assertSame($action, $ticket->status);
            $this->assertNotNull($ticket->completed_at);
            $this->assertNull($ticket->assignee_id);
            $this->post($url, ['sequence' => 2] + $this->assignment($this->staff))->assertSessionHasErrors('action');
            $this->assertCount(2, $ticket->events);
            $this->actingAs($this->owner)->get('/warga/pengaduan/'.$ticket->id)->assertOk()->assertSee($data['guidance'] ?? $data['note']);
        }
    }

    public function test_gagal_menyimpan_notifikasi_membatalkan_tiket_riwayat_dan_unggahan(): void
    {
        DB::statement("CREATE TRIGGER tolak_notifikasi BEFORE INSERT ON notices BEGIN SELECT RAISE(ABORT, 'Uji gagal notifikasi'); END");
        $this->actingAs($this->owner)->post('/warga/pengaduan', $this->report(['evidence' => $this->photo()]))->assertServerError();
        $this->assertDatabaseCount('complaints', 0);
        $this->assertDatabaseCount('complaint_events', 0);
        $this->assertDatabaseCount('notices', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles('complaints'));
    }
}
