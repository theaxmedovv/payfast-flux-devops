<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FineResource;
use App\Models\Fine;
use App\Models\Member;
use App\Services\FineService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FineController extends Controller
{
    public function __construct(private readonly FineService $fines) {}

    /**
     * FR-6: a'zoning jarimalari.
     */
    public function forMember(Request $request, Member $member): AnonymousResourceCollection
    {
        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return FineResource::collection(
            Fine::query()
                ->whereHas('loan', fn ($query) => $query->where('member_id', $member->id))
                ->orderBy('id')
                ->paginate((int) ($params['per_page'] ?? 20))
                ->withQueryString(),
        );
    }

    /**
     * FR-6: jarimani to'langan deb belgilash.
     */
    public function pay(int $fine): FineResource
    {
        return new FineResource($this->fines->pay($fine));
    }
}
