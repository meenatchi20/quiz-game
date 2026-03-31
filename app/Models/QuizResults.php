<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizResults extends Model
{
    protected $table = 'quiz_results';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'user_id',
           'quiz_session_id',
           'question_id',
           'option_id',
           'answer_text',
           'is_correct',
           'score',
           'status',
           'created_by',
           'updated_by',
           'is_deleted',
    ];

    // public function options(){
    //     return $this->hasMany(Options::class, 'question_id');
    // }

    // public function answer(){
    //     return $this->hasMany(Answers::class, 'question_id');
    // }

    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }
}
