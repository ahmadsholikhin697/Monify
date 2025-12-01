<?php

namespace App\Models;

use Yajra\Oci8\Eloquent\OracleEloquent as Eloquent;

class MonUser extends Eloquent
{
    protected $table = 'MON_USER';
    protected $primaryKey = 'KODE';
    public $timestamps = false;
}