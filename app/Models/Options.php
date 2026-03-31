<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Questions;

class Options extends Model
{

    protected $table = 'options';
    protected $connection = 'mysql';

    protected $fillable = [
           'uuid',
           'question_id',
           'option_text',
           'right_item',
           'left_item',
           'status',
           'created_by',
           'updated_by',
           'is_deleted',
    ];

    public function question(){
        return $this->hasMany(Questions::class);
    }


    public static function findBy($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->first();
    }

    public static function getBy($column, $value, $column1, $value1)
    {
        return static::where($column, $value)->where($column1, $value1)->where('status', true)
                       ->where('is_deleted', false)->first();
    }

    public static function exists($column, $value)
    {
        return static::where($column, $value)->where('is_deleted', false)->exists();
    }
}