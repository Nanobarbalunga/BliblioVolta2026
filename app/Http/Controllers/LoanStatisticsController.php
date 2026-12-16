<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use stdClass;

class LoanStatisticsController extends Controller
{
    public function __invoke(): Response
    {
        $open = Loan::query()->whereNull('returned_on')
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN borrowed_on < ? THEN 1 END) AS overdue', [
                today()->subDays(Loan::LOAN_PERIOD_DAYS)->toDateString(),
            ])
            ->toBase()->first();

        $openCount = (int) ($open->total ?? 0);
        $overdueCount = (int) ($open->overdue ?? 0);

        $bookLoans = DB::table('loans')->join('books', 'books.id', '=', 'loans.book_id');

        $topBooks = (clone $bookLoans)
            ->select('books.id', 'books.title', 'books.author')
            ->selectRaw('COUNT(*) AS loan_count')
            ->groupBy('books.id', 'books.title', 'books.author')
            ->orderByDesc('loan_count')->orderBy('books.title')->orderBy('books.id')
            ->limit(10)->get()
            ->map(static fn (stdClass $book) => [
                'id' => (int) $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'loanCount' => (int) $book->loan_count,
            ]);

        $categories = $bookLoans->select('books.genre')
            ->selectRaw('COUNT(*) AS loan_count')
            ->groupBy('books.genre')
            ->orderByDesc('loan_count')->orderBy('books.genre')->get();
        $totalLoans = (int) $categories->sum('loan_count');

        return Inertia::render('Statistics', [
            'totalLoans' => $totalLoans,
            'openCount' => $openCount,
            'overdueCount' => $overdueCount,
            'overduePercent' => self::percentage($overdueCount, $openCount),
            'loanPeriodDays' => Loan::LOAN_PERIOD_DAYS,
            'topBooks' => $topBooks,
            'categories' => $categories->map(static fn (stdClass $category) => [
                'genre' => $category->genre,
                'loanCount' => (int) $category->loan_count,
                'percentage' => self::percentage((int) $category->loan_count, $totalLoans),
            ]),
        ]);
    }

    private static function percentage(int $part, int $total): float
    {
        return $total === 0 ? 0.0 : round(100 * $part / $total, 1);
    }
}
