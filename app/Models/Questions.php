<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Questions extends Model
{

    protected $table = 'questions';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'category_id',
           'question',
           'type',
           'points',
           'difficulty',
           'explanation',
           'status',
           'created_by',
           'updated_by',
           'is_deleted',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function options(){
        return $this->hasMany(Options::class, 'question_id');
    }

    public function answer(){
        return $this->hasMany(Answers::class, 'question_id');
    }

    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('status', true)->where('is_deleted', false)->first();
    }

   
}