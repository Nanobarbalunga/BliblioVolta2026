<?php

use App\Models\Book;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function catalogBookData(): array
{
    return [
        'title' => 'Il barone rampante',
        'author' => 'Italo Calvino',
        'genre' => 'Romanzo',
        'publication_year' => 1957,
        'total_copies' => 2,
    ];
}

it('requires login for the catalog and its write actions', function () {
    $book = Book::query()->create(catalogBookData());

    $this->get(route('books.index'))->assertRedirect(route('login'));
    $this->post(route('books.store'), catalogBookData())->assertRedirect(route('login'));
    $this->patch(route('books.update', $book), catalogBookData())->assertRedirect(route('login'));
    $this->delete(route('books.destroy', $book))->assertRedirect(route('login'));
});

it('creates, lists, updates and archives a book without losing its loan history', function () {
    $this->withoutVite()->actingAs(User::factory()->create());

    $this->post(route('books.store'), catalogBookData())
        ->assertRedirect(route('books.index'));
    $book = Book::query()->sole();

    $this->get(route('books.index'))->assertInertia(fn (Assert $page) => $page
        ->component('books/Index')
        ->has('books.data', 1)
        ->where('books.data.0.title', 'Il barone rampante'));

    $this->put(route('books.update', $book), [
        ...catalogBookData(),
        'total_copies' => 3,
    ])->assertRedirect(route('books.index'));
    expect($book->refresh()->total_copies)->toBe(3);

    $student = Student::query()->create([
        'first_name' => 'Anna',
        'last_name' => 'Rossi',
        'school_class' => '1A',
    ]);
    $loan = $book->loans()->create([
        'student_id' => $student->id,
        'borrowed_on' => '2026-01-01',
        'returned_on' => '2026-01-02',
    ]);

    $this->delete(route('books.destroy', $book))->assertRedirect(route('books.index'));
    $this->assertSoftDeleted($book);
    expect($loan->fresh()->book->id)->toBe($book->id);

    $this->get(route('books.index'))->assertInertia(fn (Assert $page) => $page
        ->component('books/Index')
        ->has('books.data', 0));
});

it('rejects invalid data and protects copies on open loans', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('books.store'), ['total_copies' => -1])
        ->assertSessionHasErrors(['title', 'author', 'genre', 'publication_year', 'total_copies']);

    $book = Book::query()->create(catalogBookData());
    $student = Student::query()->create([
        'first_name' => 'Anna',
        'last_name' => 'Rossi',
        'school_class' => '1A',
    ]);
    $book->loans()->create([
        'student_id' => $student->id,
        'borrowed_on' => '2026-01-01',
    ]);

    $this->patch(route('books.update', $book), [
        ...catalogBookData(),
        'total_copies' => 0,
    ])->assertSessionHasErrors('total_copies');

    $this->delete(route('books.destroy', $book))->assertSessionHasErrors('book');
    expect($book->refresh()->total_copies)->toBe(2)
        ->and($book->trashed())->toBeFalse();
});
