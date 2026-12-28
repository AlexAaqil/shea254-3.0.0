<?php

namespace Modules\User\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->full_name,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone_number,
            'phone_number' => $this->phone_number,
            'role' => $this->user_level?->value,
            'user_level' => $this->user_level?->value,
            'role_label' => $this->role_label,
            'status' => $this->user_status ? 1 : 0,
            'user_status' => (bool) $this->user_status,
            'status_label' => $this->status_label,
            'is_active' => $this->isActive(),
            'email_verified' => $this->email_verified,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
