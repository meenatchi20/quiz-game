<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    protected $table = 'quizzes';
    protected $connection = 'mysql';

    protected $fillable = [
        'uuid',
        'quiz_name',
        'display_name',
        'description',
        'category',
        'status',
        'created_by',
        'updated_by',
        'is_deleted',
    ];

    // public function category(){
    //     return $this->hasMany(Category::class);
    // }

    // public function answer(){
    //     return $this->hasMany(Answers::class, 'question_id');
    // }

    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }
}
