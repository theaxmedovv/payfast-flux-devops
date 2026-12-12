<?php

namespace App\Http\Resources;

use App\Models\Loan;
use App\Support\Timestamps;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Loan
 */
class LoanResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'book_id' => $this->book_id,
            'member_id' => $this->member_id,
            'issued_at' => Timestamps::utc($this->issued_at),
            'due_date' => Timestamps::date($this->due_date),
            'returned_at' => Timestamps::utc($this->returned_at),
        ];
    }
}
