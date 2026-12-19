<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Decision;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    private User $lurah;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->seed();
        $this->owner = User::factory()->create();
        $this->staff = User::factory()->create(['role' => 'petugas']);
        $this->lurah = User::factory()->create(['role' => 'lurah']);
        Storage::set('local', Storage::fake('test-applications-'.getmypid()));
    }

    private function pdf($suffix = 'draf')
    {
        return UploadedFile::fake()->createWithContent('berkas.pdf', "%PDF-1.4\n".$suffix);
    }

    private function values(Service $s): array
    {
        $payload = ['intent' => 'submit', 'version' => $s->version];
        foreach ($s->fields as $f) {
            $payload['data'][$f['key']] = match ($f['type']) {
                'nik' => '1234567890123456','select' => $f['options'][0],'date' => '2019-06-16', default => 'Data privat '.$f['key']
            };
        }
        foreach ($s->requirements as $item) {
            if ($item['required']) {
                $payload['files'][$item['key']] = $this->pdf($item['key']);
            }
        }

        return $payload;
    }

    private function createApp($code): Application
    {
        $s = Service::whereCode($code)->firstOrFail();
        $this->actingAs($this->owner)->post('/layanan/'.$s->id.'/ajukan', $this->values($s))->assertSessionHasNoErrors()->assertRedirect();

        return Application::latest('id')->firstOrFail();
    }

    private function action(Application $a, $action, $data = [])
    {
        return $this->actingAs($this->staff)->post('/petugas/pengajuan/'.$a->id.'/tindakan', ['action' => $action, 'sequence' => $a->fresh()->sequence] + $data);
    }

    public function test_draft_submission_validation_snapshot_and_privacy(): void
    {
        $s = Service::whereCode('waris')->firstOrFail();
        $post = '/layanan/'.$s->id.'/ajukan';
        $this->actingAs($this->owner)->get($post)->assertOk()->assertSee('Nama pewaris');
        $this->post($post, ['intent' => 'submit', 'version' => 1])->assertSessionHasErrors(['data.nama', 'files.pengantar']);
        $this->post($post, ['intent' => 'draft', 'version' => 1, 'data' => ['nama' => 'Nama Warga']])->assertSessionHasNoErrors();
        $a = Application::sole();
        $this->assertSame('draft', $a->status);
        $this->get('/pengajuan/'.$a->id.'/draf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $payload = $this->values($s);
        $payload['sequence'] = $a->sequence;
        $s->update(['name' => 'Versi Baru', 'version' => 2, 'approval_role' => 'petugas']);
        $url = '/warga/pengajuan/'.$a->id.'/ubah';
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('submitted', $a->status);
        $this->assertSame('lurah', $a->snapshot['approval_role']);
        $this->assertSame(1, $a->snapshot['version']);
        $detail = '/pengajuan/'.$a->id;
        $link = $detail.'/berkas/'.$a->files()->firstOrFail()->id;
        $this->get($detail)->assertOk()->assertSee('Diajukan');
        $this->get($link)->assertOk();
        $this->post($url, $payload)->assertSessionHasErrors();
        $this->actingAs(User::factory()->create())->get($detail)->assertForbidden();
        $this->get($link)->assertForbidden();
        $this->get($detail.'/draf')->assertForbidden();
        $this->get('/lacak?nomor='.$a->reference)->assertSee('Diajukan')->assertDontSee('Data privat')->assertDontSee($this->owner->name);
        $this->actingAs($this->lurah)->get($link)->assertForbidden();
        $this->actingAs($this->staff)->get($link)->assertOk();
    }

    private function advance($a): void
    {
        foreach (['review', 'verify', 'process'] as $action) {
            $this->action($a, $action)->assertSessionHasNoErrors();
        }
    }

    public function test_visitor_schedule_revision_and_nonphysical_service(): void
    {
        $a = $this->createApp('nib');
        $this->action($a, 'complete')->assertSessionHasErrors();
        $this->action($a, 'review')->assertSessionHasNoErrors();
        $this->action($a, 'revise', ['note' => ' '])->assertSessionHasErrors('note');
        $this->action($a, 'revise', ['note' => 'Lengkapi alamat'])->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('revision', $a->status);
        $this->actingAs($this->owner)->post('/warga/pengajuan/'.$a->id.'/ubah', $this->values($a->service) + ['sequence' => $a->sequence])->assertSessionHasNoErrors();
        $this->action($a, 'review')->assertSessionHasNoErrors();
        $this->action($a, 'verify')->assertSessionHasNoErrors();
        $this->action($a, 'schedule', ['appointment' => now()->subDay()->format('Y-m-d H:i'), 'note' => 'Bawa berkas'])->assertSessionHasErrors();
        $this->action($a, 'schedule', ['appointment' => now()->addDay()->format('Y-m-d H:i'), 'note' => 'Konsultasi PTSP'])->assertSessionHasNoErrors();
        $this->assertNotNull($a->fresh()->appointment);
        $this->actingAs($this->owner)->get('/pengajuan/'.$a->id)->assertSee('Konsultasi PTSP');
        $this->action($a, 'process')->assertSessionHasNoErrors();
        $this->action($a, 'complete', ['result' => 'Alur OSS dijelaskan', 'ready' => 1, 'processed' => 1])->assertSessionHasNoErrors();
        $this->assertSame('completed', $a->fresh()->status);
        $this->assertDatabaseCount('decisions', 0);
        $this->action($a, 'receive', ['receiver' => 'Uji'])->assertSessionHasErrors();
        $this->assertSame(0, DB::table('notices')->where('message', 'like', '%siap diambil%')->count());
    }

    public function test_rejection_and_external_result(): void
    {
        $a = $this->createApp('pindah');
        $this->action($a, 'review')->assertSessionHasNoErrors();
        $this->action($a, 'reject')->assertSessionHasErrors('note');
        $this->action($a, 'reject', ['note' => 'Lokasi tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $a->fresh()->status);
        $this->action($a, 'verify')->assertSessionHasErrors();
        $a = $this->createApp('kk');
        $this->advance($a);
        $this->action($a, 'complete', ['result' => 'Selesai', 'processed' => 1, 'ready' => 1])->assertSessionHasNoErrors();
        $this->assertSame('completed', $a->fresh()->status);
        $this->assertNull($a->fresh()->received_at);
        $this->action($a, 'receive', ['receiver' => 'Pemohon Uji', 'confirmation' => 1])->assertSessionHasNoErrors();
        $this->assertSame('received', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->received_at);
    }

    private function decide(Decision $d, $result, $note = '', ?User $actor = null)
    {
        return $this->actingAs($actor ?? $this->lurah)->post('/pengesahan/'.$d->id, ['sequence' => $d->application()->first()->sequence, 'decision' => $result, 'note' => $note]);
    }

    public function test_authority_and_version_history_followed_by_separate_completion(): void
    {
        $a = $this->createApp('pm1');
        $this->advance($a);
        $a->service->update(['approval_role' => 'petugas', 'version' => 2]);
        $payload = ['result' => 'Siap di loket', 'processed' => true, 'ready' => true];
        $this->action($a, 'complete', $payload)->assertSessionHasErrors();
        $this->action($a, 'request', ['file' => $this->pdf(), 'role' => 'petugas'])->assertSessionHasNoErrors();
        $d = Decision::sole();
        $this->assertSame('lurah', $d->role);
        $this->get('/petugas/pengesahan')->assertOk()->assertDontSee($a->reference);
        $this->decide($d, 'approved', '', $this->staff)->assertForbidden();
        $this->actingAs($this->lurah)->get('/lurah/pengesahan')->assertOk()->assertSee($a->reference);
        $this->get('/pengesahan/'.$d->id)->assertOk();
        $url = '/pengajuan/'.$a->id.'/berkas/'.$d->application_file_id;
        $this->get($url)->assertOk();
        $this->actingAs($this->owner)->get($url)->assertForbidden();
        $this->decide($d, 'returned', ' ')->assertSessionHasErrors('note');
        $this->decide($d, 'returned', 'Nama pada draf salah')->assertSessionHasNoErrors();
        $this->assertSame('returned', $a->fresh()->status);
        $this->action($a, 'request', ['file' => $this->pdf()])->assertSessionHasErrors('file');
        $this->action($a, 'request', ['file' => $this->pdf('revisi')])->assertSessionHasNoErrors();
        $this->assertFalse($d->document->current);
        $this->decide($d, 'approved')->assertSessionHasErrors();
        $second = Decision::latest('id')->firstOrFail();
        $this->decide($second, 'approved')->assertSessionHasNoErrors();
        $this->assertSame('approved', $second->fresh()->status);
        $this->assertSame($this->lurah->id, $second->fresh()->actor_id);
        $this->assertNotNull($second->fresh()->decided_at);
        $this->decide($second, 'approved')->assertSessionHasErrors();
        $this->assertSame('finalizing', $a->fresh()->status);
        $this->assertNull($a->fresh()->completed_at);
        $this->assertSame(0, DB::table('notices')->where('message', 'like', '%siap diambil%')->count());
        $this->action($a, 'complete', $payload)->assertSessionHasErrors('signed');
        $payload['signed'] = 1;
        $this->action($a, 'complete', array_diff_key($payload, ['ready' => 1]))->assertSessionHasErrors('ready');
        $this->action($a, 'complete', $payload)->assertSessionHasNoErrors();
        $this->action($a, 'complete', $payload)->assertSessionHasErrors();
        $this->assertSame(1, DB::table('notices')->where('message', 'Proses pengajuan Anda telah selesai. Dokumen siap diambil.')->count());
        $this->assertSame('completed', $a->fresh()->status);
        $this->assertNull($a->fresh()->received_at);
        $this->assertSame('Nama pada draf salah', $d->fresh()->note);
    }

    public function test_integrity_and_atomic_approval_notification(): void
    {
        Service::whereCode('waris')->update(['approval_role' => 'petugas']);
        $a = $this->createApp('waris');
        $this->advance($a);
        $this->action($a, 'request', ['file' => $this->pdf()])->assertSessionHasNoErrors();
        $d = Decision::sole();
        $this->actingAs($this->lurah)->get('/pengesahan/'.$d->id)->assertForbidden();
        $before = $a->events()->count();
        DB::statement("CREATE TRIGGER broken BEFORE INSERT ON notices BEGIN SELECT RAISE(ABORT, 'inbox unavailable'); END");
        $this->decide($d, 'returned', 'Draf perlu diperbaiki', $this->staff)->assertServerError();
        DB::statement('DROP TRIGGER broken');
        $this->assertSame('pending', $d->fresh()->status);
        $this->assertSame($before, $a->events()->count());
        $this->assertSame('awaiting_approval', $a->fresh()->status);
        $file = $d->document;
        $bytes = Storage::disk('local')->get($file->path);
        Storage::disk('local')->put($file->path, 'berkas berubah');
        $this->decide($d, 'approved', '', $this->staff)->assertStatus(409);
        Storage::disk('local')->put($file->path, $bytes);
        $this->decide($d, 'approved', '', $this->staff)->assertSessionHasNoErrors();
        $this->assertSame('finalizing', $a->fresh()->status);
    }

    public function test_finished_visit_is_recorded_as_history_not_upcoming(): void
    {
        $a = $this->createApp('nib');
        $this->advance($a);
        $this->action($a, 'schedule', ['appointment' => now()->addDay()->format('Y-m-d H:i'), 'note' => 'Konsultasi di loket'])->assertSessionHasNoErrors();
        $this->action($a, 'complete', ['result' => 'Sudah dijelaskan', 'processed' => 1, 'ready' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->get('/pengajuan/'.$a->id)->assertOk()->assertDontSee('Jadwal kunjungan ·')->assertSee('Konsultasi di loket');
    }

    public function test_stale_ticket_and_oversized_uploads_cannot_change_an_application(): void
    {
        $s = Service::whereCode('pm1')->firstOrFail();
        $v = $this->values($s);
        $v['files']['ktp'] = UploadedFile::fake()->create('large.pdf', 2049, 'application/pdf');
        $this->actingAs($this->owner)->post('/layanan/'.$s->id.'/ajukan', $v)->assertSessionHasErrors('files.ktp');
        $this->assertDatabaseCount('applications', 0);
        $a = $this->createApp('pm1');
        $sequence = $a->sequence;
        $this->action($a, 'review')->assertSessionHasNoErrors();
        $this->post('/petugas/pengajuan/'.$a->id.'/tindakan', ['action' => 'verify', 'sequence' => $sequence])->assertSessionHasErrors('status');
        $this->assertSame('under_review', $a->fresh()->status);
        $this->action($a, 'verify');
        $this->action($a, 'process');
        $this->action($a, 'request', ['file' => UploadedFile::fake()->createWithContent('not-a-pdf.pdf', 'TEXT INSTEAD OF A PDF')])->assertSessionHasErrors('file');
        $this->assertDatabaseCount('decisions', 0);
    }

    public function test_published_results_and_history_are_private_and_not_browser_cached(): void
    {
        $a = $this->createApp('pindah');
        $this->advance($a);
        $this->action($a, 'complete', ['result' => 'Hasil tercatat', 'file' => $this->pdf(), 'processed' => 1, 'ready' => 1])->assertSessionHasNoErrors();
        $f = $a->files()->where('kind', 'result')->firstOrFail();
        $url = '/pengajuan/'.$a->id;
        $this->actingAs($this->owner)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($url.'/berkas/'.$f->id)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs(User::factory()->create())->get($url.'/berkas/'.$f->id)->assertForbidden();
    }
}
