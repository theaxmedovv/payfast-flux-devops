<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Services\LoansClient;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class MemberController extends Controller
{
    public function __construct(
        private readonly MemberService $members,
        private readonly LoansClient $loans,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return MemberResource::collection(
            Member::query()->orderBy('id')->paginate((int) ($params['per_page'] ?? 20))->withQueryString(),
        );
    }

    public function store(StoreMemberRequest $request): JsonResponse
    {
        $member = Member::create($request->validated());

        return (new MemberResource($member->refresh()))->response()->setStatusCode(201);
    }

    /**
     * A'zo va aktiv berilmalar soni (active_loans_count, loans servisidan). loans javob bermasa, a'zo ma'lumoti
     * baribir qaytadi, son esa null (D-44).
     */
    public function show(Member $member): MemberResource
    {
        try {
            $member->setAttribute('active_loans_count', $this->loans->summary($member->id)['active']);
        } catch (BusinessRuleException) {
            Log::warning('loans javob bermadi: active_loans_count null qaytarildi', ['member_id' => $member->id]);
            $member->setAttribute('active_loans_count', null);
        }

        return new MemberResource($member);
    }

    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        if ($member->status === Member::STATUS_DELETING) {
            throw new BusinessRuleException('DELETE_IN_PROGRESS', "A'zo hozir o'chirilmoqda", ['member_id' => $member->id]);
        }

        $member->update($request->validated());

        return new MemberResource($member);
    }

    public function destroy(Member $member): Response
    {
        $this->members->delete($member);

        return response()->noContent();
    }
}
