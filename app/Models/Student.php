<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\PaymentStatus;
use App\Enums\StudentStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property StudentStatus $status
 * @property Carbon|null $date_of_birth
 * @property Carbon|null $left_at
 */
#[Fillable([
    'student_code',
    'name',
    'email',
    'phone',
    'date_of_birth',
    'gender',
    'address',
    'status',
    'left_at',
    'parent_name',
    'parent_phone',
    'parent_email',
    'parent_relationship',
    'notes',
])]
class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => StudentStatus::class,
            'date_of_birth' => 'date',
            'left_at' => 'datetime',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(Attendance::class, Enrollment::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function totalValidCharges(): string
    {
        $total = $this->charges()
            ->where('status', ChargeStatus::Valid->value)
            ->sum('amount');

        return number_format((float) $total, 2, '.', '');
    }

    public function totalValidPayments(): string
    {
        $total = $this->payments()
            ->where('status', PaymentStatus::Valid->value)
            ->sum('amount');

        return number_format((float) $total, 2, '.', '');
    }

    public function outstandingBalance(): string
    {
        $charges = (float) $this->totalValidCharges();
        $payments = (float) $this->totalValidPayments();

        return number_format($charges - $payments, 2, '.', '');
    }

    public function balance(): string
    {
        return $this->outstandingBalance();
    }

    public function financialSummary(): array
    {
        $totalCharges = $this->totalValidCharges();
        $totalPayments = $this->totalValidPayments();

        return [
            'total_charges' => $totalCharges,
            'total_payments' => $totalPayments,
            'outstanding_balance' => $this->outstandingBalance(),
        ];
    }

    public function getTotalChargesAttribute(): string
    {
        return $this->totalValidCharges();
    }

    public function getTotalPaymentsAttribute(): string
    {
        return $this->totalValidPayments();
    }

    public function getOutstandingBalanceAttribute(): string
    {
        return $this->outstandingBalance();
    }
}
