<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends Model
{
    public const LABELS = [
        'submitted' => 'Menunggu verifikasi',
        'assigned' => 'Ditugaskan',
        'in_progress' => 'Sedang ditangani',
        'resolved' => 'Selesai',
        'duplicate' => 'Duplikat',
        'outside' => 'Di luar kewenangan',
    ];

    public const PRIORITIES = ['low' => 'Rendah', 'normal' => 'Normal', 'high' => 'Tinggi', 'urgent' => 'Mendesak'];

    public const ACTIONS = [
        'valid' => 'Valid, tugaskan petugas',
        'duplicate' => 'Tutup sebagai duplikat',
        'outside' => 'Di luar kewenangan, beri arahan',
        'reassign' => 'Tugaskan ulang',
        'progress' => 'Catat perkembangan',
        'resolve' => 'Selesaikan pengaduan',
    ];

    protected $fillable = [
        'reference', 'user_id', 'complaint_category_id', 'title', 'location', 'rt', 'rw', 'description',
        'status', 'verifier_id', 'assignee_id', 'priority', 'due_at', 'completed_at', 'sequence',
    ];

    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ComplaintCategory::class, 'complaint_category_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ComplaintEvent::class)->orderBy('sequence');
    }

    public function actionsFor(User $user): array
    {
        if (! $user->is_active || $user->role !== 'petugas' || $this->completed_at) {
            return [];
        }
        if ($this->status === 'submitted') {
            return ['valid', 'duplicate', 'outside'];
        }
        if (! in_array($this->status, ['assigned', 'in_progress'], true)) {
            return [];
        }
        if (! $this->assignee?->is_active || $this->assignee->role !== 'petugas') {
            return ['reassign'];
        }
        if ($this->assignee_id !== $user->id) {
            return [];
        }

        return $this->status === 'assigned' ? ['progress'] : ['progress', 'resolve'];
    }

    public static function visibleTo(User $user): Builder
    {
        abort_unless($user->is_active, 403);
        if ($user->role === 'warga') {
            return self::where('user_id', $user->id);
        }

        abort_unless($user->role === 'petugas', 403);

        return self::where(function (Builder $query) use ($user) {
            $query->where('status', 'submitted')
                ->orWhere('verifier_id', $user->id)
                ->orWhere('assignee_id', $user->id)
                ->orWhere(function (Builder $open) {
                    $open->whereIn('status', ['assigned', 'in_progress'])
                        ->whereDoesntHave('assignee', fn ($q) => $q->where('role', 'petugas')->where('is_active', true));
                });
        });
    }
}