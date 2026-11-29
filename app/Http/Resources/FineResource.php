<?php

namespace App\Http\Resources;

use App\Models\Fine;
use App\Support\Timestamps;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Fine
 */
class FineResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'loan_id' => $this->loan_id,
            'days_overdue' => $this->days_overdue,
            'rate_per_day' => $this->rate_per_day,
            'amount' => $this->amount,
            'paid_at' => Timestamps::utc($this->paid_at),
        ];
    }
}
