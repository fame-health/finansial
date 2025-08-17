<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'balance'
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'user_id' => 'integer'
    ];

    protected $attributes = [
        'balance' => 0.00
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Update balance berdasarkan transaksi
    public function updateBalance(): float
    {
        $income = $this->transactions()->where('type', 'income')->sum('amount');
        $expense = $this->transactions()->where('type', 'expense')->sum('amount');

        $newBalance = $income - $expense;
        $this->update(['balance' => $newBalance]);

        return $this->fresh()->balance;
    }

    // Boot method untuk auto-assign user_id
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($account) {
            if (empty($account->user_id) && Auth::check()) {
                $account->user_id = Auth::id();
            }
        });
    }

    // Scope untuk filter berdasarkan user
    public function scopeForUser($query, $userId = null)
    {
        $userId = $userId ?: Auth::id();
        return $query->where('user_id', $userId);
    }
}
