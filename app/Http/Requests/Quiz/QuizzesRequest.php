<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Foundation\Http\FormRequest;

class QuizzesRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'uuid'          => 'sometimes|required|string|exists:quizzes,uuid',
            'display_name'  => 'sometimes|required|string',
            'description'   => 'sometimes|required|string',
            'delete_status' => 'boolean',
            'category'      => 'sometimes|array',
        ];
    }
}
