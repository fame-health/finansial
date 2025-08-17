<?php

namespace App\Filament\Widgets;

use App\Models\Transaction;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class RecentTransactions extends BaseWidget
{
    protected static ?string $heading = 'Transaksi Terbaru';

    protected static ?int $sort = 5;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Transaction::forUser(Auth::id())
                    ->with(['category', 'account'])
                    ->latest('transaction_date')
                    ->latest('created_at')
                    ->limit(10)
            )
            ->columns([
                Tables\Columns\TextColumn::make('transaction_date')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->limit(30),

                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (Transaction $record): string =>
                        $record->category ?
                        ($record->category->color ?: 'gray') : 'gray'
                    ),

                Tables\Columns\TextColumn::make('account.name')
                    ->label('Akun')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('type')
                    ->label('Tipe')
                    ->color(fn (string $state): string => match ($state) {
                        'income' => 'success',
                        'expense' => 'danger',
                        'transfer' => 'warning',
                        default => 'gray'
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'income' => 'Pendapatan',
                        'expense' => 'Pengeluaran',
                        'transfer' => 'Transfer',
                        default => $state
                    }),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->color(fn (Transaction $record): string => match ($record->type) {
                        'income' => 'success',
                        'expense' => 'danger',
                        'transfer' => 'warning',
                        default => 'gray'
                    })
                    ->weight('bold'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Lihat')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Transaction $record): string =>
                        // Use the correct route name based on your resource
                        route('filament.admin.resources.transactions.edit', ['record' => $record])
                        // OR if you have a view page:
                        // route('filament.admin.resources.transactions.view', ['record' => $record])
                    ),
            ])
            ->defaultSort('transaction_date', 'desc')
            ->paginated(false);
    }
}
