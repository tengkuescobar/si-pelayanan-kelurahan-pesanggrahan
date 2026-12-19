<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_discovery_includes_all_five_and_hides_inactive(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('services', 5);
        $this->assertDatabaseCount('users', 0);
        $this->get('/')->assertOk()->assertSee('Layanan warga');
        foreach (Service::all() as $s) {
            $this->get('/layanan/'.$s->id)->assertOk()->assertSee($s->name)->assertSee('Ajukan layanan');
        }
        $s = Service::whereCode('waris')->firstOrFail();
        $this->get('/layanan?q=waris')->assertSee('Ahli Waris')->assertDontSee('Pindah Keluar');
        $s->update(['active' => false]);
        $this->get('/layanan/'.$s->id)->assertNotFound();
        $this->get('/panduan')->assertOk()->assertSee('F-1.03');
    }
}
