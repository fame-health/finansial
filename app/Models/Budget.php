<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Budget extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'budgets';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'category_id',
        'amount',
        'month',
        'year'
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'month' => 'integer',
        'year' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Boot method to automatically set user_id
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (!$model->user_id && Auth::check()) {
                $model->user_id = Auth::id();
            }
        });
    }

    /**
     * Relasi ke pengguna (User)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi ke kategori (Category)
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Menghitung persentase penggunaan budget
     *
     * @return float
     */
    public function getUsagePercentage(): float
    {
        $spent = $this->category ? $this->category->getMonthlyExpense($this->month, $this->year) : 0;
        return $this->amount > 0 ? ($spent / $this->amount) * 100 : 0;
    }

    /**
     * Menghitung sisa budget
     *
     * @return float
     */
    public function getRemainingAmount(): float
    {
        $spent = $this->category ? $this->category->getMonthlyExpense($this->month, $this->year) : 0;
        return $this->amount - $spent;
    }

    /**
     * Scope untuk filter berdasarkan user yang sedang login
     */
    public function scopeForCurrentUser($query)
    {
        return $query->where('user_id', Auth::id());
    }

    /**
     * Scope untuk filter berdasarkan periode (bulan dan tahun)
     */
    public function scopeForPeriod($query, $month, $year)
    {
        return $query->where('month', $month)->where('year', $year);
    }

    /**
     * Scope untuk filter berdasarkan kategori
     */
    public function scopeForCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    /**
     * Get formatted period
     */
    public function getFormattedPeriodAttribute()
    {
        return date('F Y', mktime(0, 0, 0, $this->month, 1, $this->year));
    }

    /**
     * Check if budget is exceeded
     */
    public function isExceeded(): bool
    {
        return $this->getRemainingAmount() < 0;
    }

    /**
     * Get status based on usage percentage
     */
    public function getStatusAttribute(): string
    {
        $percentage = $this->getUsagePercentage();

        return match (true) {
            $percentage <= 50 => 'Safe',
            $percentage <= 80 => 'Warning',
            $percentage <= 100 => 'Danger',
            default => 'Exceeded',
        };
    }
}
