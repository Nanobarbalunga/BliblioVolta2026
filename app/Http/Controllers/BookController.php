<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function index(Request $request): Response
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::substr(trim($query), 0, 100) : '';
        $books = Book::query()->orderBy('title')->orderBy('id');

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

            $books->whereRaw("(title LIKE ? ESCAPE '!' OR author LIKE ? ESCAPE '!')", [$pattern, $pattern]);
        }

        return Inertia::render('books/Index', [
            'books' => $books
                ->paginate(15, ['id', 'title', 'author', 'genre', 'publication_year', 'total_copies'])
                ->appends($search === '' ? [] : ['q' => $search]),
            'filters' => ['q' => $search],
        ]);
    }

    public function store(BookRequest $request): RedirectResponse
    {
        Book::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Libro aggiunto.']);

        return to_route('books.index');
    }

    public function update(BookRequest $request, Book $book): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($book, $data): void {
            $book = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();
            $openLoans = $book->loans()->whereNull('returned_on')->count();

            if ((int) $data['total_copies'] < $openLoans) {
                throw ValidationException::withMessages([
                    'total_copies' => 'Le copie totali non possono essere meno delle copie in prestito.',
                ]);
            }

            $book->update($data);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Libro aggiornato.']);

        return to_route('books.index');
    }

    public function destroy(Book $book): RedirectResponse
    {
        DB::transaction(function () use ($book): void {
            $book = Book::query()->whereKey($book->getKey())->lockForUpdate()->firstOrFail();

            if ($book->loans()->whereNull('returned_on')->exists()) {
                throw ValidationException::withMessages([
                    'book' => 'Registra la restituzione delle copie in prestito prima di eliminare il libro.',
                ]);
            }

            $book->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Libro eliminato dal catalogo.']);

        return to_route('books.index');
    }
}
