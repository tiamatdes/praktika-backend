<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'category' => $this->category,
            'description' => $this->description,
            'date' => $this->date?->format('Y-m-d'),
            'userId' => (string) $this->user_id,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
