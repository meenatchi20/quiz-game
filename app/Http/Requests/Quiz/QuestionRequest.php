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
            
            'quiz_uuid'             => 'uuid',
            'questions'             => 'array',     
            'questions.*.question_uuid'  => 'string',
            'questions.*.question'  => 'string',
            'questions.*.type'      => 'sometimes|required|in:single_choice,true_false,match,fill_in_the_blank,single_line,multi_line,multiple_choice',

            'questions.*.difficulty'  => 'string|in:Easy,Medium,Hard',
            'questions.*.points'       => 'sometimes|required',
            'questions.*.explanation' => 'string',

            // Answer for fill in the blank
            'questions.*.answer'       => 'sometimes|nullable|string',

            // MCQ / True/False / Fill in the blank
            'questions.*.options'         => 'array',
            'options.*.value'             => 'sometimes|nullable',
            'options.*.is_correct'        => 'sometimes|nullable',  
            'options.*.option_uuid'       => 'sometimes|exists:options,uuid',
            'options.*.delete_status'     => 'sometimes|boolean'    
        ];
    }
}
