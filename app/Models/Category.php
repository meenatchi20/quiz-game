<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Category extends Model
{

    protected $table = 'category';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'display_name',
           'category_name',
           'quiz_id',
           'status',
           'created_by',
           'updated_by',
           'is_deleted',
    ];

    public function question()
    {
        return $this->hasMany(Questions::class, 'category_id');
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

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