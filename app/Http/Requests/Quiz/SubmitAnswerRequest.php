<?php

namespace App\Http\Requests\Quiz;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitAnswerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'quiz_session_uuid'      => 'required|exists:quiz_session,uuid',
            'answer'                 => 'required|array',
            'answer.*.question_uuid' => 'required|exists:questions,uuid',
            'answer.*.option_uuid'   => 'sometimes|required|exists:options,uuid',
            'answer.*.typed_answer'  => 'sometimes|required'
        ];
    }
}
