<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('portal:akun-demo', function () {
    $db = DB::connection();
    $file = realpath(database_path('database.sqlite'));
    if (! app()->environment('local') || ! $file || $db->getDriverName() !== 'sqlite' || realpath($db->getDatabaseName()) !== $file || ! in_array(parse_url(config('app.url'), PHP_URL_HOST), ['127.0.0.1', 'localhost'], true)) {
        $this->error('Hanya untuk instalasi SQLite lokal capstone_008.');

        return 1;
    }
    $path = storage_path('app/private/akses-lokal.txt');
    if (file_exists($path) || User::count()) {
        $this->error('Akun atau berkas akses sudah ada. Tidak ada yang ditimpa.');

        return 1;
    }
    $lines = ['CAPSTONE 008 | AKSES UJI LOKAL | jangan dibagikan atau disertakan dalam paket', config('app.url'), 'Gunakan data sintetis. Ubah kata sandi di Profil saya. Setelah tersimpan, hapus berkas ini.'];
    $handle = fopen($path, 'x');
    if (! $handle) {
        return 1;
    }
    try {
        DB::transaction(function () use (&$lines, $handle) {
            foreach (['warga', 'petugas', 'lurah'] as $r) {
                $password = bin2hex(random_bytes(12)).'X!';
                $email = $r.'@capstone.test';
                User::create(['name' => ucfirst($r).' Uji', 'email' => $email, 'role' => $r, 'can_manage' => $r === 'petugas', 'is_active' => true, 'password' => $password]);
                $lines[] = $email.' | '.$password;
            }
            $body = implode(PHP_EOL, $lines).PHP_EOL;
            if (fwrite($handle, $body) !== strlen($body)) {
                throw new RuntimeException('Tidak dapat menyimpan akses.');
            }
        });
    } catch (Throwable $e) {
        fclose($handle);
        unlink($path);
        throw $e;
    }
    fclose($handle);
    $this->info('Tiga akun lokal dibuat. Lihat storage/app/private/akses-lokal.txt, bukan di folder public.');

    return 0;
})->purpose('Buat akun lokal satu kali pada basis data kosong');

Artisan::command('portal:petunjuk', function () {
    $this->info('Baca README.md. Hanya jika instalasi baru dan APP_KEY masih kosong: php artisan key:generate.');
    $this->info('Pastikan target SQLite lokal, lalu jalankan php artisan migrate --seed.');
    $this->info('Opsional pada instalasi kosong: php artisan portal:akun-demo.');
});
