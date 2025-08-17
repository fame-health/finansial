<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'account_id',
        'category_id',
        'type',
        'amount',
        'title',
        'description',
        'transaction_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transaction_date' => 'date',
        'user_id' => 'integer',
        'account_id' => 'integer',
        'category_id' => 'integer',
    ];

    protected $attributes = [
        'type' => 'expense'
    ];

    /**
     * Relasi ke pengguna (User)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke akun (Account)
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    /**
     * Relasi ke kategori (Category)
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Hook model untuk update saldo akun secara otomatis
     */
    protected static function booted(): void
    {
        // Auto-assign user_id saat creating
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->user_id) && Auth::check()) {
                $transaction->user_id = Auth::id();
            }
        });

        static::created(function (Transaction $transaction) {
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }
        });

        static::updated(function (Transaction $transaction) {
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }

            // Jika account_id berubah, update balance untuk account lama juga
            if ($transaction->isDirty('account_id')) {
                $originalAccountId = $transaction->getOriginal('account_id');
                if ($originalAccountId) {
                    $originalAccount = Account::find($originalAccountId);
                    if ($originalAccount) {
                        $originalAccount->updateBalance();
                    }
                }
            }
        });

        static::deleted(function (Transaction $transaction) {
            if ($transaction->account) {
                $transaction->account->updateBalance();
            }
        });
    }

    // Scope untuk filter berdasarkan user
    public function scopeForUser($query, $userId = null)
    {
        $userId = $userId ?: Auth::id();
        return $query->where('user_id', $userId);
    }

    // Scope berdasarkan type
    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }

    public function scopeTransfer($query)
    {
        return $query->where('type', 'transfer');
    }

    // Scope berdasarkan tanggal
    public function scopeByMonth($query, $month, $year = null)
    {
        $year = $year ?: now()->year;
        return $query->whereMonth('transaction_date', $month)
                    ->whereYear('transaction_date', $year);
    }

    public function scopeByYear($query, $year)
    {
        return $query->whereYear('transaction_date', $year);
    }

    public function scopeByDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    // Helper methods
    public function isIncome(): bool
    {
        return $this->type === 'income';
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }

    public function isTransfer(): bool
    {
        return $this->type === 'transfer';
    }

    // Format amount
    public function getFormattedAmountAttribute(): string
    {
        return 'Rp ' . number_format($this->amount, 2, ',', '.');
    }
}
