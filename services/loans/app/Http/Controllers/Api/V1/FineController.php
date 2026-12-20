<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FineResource;
use App\Models\Fine;
use App\Services\FineService;
use App\Services\MembersClient;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FineController extends Controller
{
    public function __construct(
        private readonly FineService $fines,
        private readonly MembersClient $members,
    ) {}

    /**
     * FR-6: a'zoning jarimalari.
     */
    public function forMember(Request $request, int $member): AnonymousResourceCollection
    {
        // A'zo members servisida: yo'q bo'lsa, avvalgidek 404.
        $this->members->find($member) ?? throw new ModelNotFoundException;

        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return FineResource::collection(
            Fine::query()
                ->whereHas('loan', fn ($query) => $query->where('member_id', $member))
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
