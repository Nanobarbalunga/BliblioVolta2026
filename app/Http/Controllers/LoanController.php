<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $books = Book::query()
            ->select(['id', 'title', 'author', 'total_copies'])
            ->withCount('openLoans')
            ->where('total_copies', '>', 0)
            ->orderBy('title')
            ->orderBy('id')
            ->get()
            ->map(static fn (Book $book) => [
                'id' => $book->getKey(),
                'title' => $book->title,
                'author' => $book->author,
                'available_copies' => $book->total_copies - (int) $book->getAttribute('open_loans_count'),
            ])
            ->filter(static fn (array $book) => $book['available_copies'] > 0)
            ->values();

        return Inertia::render('loans/Index', [
            ...$this->loanList($request),
            'books' => $books,
            'students' => Student::query()
                ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
                ->get(['id', 'first_name', 'last_name', 'school_class']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'book_id' => ['required', 'integer', 'min:1'],
            'student_id' => ['required', 'integer', 'min:1'],
        ], [
            'book_id.*' => 'Seleziona un libro.',
            'student_id.*' => 'Seleziona uno studente.',
        ]);

        DB::transaction(function () use ($request): void {
            $book = Book::query()->whereKey($request->integer('book_id'))->lockForUpdate()->first();

            if ($book === null || $book->openLoans()->count() >= $book->total_copies) {
                throw ValidationException::withMessages([
                    'book_id' => 'Il libro selezionato non ha copie disponibili.',
                ]);
            }

            $student = Student::query()->whereKey($request->integer('student_id'))->lockForUpdate()->first();

            if ($student === null) {
                throw ValidationException::withMessages([
                    'student_id' => 'Lo studente selezionato non è più disponibile.',
                ]);
            }

            $book->loans()->create([
                'student_id' => $student->getKey(),
                'borrowed_on' => today()->toDateString(),
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Prestito registrato.']);

        return to_route('loans.index');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->loanFilters($request);
        $loans = $this->loanQuery($filters['q'], $filters['prestito']);

        return response()->streamDownload(static function () use ($loans): void {
            $output = fopen('php://output', 'wb');

            if ($output === false) {
                throw new RuntimeException('Impossibile aprire lo stream CSV.');
            }

            try {
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, ['ID prestito', 'Libro', 'Studente', 'Classe', 'Data prestito', 'Data restituzione', 'Stato'], ';', '"', '');

                foreach ($loans->lazy(500) as $loan) {
                    fputcsv($output, [
                        $loan->getKey(),
                        self::csvText($loan->book->title),
                        self::csvText($loan->student->first_name.' '.$loan->student->last_name),
                        self::csvText($loan->student->school_class),
                        $loan->borrowed_on->toDateString(),
                        $loan->returned_on?->toDateString() ?? '',
                        $loan->returned_on === null ? 'In prestito' : 'Restituito',
                    ], ';', '"', '');
                }
            } finally {
                fclose($output);
            }
        }, 'prestiti-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function csvText(string $value): string
    {
        // Keep spreadsheet formula prefixes in text cells literal.
        return preg_match('/^[\x00-\x20]*[=+@-]|^[\t\r\n]/', $value) === 1 ? "'".$value : $value;
    }

    public function returns(Request $request): Response
    {
        return Inertia::render('loans/Returns', [
            ...$this->loanList($request, openOnly: true),
            'today' => today()->toDateString(),
        ]);
    }

    public function overdue(Request $request): Response
    {
        return Inertia::render('loans/Overdue', [
            ...$this->loanList(
                $request,
                openOnly: true,
                overdueBefore: today()->subDays(Loan::LOAN_PERIOD_DAYS),
            ),
            'loanPeriodDays' => Loan::LOAN_PERIOD_DAYS,
        ]);
    }

    public function markReturned(Request $request, Loan $loan): RedirectResponse
    {
        $request->validate([
            'returned_on' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$loan->borrowed_on->toDateString(),
                'before_or_equal:today',
            ],
        ], [
            'returned_on.required' => 'Inserisci la data di restituzione.',
            'returned_on.date_format' => 'Inserisci una data di restituzione valida.',
            'returned_on.after_or_equal' => 'La restituzione non può precedere il prestito.',
            'returned_on.before_or_equal' => 'La restituzione non può avere una data futura.',
        ]);

        DB::transaction(function () use ($loan, $request): void {
            $loan->book()->lockForUpdate()->firstOrFail();

            $updated = Loan::query()
                ->whereKey($loan->getKey())
                ->whereNull('returned_on')
                ->update(['returned_on' => $request->string('returned_on')->toString()]);

            if ($updated === 0) {
                throw ValidationException::withMessages([
                    'returned_on' => 'La restituzione di questo prestito è già stata registrata.',
                ]);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Restituzione registrata.']);

        $selectedLoan = $request->query('prestito') === (string) $loan->getKey();

        return to_route('returns.index', $selectedLoan ? ['prestito' => $loan->getKey()] : []);
    }

    /** @return array<string, mixed> */
    private function loanList(Request $request, bool $openOnly = false, ?CarbonInterface $overdueBefore = null): array
    {
        $filters = $this->loanFilters($request, allowSelection: $overdueBefore === null);

        return [
            'loans' => $this->loanQuery($filters['q'], $filters['prestito'], $openOnly, $overdueBefore)
                ->paginate(15)
                ->appends(['q' => $filters['q'] === '' ? null : $filters['q'], 'prestito' => $filters['prestito']])
                ->through(static fn (Loan $loan) => [
                    'id' => $loan->getKey(),
                    'book' => $loan->book->title,
                    'student' => $loan->student->first_name.' '.$loan->student->last_name,
                    'school_class' => $loan->student->school_class,
                    'borrowed_on' => $loan->borrowed_on->toDateString(),
                    'returned_on' => $loan->returned_on?->toDateString(),
                    'days_overdue' => $overdueBefore !== null
                        ? (int) $loan->borrowed_on->diffInDays($overdueBefore)
                        : null,
                ]),
            'filters' => $filters,
        ];
    }

    /** @return array{q: string, prestito: int|null} */
    private function loanFilters(Request $request, bool $allowSelection = true): array
    {
        $query = $request->query('q');
        $search = is_string($query) ? Str::substr(trim($query), 0, 100) : '';
        $loanId = $allowSelection
            ? filter_var($request->query('prestito'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null
            : null;

        return ['q' => $search, 'prestito' => $loanId];
    }

    /** @return Builder<Loan> */
    private function loanQuery(string $search, ?int $loanId, bool $openOnly = false, ?CarbonInterface $overdueBefore = null): Builder
    {
        $loans = Loan::query()->with(['book:id,title', 'student:id,first_name,last_name,school_class']);

        if ($loanId !== null) {
            $loans->whereKey($loanId);
        } elseif ($openOnly) {
            $loans->whereNull('returned_on')->orderBy('borrowed_on')->orderBy('id');
        } else {
            $loans->latest('borrowed_on')->latest('id');
        }

        if ($overdueBefore !== null) {
            $loans->where('borrowed_on', '<', $overdueBefore->toDateString());
        }

        if ($search !== '') {
            $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $loans->where(function (Builder $query) use ($pattern): void {
                $query->whereHas('book', fn (Builder $book) => $book
                    ->whereRaw("title LIKE ? ESCAPE '!'", [$pattern]))
                    ->orWhereHas('student', fn (Builder $student) => $student
                        ->whereRaw("(first_name LIKE ? ESCAPE '!' OR last_name LIKE ? ESCAPE '!')", [$pattern, $pattern]));
            });
        }

        return $loans;
    }
}
