<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationFile extends Model
{
    protected $fillable = ['application_id', 'kind', 'slot', 'name', 'path', 'hash', 'mime', 'version', 'revision', 'current', 'actor_id'];

    protected $casts = ['current' => 'boolean'];

    protected $hidden = ['path', 'hash'];
}
