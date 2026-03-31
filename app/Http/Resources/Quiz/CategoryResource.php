<?php

namespace App\Http\Resources\Quiz;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Arr;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {

        $data = [
            'uuid'           => $this->uuid,
            'category_name'  => $this->category_name,
            'display_name'   => $this->display_name,
            'Status'         => ($this->status === 1) ? 'active' : 'inactive'
        ];
        
        return $data;
    }
}
