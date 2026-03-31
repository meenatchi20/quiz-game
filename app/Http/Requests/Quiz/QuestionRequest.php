<?php

namespace App\Http\Requests\Quiz;


use Illuminate\Foundation\Http\FormRequest;


class QuestionRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            
            'category_uuid'         => 'required|uuid',
            'questions'             => 'required|array',     
            'questions.*.question'  => 'required|string',
            'questions.*.type'      => 'required|in:MCQ,True/False,Match Answer,Fill in the blank, Single Line, Multi Line, Multi Select',

            // MCQ / True/False / Fill in the blank
            'questions.*.options'         => 'array',
            'options.*.value'             => 'sometimes|nullable',

            // Match Answer
            'options.*.left_item'         => 'sometimes|nullable',
            'options.*.right_item'        => 'sometimes|nullable',

            // Answer
            'questions.*.answer'          => 'sometimes',
            'answer.correct_option'       => 'sometimes|nullable',
            'answer.correct_pairs'        => 'sometimes|nullable|array',
        ];
    }
}
