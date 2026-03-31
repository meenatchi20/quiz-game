<?php

namespace App\Http\Resources\Quiz;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;


class QuizResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $data = [
            'uuid'         => $this->uuid,
            'Category'     => [
                    'uuid' => $this->category->uuid,
                    'category_name' => $this->category->category_name,
                    'display_name' => $this->category->display_name           
               ],
            'Question'     => $this->question,
            'Question_type'  => $this->type,
            'Status'    => ($this->status === 1) ? 'active' : 'inactive', 

            'options' => $this->when(in_array($this->type, ['MCQ', 'True/False']),
                        fn() => $this->options->map(fn($option) => [
                            'uuid'        => $option->uuid,
                            'option_text' => $option->option_text,
                            'Status'      => $option->status === 1 ? 'active' : 'inactive',
                        ])
                    ),

            'Answer' => $this->when(in_array($this->type, ['MCQ', 'True/False', 'Fill in the blank']),
                        fn() => $this->answer->map(fn($answer) => [
                            'uuid'        => $answer->uuid,
                            'correct_option' => $answer->correct_option,
                            'Status'      => $answer->status === 1 ? 'active' : 'inactive',
                        ])
                    )
        ];
        
        return $data;
    }
}
