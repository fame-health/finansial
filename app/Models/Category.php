<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'color',
        'description',
    ];

    protected $casts = [
        'user_id' => 'integer',
    ];

    protected $attributes = [
        'color' => '#6366f1',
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
     * Relasi ke transaksi
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Relasi ke budget
     */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    /**
     * Menghitung total pengeluaran kategori per bulan
     *
     * @param int $month
     * @param int $year
     * @return float
     */
    public function getMonthlyExpense(int $month, int $year): float
    {
        return $this->transactions()
            ->where('type', 'expense')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->sum('amount');
    }

    /**
     * Menghitung total pendapatan kategori per bulan
     *
     * @param int $month
     * @param int $year
     * @return float
     */
    public function getMonthlyIncome(int $month, int $year): float
    {
        return $this->transactions()
            ->where('type', 'income')
            ->whereMonth('transaction_date', $month)
            ->whereYear('transaction_date', $year)
            ->sum('amount');
    }

    // Boot method untuk auto-assign user_id
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($category) {
            if (empty($category->user_id) && Auth::check()) {
                $category->user_id = Auth::id();
            }
        });
    }

    // Scope untuk filter berdasarkan user
    public function scopeForUser($query, $userId = null)
    {
        $userId = $userId ?: Auth::id();
        return $query->where('user_id', $userId);
    }

    // Scope untuk filter berdasarkan type
    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    public function scopeExpense($query)
    {
        return $query->where('type', 'expense');
    }
}
