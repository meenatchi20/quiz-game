<?php

namespace App\Http\Resources\Quiz;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Support\Constants;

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
            'quiz'     => [
                    'uuid' => $this->quiz->uuid,
                    'quiz_name' => $this->quiz->quiz_name,
                    'display_name' => $this->quiz->display_name           
               ],
            'Question'       => $this->question,
            'Question_type'  => $this->type,
            'points'         => $this->points,
            'difficulty'     => $this->difficulty,
            'explanation'    => $this->explanation,
            'Status'    => ($this->status === 1) ? 'active' : 'inactive', 

            'options' => $this->when(in_array($this->type, [Constants::SINGLE_CHOICE, Constants::MULTIPLE_CHOICE, Constants::TRUE_FALSE]),
                        fn() => $this->options->map(fn($option) => [
                            'uuid'        => $option->uuid,
                            'option_text' => $option->option_text,
                            'is_correct'  => ($option->is_correct === 1) ? 'true' : 'false', 
                            'Status'      => $option->status === 1 ? 'active' : 'inactive',
                        ])
                    ),

            'Answer' => $this->when(in_array($this->type, [Constants::FILL_IN_THE_BLANK]),
                        fn() => $this->answer->map(fn($answer) => [
                            'uuid'        => $answer->uuid,
                            'correct_answer' => $answer->correct_answer,
                            'Status'      => $answer->status === 1 ? 'active' : 'inactive',
                        ])
                    )
        ];
        
        return $data;
    }
}
