<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BkmException extends Model
{
    use HasFactory;

    protected $table = 'bkm_exceptions';

    protected $fillable = [
        'estate',
        'periode',
        'remise',
        'tanggal'
    ];
}
