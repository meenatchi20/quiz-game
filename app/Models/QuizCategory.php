<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class QuizCategory extends Model
{

    protected $table = 'quiz_category_mapping';
    protected $connection = 'mysql';

    protected $fillable = [
       
        'quiz_id',
        'category_id',
        'is_deleted'
   
    ];


    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }

    public static function getBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }

    public static function exists($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->exists();
    }
}
