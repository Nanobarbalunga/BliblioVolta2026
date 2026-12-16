<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $borrowed_on
 * @property Carbon|null $returned_on
 */
#[Fillable(['book_id', 'student_id', 'borrowed_on', 'returned_on'])]
class Loan extends Model
{
    public const LOAN_PERIOD_DAYS = 30;

    protected function casts(): array
    {
        return [
            'borrowed_on' => 'date',
            'returned_on' => 'date',
        ];
    }

    /** @return BelongsTo<Book, $this> */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
