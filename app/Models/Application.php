<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{
    public const LABELS = ['draft' => 'Draf', 'submitted' => 'Diajukan', 'under_review' => 'Dalam Verifikasi', 'revision' => 'Perlu Perbaikan', 'rejected' => 'Ditolak', 'verified' => 'Terverifikasi', 'processing' => 'Diproses', 'awaiting_approval' => 'Menunggu Pengesahan', 'returned' => 'Perbaikan Dokumen Pelayanan', 'finalizing' => 'Pemrosesan Akhir', 'completed' => 'Selesai', 'received' => 'Diterima Warga'];

    protected $fillable = ['reference', 'user_id', 'service_id', 'status', 'data', 'snapshot', 'revision', 'sequence', 'appointment', 'visit_note', 'result', 'completed_at', 'received_at'];

    protected $casts = ['snapshot' => 'array', 'data' => 'array', 'appointment' => 'datetime', 'completed_at' => 'datetime', 'received_at' => 'datetime', 'revision' => 'integer', 'sequence' => 'integer'];

    public function applicant()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function files()
    {
        return $this->hasMany(ApplicationFile::class);
    }

    public function decisions()
    {
        return $this->hasMany(Decision::class);
    }

    public function events()
    {
        return $this->hasMany(ApplicationEvent::class);
    }

    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'revision'], true);
    }

    public function label(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }
}
