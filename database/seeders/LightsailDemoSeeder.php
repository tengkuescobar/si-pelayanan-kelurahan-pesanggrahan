<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class LightsailDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (PHP_SAPI !== 'cli' || PHP_OS_FAMILY !== 'Linux' || getenv('CAPSTONE_DEMO_ONCE') !== '1'
            || ! app()->environment('production', 'staging') || config('app.debug')) {
            throw new RuntimeException('Khusus CLI demo terisolasi. Lihat docs/DEMO-LIGHTSAIL.md.');
        }
        $db = DB::connection();
        if ($db->getDriverName() !== 'mysql' || $db->getConfig('host') !== '127.0.0.1'
            || (int) $db->getConfig('port') !== 3306 || $db->getDatabaseName() !== 'capstone_008_full') {
            throw new RuntimeException('Target MySQL tidak sesuai.');
        }
        $server = $db->selectOne('SELECT DATABASE() AS db, CURRENT_USER() AS actor, @@port AS port');
        $table = $db->selectOne("SELECT ENGINE AS engine FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'");
        if ($server->db !== 'capstone_008_full' || $server->actor !== 'capstone_user@127.0.0.1'
            || (int) $server->port !== 3306 || $table?->engine !== 'InnoDB') {
            throw new RuntimeException('Periksa database, akun MySQL dan migrasi tabel users.');
        }
        $home = realpath((string) getenv('HOME'));
        if ($home !== '/home/ubuntu' || ! is_writable($home)) {
            throw new RuntimeException('Jalankan dari akun SSH ubuntu tanpa sudo.');
        }
        $this->provision($home.'/akses-demo-capstone.txt');
    }

    protected function provision(string $path): void
    {
        if (User::query()->exists()) {
            $this->command?->warn('Tabel users sudah berisi akun. Tidak ada perubahan.');

            return;
        }
        if (file_exists($path) || is_link($path)) {
            throw new RuntimeException('Berkas akses sudah ada. Tidak ditimpa.');
        }
        $old = umask(0077);
        try {
            $file = fopen($path, 'xb');
        } finally {
            umask($old);
        }
        if (! $file) {
            throw new RuntimeException('Tidak dapat membuat berkas akses.');
        }
        try {
            DB::transaction(function () use ($file) {
                if (User::query()->lockForUpdate()->first()) {
                    throw new RuntimeException('Sudah ada pengguna. Batalkan pembuatan akun demo.');
                }
                $lines = ['Demo Capstone | Rahasia | email dan kata sandi'];
                foreach (['warga', 'petugas', 'lurah'] as $role) {
                    $email = $role.'@capstone.test';
                    $password = bin2hex(random_bytes(16)).'Aa1!';
                    User::create([
                        'name' => ucfirst($role).' Demo', 'role' => $role, 'email' => $email,
                        'password' => $password, 'is_active' => true,
                    ]);
                    $lines[] = ucfirst($role).' Demo';
                    $lines[] = $email.' | '.$password;
                }
                $text = implode(PHP_EOL, $lines).PHP_EOL;
                if (fwrite($file, $text) !== strlen($text) || ! fflush($file) || ! fsync($file)) {
                    throw new RuntimeException('Penyimpanan akses gagal.');
                }
            });
        } catch (Throwable $e) {
            fclose($file);
            unlink($path);
            throw $e;
        }
        fclose($file);
        $this->command?->info('Tiga akun dibuat. Simpan akses dari '.$path.' secara privat.');
    }
}
