<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookRequest;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('books/Index', [
            'books' => Book::query()
                ->orderBy('title')
                ->orderBy('id')
                ->paginate(15, ['id', 'title', 'author', 'genre', 'publication_year', 'total_copies']),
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
