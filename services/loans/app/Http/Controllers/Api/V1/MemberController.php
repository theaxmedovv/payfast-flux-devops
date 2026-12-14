<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Models\Member;
use App\Services\MemberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class MemberController extends Controller
{
    public function __construct(private readonly MemberService $members) {}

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
     * A'zo va aktiv berilmalar soni (active_loans_count).
     */
    public function show(Member $member): MemberResource
    {
        $member->loadCount(['loans' => fn ($query) => $query->whereNull('returned_at')]);

        return new MemberResource($member);
    }

    public function update(UpdateMemberRequest $request, Member $member): MemberResource
    {
        $member->update($request->validated());

        return new MemberResource($member);
    }

    public function destroy(Member $member): Response
    {
        $this->members->delete($member);

        return response()->noContent();
    }
}
