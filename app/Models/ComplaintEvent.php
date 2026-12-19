<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintEvent extends Model
{
    protected $fillable = [
        'sequence', 'actor_id', 'actor_name', 'status', 'note', 'internal_note', 'file_path', 'file_hash',
    ];

    protected $hidden = ['internal_note', 'file_path', 'file_hash'];
}