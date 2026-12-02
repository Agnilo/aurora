<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserMascot extends Model
{
    protected $fillable = ['user_id', 'selection'];

    protected $casts = ['selection' => 'array'];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, $this> */
    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
