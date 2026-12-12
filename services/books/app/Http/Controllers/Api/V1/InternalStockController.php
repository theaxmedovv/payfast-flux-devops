<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\Response;

/**
 * Faqat loans servisi uchun ichki endpointlar. Gateway'ning ommaviy portida yopiq (D-41).
 */
class InternalStockController extends Controller
{
    public function __construct(private readonly BookService $books) {}

    public function show(Book $book): BookResource
    {
        return new BookResource($book);
    }

    public function reserve(int $book): Response
    {
        $this->books->reserve($book);

        return response()->noContent();
    }

    public function release(int $book): Response
    {
        $this->books->release($book);

        return response()->noContent();
    }
}
