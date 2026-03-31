<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailVerify extends Model
{
    //use CentralConnection; 
    protected $connection = 'mysql';

    protected $table = 'email_templates';

    protected $fillable = ['uuid', 'key', 'subject', 'body'];


    public static function findBy($column, $value)
    {
        return static::where($column, $value)->first();
    }
}
