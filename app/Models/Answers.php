<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Questions;

class Answers extends Model
{

    protected $table = 'answers';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'question_id',
           'correct_option',
           'correct_pairs',
           'status',
           'created_by',
           'updated_by',
           'is_deleted',
    ];

    public function question()
    {
        return $this->hasMany(Questions::class);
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