<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserResource($this->whenLoaded('user')),
            'rating' => $this->rating,
            'body' => $this->body,
            'is_approved' => $this->is_approved,
            'sentiment' => $this->sentiment,
            'replies' => ReviewResource::collection($this->whenLoaded('replies')),
            'created_at' => $this->created_at,
        ];
    }
}
