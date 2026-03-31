<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuizSession extends Model
{
    protected $table = 'quiz_session';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'user_id',
           'category_id',
           'total_questions',
           'session_status',
           'started_at',
           'submitted_at',
           'time_taken_seconds',
           'status',
           'updated_by',
           'is_deleted',
    ];

    protected $casts = [
        'started_at'   => 'datetime',
        'submitted_at' => 'datetime',
    ];


    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }
}
