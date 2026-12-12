<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    // Public notes live on the default (public) connection.
    protected $fillable = ['title', 'body'];
}
