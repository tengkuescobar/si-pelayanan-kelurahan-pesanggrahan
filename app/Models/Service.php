<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['code', 'name', 'description', 'category', 'fields', 'requirements', 'approval_role', 'physical', 'requires_signature', 'active', 'version'];

    protected $casts = ['active' => 'boolean', 'physical' => 'boolean', 'requires_signature' => 'boolean', 'version' => 'integer', 'fields' => 'array', 'requirements' => 'array'];

    protected $attributes = ['active' => true, 'physical' => true, 'requires_signature' => false, 'version' => 1];
}
