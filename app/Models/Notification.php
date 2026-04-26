<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    protected $fillable = ['title', 'body', 'type', 'target_role', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];
}
