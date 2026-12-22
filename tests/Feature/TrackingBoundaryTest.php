<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrackingBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public static function cases(): array
    {
        return [
            ['guest', '/lacak', 'nomor', 90],
            ['warga', '/warga/pengajuan', 'q', 100],
            ['petugas', '/petugas/pengajuan', 'q', 100],
            ['warga', '/warga/pengajuan', 'status', 40],
        ];
    }

    #[DataProvider('cases')]
    public function test_invalid_url_returns_to_own_form(string $role, string $path, string $key, int $max): void
    {
        if ($role !== 'guest') {
            $this->actingAs(User::factory()->create(['role' => $role]));
        }
        $valid = $path.'?'.$key.'='.str_repeat('a', $max);
        $bad = $valid.'a';
        $this->get($valid)->assertOk();
        $this->getJson($bad)->assertUnprocessable()->assertJsonValidationErrors($key);
        $html = $this->withSession(['_previous.url' => url($bad)])->get($bad);
        $html->assertRedirect($path)->assertSessionHasErrors($key);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $html->getCookie($cookie)->getValue())
            ->get($path)->assertOk()->assertSee('Periksa kembali isian Anda')->assertSee($max.' karakter');
    }
}
