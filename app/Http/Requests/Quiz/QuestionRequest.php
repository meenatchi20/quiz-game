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
            'questions.*.type'      => 'required|in:single_choice,true_false,match,fill_in_the_blank, single_line,multi_line,multiple_choice',

            'questions.*.difficulty'  => 'required|in:Easy,Medium,Hard',
            'questions.*.point'       => 'required',
            'questions.*.explanation' => 'string',

            // Answer for fill in the blank
            // 'questions.answer'       => 'sometimes|nullable',


            // MCQ / True/False / Fill in the blank
            'questions.*.options'         => 'array',
            'options.*.value'             => 'sometimes|nullable',
            'options.*.is_correct'        => 'sometimes|nullable',         
                    
        ];
    }
}
