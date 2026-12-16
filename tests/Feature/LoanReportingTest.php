<?php

use App\Models\Book;
use App\Models\Loan;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function reportingBook(string $title, string $genre = 'Fantasy'): Book
{
    return Book::query()->create([
        'title' => $title,
        'author' => 'Autore di prova',
        'genre' => $genre,
        'publication_year' => 2020,
        'total_copies' => 20,
    ]);
}

function reportingStudent(): Student
{
    return Student::query()->create([
        'first_name' => 'Niccolò',
        'last_name' => 'Verdi',
        'school_class' => '2B',
    ]);
}

it('requires authentication for loan reports', function () {
    $this->get(route('loans.exportCsv'))->assertRedirect(route('login'));
    $this->get(route('statistics'))->assertRedirect(route('login'));
});

it('exports every matching loan across pages and preserves a selected loan', function () {
    $this->actingAs(User::factory()->create());
    $book = reportingBook('=Titolo; "speciale"');
    $student = reportingStudent();
    $data = ['student_id' => $student->getKey(), 'borrowed_on' => today()->toDateString()];

    $firstLoan = $book->loans()->create($data);
    for ($i = 0; $i < 15; $i++) {
        $book->loans()->create([...$data, 'returned_on' => today()->toDateString()]);
    }
    reportingBook('Altro titolo')->loans()->create($data);

    $response = $this->get(route('loans.exportCsv', ['q' => 'speciale', 'page' => 2]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
        ->assertDownload('prestiti-'.today()->toDateString().'.csv');

    $csv = $response->streamedContent();

    expect($csv)->toStartWith("\xEF\xBB\xBF")
        ->toContain('Niccolò Verdi', 'Restituito', 'In prestito')
        ->not->toContain('Altro titolo');
    expect(substr_count($csv, "\n"))->toBe(17);

    $selected = $this->get(route('loans.exportCsv', ['prestito' => $firstLoan->getKey()]))
        ->assertOk()->streamedContent();
    $lines = explode("\n", trim($selected));

    expect($lines)->toHaveCount(2);
    expect(str_getcsv($lines[1], ';', '"', ''))->toBe([
        (string) $firstLoan->getKey(),
        "'=Titolo; \"speciale\"",
        'Niccolò Verdi',
        '2B',
        today()->toDateString(),
        '',
        'In prestito',
    ]);
});

it('ranks up to ten books and counts current delays separately from all loan movements', function () {
    $this->withoutVite()->actingAs(User::factory()->create());
    $student = reportingStudent();
    $book = reportingBook('Il libro più prestato', 'Romanzo');
    $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(Loan::LOAN_PERIOD_DAYS + 1)->toDateString(),
    ]);
    $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(Loan::LOAN_PERIOD_DAYS)->toDateString(),
    ]);
    $book->loans()->create([
        'student_id' => $student->getKey(),
        'borrowed_on' => today()->subDays(60)->toDateString(),
        'returned_on' => today()->toDateString(),
    ]);
    $book->delete();

    for ($i = 1; $i <= 10; $i++) {
        reportingBook('Fantasy '.sprintf('%02d', $i))->loans()->create([
            'student_id' => $student->getKey(),
            'borrowed_on' => today()->toDateString(),
            'returned_on' => today()->toDateString(),
        ]);
    }

    $this->get(route('statistics'))->assertInertia(fn (Assert $page) => $page
        ->component('Statistics')
        ->where('totalLoans', 13)
        ->where('openCount', 2)
        ->where('overdueCount', 1)
        ->where('overduePercent', 50)
        ->has('topBooks', 10)
        ->where('topBooks.0.id', $book->getKey())
        ->where('topBooks.0.loanCount', 3)
        ->where('topBooks.9.title', 'Fantasy 09')
        ->has('categories', 2)
        ->where('categories.0', ['genre' => 'Fantasy', 'loanCount' => 10, 'percentage' => 76.9])
        ->where('categories.1', ['genre' => 'Romanzo', 'loanCount' => 3, 'percentage' => 23.1]));
});

it('returns zero for an empty loan history', function () {
    $this->withoutVite()->actingAs(User::factory()->create());

    $this->get(route('statistics'))->assertInertia(fn (Assert $page) => $page
        ->where('totalLoans', 0)
        ->where('overduePercent', 0)
        ->has('topBooks', 0)
        ->has('categories', 0));
});
