<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Decision extends Model
{
    public const LABELS = ['pending' => 'Menunggu Pengesahan', 'approved' => 'Disahkan', 'returned' => 'Dikembalikan'];

    protected $fillable = ['application_id', 'application_file_id', 'role', 'status', 'actor_id', 'actor_name', 'note', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    public function document()
    {
        return $this->belongsTo(ApplicationFile::class, 'application_file_id');
    }

    public function application()
    {
        return $this->belongsTo(Application::class);
    }
}
