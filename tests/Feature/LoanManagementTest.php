<?php

use App\Models\Book;
use App\Models\Loan;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function loanManagementBook(int $copies = 1): Book
{
    return Book::query()->create([
        'title' => 'Il sentiero dei nidi di ragno',
        'author' => 'Italo Calvino',
        'genre' => 'Romanzo',
        'publication_year' => 1947,
        'total_copies' => $copies,
    ]);
}

function loanManagementStudent(): Student
{
    return Student::query()->create([
        'first_name' => 'Anna',
        'last_name' => 'Rossi',
        'school_class' => '1A',
    ]);
}

it('requires login for lending and returns', function () {
    $loan = loanManagementBook()->loans()->create([
        'student_id' => loanManagementStudent()->getKey(),
        'borrowed_on' => today()->toDateString(),
    ]);

    $this->get(route('loans.index'))->assertRedirect(route('login'));
    $this->post(route('loans.store'))->assertRedirect(route('login'));
    $this->get(route('returns.index'))->assertRedirect(route('login'));
    $this->patch(route('returns.update', $loan))->assertRedirect(route('login'));
});

it('registers a loan only while a copy is available', function () {
    $this->withoutVite()->actingAs(User::factory()->create());
    $book = loanManagementBook();
    $student = loanManagementStudent();

    $this->get(route('loans.index'))->assertInertia(fn (Assert $page) => $page
        ->component('loans/Index')
        ->where('books.0.available_copies', 1));

    $this->post(route('loans.store'), ['book_id' => $book->getKey(), 'student_id' => 999])
        ->assertSessionHasErrors('student_id');

    $data = ['book_id' => $book->getKey(), 'student_id' => $student->getKey()];
    $this->post(route('loans.store'), $data)->assertRedirect(route('loans.index'));
    $this->assertDatabaseHas('loans', [
        ...$data,
        'returned_on' => null,
    ]);
    expect(Loan::query()->sole()->borrowed_on->toDateString())->toBe(today()->toDateString());

    $this->post(route('loans.store'), $data)->assertSessionHasErrors('book_id');
    $this->assertDatabaseCount('loans', 1);
    expect($book->refresh()->total_copies)->toBe(1);

    $this->get(route('loans.index', ['q' => 'Rossi']))->assertInertia(fn (Assert $page) => $page
        ->has('books', 0)
        ->where('loans.data.0.student', 'Anna Rossi'));
});

it('returns a copy once and puts it back into circulation without removing the loan', function () {
    $this->withoutVite()->actingAs(User::factory()->create());
    $book = loanManagementBook();
    $student = loanManagementStudent();
    $loan = $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(3)->toDateString(),
    ]);

    $this->get(route('returns.index'))->assertInertia(fn (Assert $page) => $page
        ->component('loans/Returns')
        ->has('loans.data', 1)
        ->where('loans.data.0.id', $loan->getKey()));

    foreach ([today()->subDays(4), today()->addDay()] as $invalidDate) {
        $this->patch(route('returns.update', $loan), ['returned_on' => $invalidDate->toDateString()])
            ->assertSessionHasErrors('returned_on');
    }

    $returnedOn = today()->subDay()->toDateString();
    $this->patch(route('returns.update', $loan), ['returned_on' => $returnedOn])
        ->assertRedirect(route('returns.index'));
    $this->patch(route('returns.update', $loan), ['returned_on' => today()->toDateString()])
        ->assertSessionHasErrors('returned_on');
    expect($loan->refresh()->returned_on->toDateString())->toBe($returnedOn);

    $this->get(route('returns.index'))->assertInertia(fn (Assert $page) => $page->has('loans.data', 0));
    $this->get(route('loans.index'))->assertInertia(fn (Assert $page) => $page
        ->where('loans.data.0.returned_on', $returnedOn)
        ->where('books.0.available_copies', 1));

    $this->post(route('loans.store'), ['book_id' => $book->getKey(), 'student_id' => $student->getKey()])
        ->assertRedirect(route('loans.index'));
    $this->assertDatabaseCount('loans', 2);
    expect($book->refresh()->total_copies)->toBe(1);
});

it('allows a legacy loan to be returned after its book was archived', function () {
    $this->withoutVite()->actingAs(User::factory()->create());
    $book = loanManagementBook();
    $loan = $book->loans()->create([
        'student_id' => loanManagementStudent()->getKey(),
        'borrowed_on' => today()->toDateString(),
    ]);
    $book->delete();

    $this->get(route('returns.index', ['q' => 'sentiero']))
        ->assertInertia(fn (Assert $page) => $page->where('loans.data.0.book', $book->title));
    $this->patch(route('returns.update', $loan), ['returned_on' => today()->toDateString()])
        ->assertRedirect(route('returns.index'));
    $this->get(route('loans.index'))->assertInertia(fn (Assert $page) => $page->has('books', 0));
    expect($loan->refresh()->returned_on)->not->toBeNull();
});

it('opens the same movement in either list and preserves the link after the return', function () {
    $this->withoutVite()->actingAs(User::factory()->create());
    $book = loanManagementBook(2);
    $student = loanManagementStudent();
    $data = ['student_id' => $student->getKey(), 'borrowed_on' => today()->toDateString()];
    $loan = $book->loans()->create($data);
    $otherLoan = $book->loans()->create($data);
    $selection = ['prestito' => $loan->getKey()];

    foreach (['loans.index', 'returns.index'] as $name) {
        $this->get(route($name, $selection))->assertInertia(fn (Assert $page) => $page
            ->where('filters.prestito', $loan->getKey())
            ->has('loans.data', 1)
            ->where('loans.data.0.id', $loan->getKey()));
    }

    $date = today()->toDateString();
    $this->patch(route('returns.update', ['loan' => $loan, ...$selection]), ['returned_on' => $date])
        ->assertRedirect(route('returns.index', $selection));

    $this->get(route('returns.index', $selection))->assertInertia(fn (Assert $page) => $page
        ->has('loans.data', 1)
        ->where('loans.data.0.id', $loan->getKey())
        ->where('loans.data.0.returned_on', $date));

    $this->get(route('returns.index'))->assertInertia(fn (Assert $page) => $page
        ->has('loans.data', 1)
        ->where('loans.data.0.id', $otherLoan->getKey()));
});

it('lists only open loans older than 30 days, from the oldest', function () {
    $this->travelTo(today());
    $this->get(route('loans.overdue'))->assertRedirect(route('login'));
    $this->withoutVite()->actingAs(User::factory()->create());

    $book = loanManagementBook(5);
    $student = loanManagementStudent();
    $oldest = $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(40)->toDateString(),
    ]);
    $newlyOverdue = $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(31)->toDateString(),
    ]);
    $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(30)->toDateString(),
    ]);
    $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(45)->toDateString(),
        'returned_on' => today()->toDateString(),
    ]);

    $this->get(route('loans.overdue', ['q' => 'Rossi']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('loans/Overdue')
            ->where('loanPeriodDays', 30)
            ->where('filters.q', 'Rossi')
            ->has('loans.data', 2)
            ->where('loans.data.0.id', $oldest->getKey())
            ->where('loans.data.0.days_overdue', 10)
            ->where('loans.data.1.id', $newlyOverdue->getKey())
            ->where('loans.data.1.days_overdue', 1));

    $this->patch(route('returns.update', ['loan' => $oldest, 'prestito' => $oldest->getKey()]), [
        'returned_on' => today()->toDateString(),
    ])->assertRedirect(route('returns.index', ['prestito' => $oldest->getKey()]));
    $this->get(route('loans.overdue'))->assertInertia(fn (Assert $page) => $page
        ->has('loans.data', 1)
        ->where('loans.data.0.id', $newlyOverdue->getKey()));
});
