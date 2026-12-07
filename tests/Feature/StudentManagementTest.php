<?php

use App\Models\Book;
use App\Models\Student;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function studentManagementData(): array
{
    return ['first_name' => 'Anna', 'last_name' => 'Rossi', 'school_class' => '1A'];
}

it('requires login to list or manage students', function () {
    $student = Student::query()->create(studentManagementData());

    $this->get(route('students.index'))->assertRedirect(route('login'));
    $this->post(route('students.store'), studentManagementData())->assertRedirect(route('login'));
    $this->patch(route('students.update', $student), studentManagementData())->assertRedirect(route('login'));
    $this->delete(route('students.destroy', $student))->assertRedirect(route('login'));
});

it('validates, creates, lists, edits and deletes a student', function () {
    $this->withoutVite()->actingAs(User::factory()->create());

    $this->post(route('students.store'), [])
        ->assertSessionHasErrors(['first_name', 'last_name', 'school_class']);
    $this->post(route('students.store'), studentManagementData())
        ->assertRedirect(route('students.index'));
    $student = Student::query()->sole();

    $this->get(route('students.index'))->assertInertia(fn (Assert $page) => $page
        ->component('students/Index')
        ->has('students.data', 1)
        ->where('students.data.0.last_name', 'Rossi'));

    $this->patch(route('students.update', $student), [
        ...studentManagementData(),
        'school_class' => '2B',
    ])->assertRedirect(route('students.index'));
    expect($student->refresh()->school_class)->toBe('2B');

    $this->delete(route('students.destroy', $student))->assertRedirect(route('students.index'));
    $this->assertModelMissing($student);
});

it('searches student fields and keeps the filter on the next page', function () {
    $this->withoutVite()->actingAs(User::factory()->create());

    foreach (range(1, 16) as $number) {
        Student::query()->create([
            ...studentManagementData(),
            'last_name' => 'Rossi '.sprintf('%02d', $number),
        ]);
    }

    Student::query()->create(['first_name' => 'Marco', 'last_name' => 'Verdi', 'school_class' => '2B']);

    foreach (['Anna', 'Rossi', '1A'] as $term) {
        $this->get(route('students.index', ['q' => $term]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.q', $term)
                ->where('students.total', 16)
                ->has('students.data', 15)
                ->where('students.next_page_url', route('students.index', ['q' => $term, 'page' => 2])));
    }

    $this->get(route('students.index', ['q' => 'Rossi', 'page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('students.data', 1)
            ->where('students.data.0.last_name', 'Rossi 16'));
});

it('preserves a student linked to a returned loan', function () {
    $this->actingAs(User::factory()->create());
    $student = Student::query()->create(studentManagementData());
    $book = Book::query()->create([
        'title' => 'Il barone rampante',
        'author' => 'Italo Calvino',
        'genre' => 'Romanzo',
        'publication_year' => 1957,
        'total_copies' => 2,
    ]);
    $loan = $student->loans()->create([
        'book_id' => $book->getKey(),
        'borrowed_on' => '2026-01-01',
        'returned_on' => '2026-01-02',
    ]);

    $this->delete(route('students.destroy', $student))->assertSessionHasErrors('student');
    $this->assertModelExists($student);
    $this->assertModelExists($loan);
});
