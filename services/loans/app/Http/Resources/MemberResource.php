<?php

namespace App\Http\Resources;

use App\Models\Member;
use App\Support\Timestamps;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Member
 */
class MemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'active_loans_count' => $this->whenCounted('loans'),
            'created_at' => Timestamps::utc($this->created_at),
            'updated_at' => Timestamps::utc($this->updated_at),
        ];
    }
}
