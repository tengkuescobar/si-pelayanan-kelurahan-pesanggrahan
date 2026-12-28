<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LightsailDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class TestableLightsailSeeder extends LightsailDemoSeeder
{
    public function provision(string $path): void
    {
        parent::provision($path);
    }
}

class LightsailDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->path = storage_path('app/private/demo-'.bin2hex(random_bytes(8)).'.txt');
    }

    protected function tearDown(): void
    {
        if (isset($this->path) && is_file($this->path)) {
            unlink($this->path);
        }
        parent::tearDown();
    }

    public function test_demo_requires_explicit_invocation_and_creates_three_working_accounts_once(): void
    {
        $this->assertTrue(class_exists(LightsailDemoSeeder::class));
        $this->seed();
        $this->assertDatabaseCount('users', 0);
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        $seed = new TestableLightsailSeeder;
        $seed->provision($this->path);
        $this->assertDatabaseCount('users', 3);
        $contents = file_get_contents($this->path);
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->assertSame(0600, fileperms($this->path) & 0777);
        }
        $unique = [];
        foreach (['warga', 'petugas', 'lurah'] as $role) {
            $email = $role.'@capstone.test';
            $user = User::where('email', $email)->sole();
            $this->assertSame($role, $user->role);
            $this->assertTrue($user->is_active);
            $this->assertFalse($user->awaitingApproval());
            $this->assertSame(1, preg_match('/'.preg_quote($email, '/').' \| (\S+)/', $contents, $matches));
            $this->assertTrue(Hash::check($matches[1], $user->password));
            $unique[] = $matches[1];
            $this->post('/masuk', ['email' => $email, 'password' => $matches[1]])->assertRedirect();
            $this->assertAuthenticatedAs($user);
            $this->get('/kelola/akun')->assertStatus($role === 'petugas' ? 200 : 403);
            $this->post('/keluar');
        }
        $this->assertCount(3, array_unique($unique));
        $before = DB::table('users')->orderBy('id')->get();
        $seed->provision($this->path);
        $this->assertEquals($before, DB::table('users')->orderBy('id')->get());
        $this->assertTrue($contents === file_get_contents($this->path));
    }

    public function test_existing_accounts_and_previous_credential_file_are_not_overwritten(): void
    {
        $seed = new TestableLightsailSeeder;
        file_put_contents($this->path, 'keep');
        try {
            $seed->provision($this->path);
            $this->fail('Existing file must block creation.');
        } catch (RuntimeException) {
            $this->assertSame('keep', file_get_contents($this->path));
            $this->assertDatabaseCount('users', 0);
        }
        unlink($this->path);
        $old = User::factory()->create(['email' => 'petugas@capstone.test', 'is_active' => false]);
        $seed->provision($this->path);
        $this->assertDatabaseCount('users', 1);
        $this->assertFalse($old->refresh()->is_active);
        $this->assertFileDoesNotExist($this->path);
    }

    public function test_default_command_refuses_a_non_lightsail_target(): void
    {
        $this->expectException(RuntimeException::class);
        (new LightsailDemoSeeder)->run();
    }

    public function test_failed_insert_rolls_back_and_removes_credentials(): void
    {
        DB::statement("CREATE TRIGGER reject_staff BEFORE INSERT ON users WHEN NEW.role='petugas' BEGIN SELECT RAISE(ABORT, 'test'); END");
        try {
            (new TestableLightsailSeeder)->provision($this->path);
            $this->fail('Expected insert failure.');
        } catch (QueryException) {
            $this->assertDatabaseCount('users', 0);
            $this->assertFileDoesNotExist($this->path);
        }
    }
}
