<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookController extends Controller
{
    public function __construct(private readonly BookService $books) {}

    /**
     * FR-2: ?q= nom, muallif yoki ISBN bo'yicha qisman va katta-kichik harfga befarq qidiruv.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $params = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Book::query()->orderBy('id');

        if (filled($params['q'] ?? null)) {
            $term = $this->escapeLike(trim($params['q']));
            $isbnTerm = $this->escapeLike(preg_replace('/[\s-]+/', '', $params['q']));

            $query->where(function ($where) use ($term, $isbnTerm) {
                $where->where('title', 'ilike', "%{$term}%")
                    ->orWhere('author', 'ilike', "%{$term}%");

                // Faqat chiziqcha yoki bo'shliq so'ralsa ISBN sharti hamma kitobga mos kelib qolmasin.
                if ($isbnTerm !== '') {
                    $where->orWhere('isbn', 'ilike', "%{$isbnTerm}%");
                }
            });
        }

        return BookResource::collection(
            $query->paginate((int) ($params['per_page'] ?? 20))->withQueryString(),
        );
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $book = $this->books->create($request->validated());

        return (new BookResource($book))->response()->setStatusCode(201);
    }

    public function show(Book $book): BookResource
    {
        return new BookResource($book);
    }

    public function update(UpdateBookRequest $request, Book $book): BookResource
    {
        return new BookResource($this->books->update($book, $request->validated()));
    }

    public function destroy(Book $book): Response
    {
        $this->books->delete($book);

        return response()->noContent();
    }

    /**
     * LIKE maxsus belgilarini (% _ \) oddiy belgi sifatida qidirish uchun.
     */
    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
