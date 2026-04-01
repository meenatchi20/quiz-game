<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class CategoryRequest extends FormRequest
{
    public function authorize()
    {
        return true; 
    }

    public function rules()
    {
        return [
             'category'=>'array',
             'category .*.uuid' => 'sometimes|required|string|exists:category,uuid',
             'category .*.display_name' => 'sometimes|required|string',
             'category .*.delete_status'=> 'boolean'
        ];
    }
}