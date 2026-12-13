<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;

/**
 * Faqat loans servisi uchun ichki endpoint (D-44): a'zo mavjudmi va holati qanday (active, blocked, deleting).
 */
class InternalMemberController extends Controller
{
    public function show(Member $member): JsonResponse
    {
        return response()->json(['data' => ['id' => $member->id, 'status' => $member->status]]);
    }
}
