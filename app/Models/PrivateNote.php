<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivateNote extends Model
{
    protected $connection = 'private';

    protected $fillable = ['user_id', 'title', 'body'];

    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
        ];
    }
}
