<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class Inbox
{
    public static function send(int $userId, string $title, string $message, string $url): void
    {
        if (! preg_match('~^/[a-z0-9][a-z0-9_/?=&.\-]*$~iD', $url)) {
            throw new \InvalidArgumentException('Tautan notifikasi harus lokal.');
        }
        DB::table('notices')->insert(['user_id' => $userId, 'title' => $title, 'message' => $message, 'url' => $url, 'created_at' => now(), 'updated_at' => now()]);
    }
}
