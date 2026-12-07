<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudentRequest;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::substr(trim($query), 0, 100) : '';
        $students = Student::query()->orderBy('last_name')->orderBy('first_name')->orderBy('id');

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $students->whereRaw(
                "(first_name LIKE ? ESCAPE '!' OR last_name LIKE ? ESCAPE '!' OR school_class LIKE ? ESCAPE '!')",
                [$pattern, $pattern, $pattern],
            );
        }

        return Inertia::render('students/Index', [
            'students' => $students->paginate(15, ['id', 'first_name', 'last_name', 'school_class'])
                ->appends($search === '' ? [] : ['q' => $search]),
            'filters' => ['q' => $search],
        ]);
    }

    public function store(StudentRequest $request): RedirectResponse
    {
        Student::query()->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Studente aggiunto.']);

        return to_route('students.index');
    }

    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $student->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Studente aggiornato.']);

        return to_route('students.index');
    }

    public function destroy(Student $student): RedirectResponse
    {
        DB::transaction(function () use ($student): void {
            $student = Student::query()->whereKey($student->getKey())->lockForUpdate()->firstOrFail();

            if ($student->loans()->exists()) {
                throw ValidationException::withMessages([
                    'student' => 'Questo studente è associato a uno o più prestiti e non può essere eliminato.',
                ]);
            }

            $student->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Studente eliminato.']);

        return to_route('students.index');
    }
}
