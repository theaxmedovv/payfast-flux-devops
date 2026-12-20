<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IssueLoanRequest;
use App\Http\Resources\FineResource;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Services\LoanService;
use App\Services\MembersClient;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class LoanController extends Controller
{
    public function __construct(
        private readonly LoanService $loans,
        private readonly MembersClient $members,
    ) {}

    /**
     * FR-7: ?status=active|returned|overdue (kechikkan = qaytarilmagan va muddati Toshkent sanasidan oldin).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['active', 'returned', 'overdue'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Loan::query()->orderBy('id');

        match ($params['status'] ?? null) {
            'active' => $query->active(),
            'returned' => $query->whereNotNull('returned_at'),
            'overdue' => $query->active()->where('due_date', '<', now(config('library.timezone'))->toDateString()),
            default => null,
        };

        return LoanResource::collection(
            $query->paginate((int) ($params['per_page'] ?? 20))->withQueryString(),
        );
    }

    public function store(IssueLoanRequest $request): JsonResponse
    {
        $loan = $this->loans->issue(
            (int) $request->validated('book_id'),
            (int) $request->validated('member_id'),
        );

        return (new LoanResource($loan))->response()->setStatusCode(201);
    }

    /**
     * Qaytarish: berilma va (kechikkan bo'lsa) jarima.
     */
    public function return(int $loan): JsonResponse
    {
        $result = $this->loans->return($loan);

        return response()->json([
            'data' => [
                'loan' => new LoanResource($result['loan']),
                'fine' => $result['fine'] ? new FineResource($result['fine']) : null,
            ],
        ]);
    }

    /**
     * A'zoning berilmalari.
     */
    public function forMember(Request $request, int $member): AnonymousResourceCollection
    {
        // A'zo members servisida: yo'q bo'lsa, avvalgidek 404.
        $this->members->find($member) ?? throw new ModelNotFoundException;

        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return LoanResource::collection(
            Loan::query()->where('member_id', $member)->orderBy('id')->paginate((int) ($params['per_page'] ?? 20))->withQueryString(),
        );
    }
}
