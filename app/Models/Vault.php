<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vault extends Model
{
    protected $connection = 'private';

    protected $fillable = ['user_id', 'password_hash'];

    protected $hidden = ['password_hash'];
}
