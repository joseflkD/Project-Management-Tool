<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Customer
 */
class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_name' => $this->client_name,
            'company_name' => $this->company_name,
            'product' => $this->product,
            'line_of_business' => $this->line_of_business,
            'address' => $this->address,
            'tin' => $this->tin,
            'contact_person' => $this->contact_person,
            'contact_number' => $this->contact_number,
            'contact_email' => $this->contact_email,
            'acquired_on' => $this->acquired_on?->toDateString(),
            'bcs_expires_on' => $this->bcs_expires_on?->toDateString(),
            'files_count' => $this->whenCounted('files'),
            'files' => CustomerFileResource::collection($this->whenLoaded('files')),
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
