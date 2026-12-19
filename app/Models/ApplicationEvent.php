<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApplicationEvent extends Model
{
    protected $fillable = ['application_id', 'actor_id', 'actor_name', 'action', 'status', 'note', 'context'];

    protected $casts = ['context' => 'array'];
}
