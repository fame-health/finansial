<?php

namespace App\Filament\Widgets;

use App\Models\Budget;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;
use Filament\Support\RawJs;

class BudgetProgress extends BaseWidget
{
    protected static ?string $heading = 'Progress Budget Bulan Ini';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Budget::forCurrentUser()
                    ->forPeriod(now()->month, now()->year)
                    ->with(['category'])
            )
            ->columns([
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Budget')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('spent')
                    ->label('Terpakai')
                    ->state(function (Budget $record): float {
                        return $record->amount - $record->getRemainingAmount();
                    })
                    ->money('IDR'),

                Tables\Columns\TextColumn::make('remaining')
                    ->label('Sisa')
                    ->state(function (Budget $record): float {
                        return $record->getRemainingAmount();
                    })
                    ->money('IDR')
                    ->color(function (Budget $record): string {
                        $remaining = $record->getRemainingAmount();
                        return $remaining < 0 ? 'danger' : ($remaining < $record->amount * 0.2 ? 'warning' : 'success');
                    }),

                // Menggunakan TextColumn dengan HTML untuk progress bar
                Tables\Columns\TextColumn::make('progress')
                    ->label('Progress')
                    ->formatStateUsing(function (Budget $record): string {
                        $percentage = min($record->getUsagePercentage(), 100);
                        $color = match ($record->status) {
                            'Safe' => 'bg-green-500',
                            'Warning' => 'bg-yellow-500',
                            'Danger', 'Exceeded' => 'bg-red-500',
                            default => 'bg-blue-500',
                        };

                        return '<div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="' . $color . ' h-2.5 rounded-full" style="width: ' . $percentage . '%"></div>
                                </div>
                                <span class="text-xs text-gray-600">' . number_format($percentage, 1) . '%</span>';
                    })
                    ->html(),

                // Menggunakan TextColumn dengan badge styling untuk status
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Safe' => 'success',
                        'Warning' => 'warning',
                        'Danger', 'Exceeded' => 'danger',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'Safe' => 'Aman',
                        'Warning' => 'Peringatan',
                        'Danger' => 'Bahaya',
                        'Exceeded' => 'Terlampaui',
                        default => $state,
                    }),
            ])
            ->defaultSort('amount', 'desc')
            ->paginated(false);
    }
}
