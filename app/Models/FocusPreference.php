<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FocusPreference extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $fillable = ['user_id', 'work_minutes', 'short_minutes', 'long_minutes', 'round', 'next_mode'];
    protected $attributes = ['work_minutes' => 25, 'short_minutes' => 5, 'long_minutes' => 15, 'round' => 0, 'next_mode' => 'work'];
    protected $casts = ['round' => 'integer', 'work_minutes' => 'integer', 'short_minutes' => 'integer', 'long_minutes' => 'integer'];
}
