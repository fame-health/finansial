<?php

namespace App\Filament\Widgets;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\Budget;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

class FinancialOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $userId = Auth::id();
        $currentMonth = now()->month;
        $currentYear = now()->year;

        // Total Balance dari semua akun
        $totalBalance = Account::forUser($userId)->sum('balance') ?? 0;

        // Breakdown balance berdasarkan tipe akun
        $balanceByType = Account::forUser($userId)
            ->selectRaw('type, SUM(balance) as total_balance')
            ->groupBy('type')
            ->pluck('total_balance', 'type')
            ->toArray();

        // Income bulan ini
        $monthlyIncome = Transaction::forUser($userId)
            ->income()
            ->byMonth($currentMonth, $currentYear)
            ->sum('amount') ?? 0;

        // Expense bulan ini
        $monthlyExpense = Transaction::forUser($userId)
            ->expense()
            ->byMonth($currentMonth, $currentYear)
            ->sum('amount') ?? 0;

        // Budget rata-rata bulan ini
        $avgBudgetUsage = Budget::forCurrentUser()
            ->forPeriod($currentMonth, $currentYear)
            ->avg('amount') ?? 0;

        // Buat description untuk breakdown total saldo
        $totalBalanceDescription = $this->buildBalanceBreakdown($balanceByType, $totalBalance);

        $stats = [
            Stat::make('Total Saldo', $this->formatCompactCurrency($totalBalance))
                ->description($totalBalanceDescription)
                ->descriptionIcon('heroicon-m-wallet')
                ->color($totalBalance >= 0 ? 'success' : 'danger'),

            Stat::make('Pendapatan Bulan Ini', $this->formatCompactCurrency($monthlyIncome))
                ->description('Total pendapatan ' . now()->translatedFormat('M Y'))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),

            Stat::make('Pengeluaran Bulan Ini', $this->formatCompactCurrency($monthlyExpense))
                ->description('Total pengeluaran ' . now()->translatedFormat('M Y'))
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
        ];

        // Tambahkan stat budget hanya jika nilai > 0
        if ($avgBudgetUsage > 0) {
            $stats[] = Stat::make('Rata-rata Budget', $this->formatCompactCurrency($avgBudgetUsage))
                ->description('Alokasi budget bulan ini')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary');
        }

        return $stats;
    }

    protected function buildBalanceBreakdown(array $balanceByType, float $totalBalance): string
    {
        if (empty($balanceByType) || $totalBalance == 0) {
            return 'Belum ada akun terdaftar';
        }

        $breakdown = [];
        $typeIcons = [
            'savings' => '🏦',
            'checking' => '💳',
            'cash' => '💵',
            'investment' => '📈',
        ];

        foreach ($balanceByType as $type => $balance) {
            $icon = $typeIcons[$type] ?? '💰';
            $percentage = round(($balance / $totalBalance) * 100, 1);
            $breakdown[] = "{$icon} {$percentage}%";
        }

        return implode(' • ', $breakdown);
    }

    protected function formatCompactCurrency(?float $amount): string
    {
        $amount = $amount ?? 0;

        if ($amount < 0) {
            $absoluteValue = abs($amount);
            return $this->formatPositiveAmount($absoluteValue, true);
        }

        return $this->formatPositiveAmount($amount);
    }

    protected function formatPositiveAmount(float $amount, bool $isNegative = false): string
    {
        $prefix = $isNegative ? '-IDR ' : 'IDR ';

        if ($amount >= 1000000) {
            $formatted = $amount / 1000000;
            return $prefix . rtrim(rtrim(number_format($formatted, 1), '0'), '.') . 'jt';
        }

        if ($amount >= 1000) {
            $formatted = $amount / 1000;
            return $prefix . rtrim(rtrim(number_format($formatted, 1), '0'), '.') . 'rb';
        }

        return $prefix . number_format($amount, 0, ',', '.');
    }
}
