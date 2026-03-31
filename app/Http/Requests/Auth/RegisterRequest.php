<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //User fields
            'name'            => 'required|string|max:255',
            'email'           => 'required|email',
            'password'        => 'required|string|min:6',
        ];
    }

    public function messages(): array
    {
        return [
            // User messages
            'name.required'     =>  'The name is required.',
            'email.required'    =>  'The email address is required.',
            'email.email'       =>  'Please enter a valid email address.',
            'email.unique'      =>  'This email address is already registered.',
            'password.required' =>  'Password is required.',

        ];
    }
}
