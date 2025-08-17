<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TransactionResource\Pages;
use App\Filament\Resources\TransactionResource\RelationManagers;
use App\Models\Transaction;
use App\Models\Account;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class TransactionResource extends Resource
{
    protected static ?string $model = Transaction::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationGroup = 'Financial';
    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('account_id')
                    ->relationship('account', 'name', function (Builder $query) {
                        return $query->where('user_id', Auth::id());
                    })
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->options([
                                'savings' => 'Savings',
                                'checking' => 'Checking',
                                'cash' => 'Cash',
                                'credit' => 'Credit Card',
                                'investment' => 'Investment',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('balance')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0),
                        Forms\Components\Hidden::make('user_id')
                            ->default(Auth::id()),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        $data['user_id'] = Auth::id();
                        return Account::create($data)->getKey();
                    }),

                Forms\Components\Select::make('category_id')
                    ->relationship('category', 'name', function (Builder $query) {
                        return $query->where('user_id', Auth::id());
                    })
                    ->required()
                    ->reactive()
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->options([
                                'income' => 'Income',
                                'expense' => 'Expense',
                            ])
                            ->required(),
                        Forms\Components\ColorPicker::make('color')
                            ->default('#6366f1'),
                        Forms\Components\Textarea::make('description')
                            ->rows(2),
                        Forms\Components\Hidden::make('user_id')
                            ->default(Auth::id()),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        $data['user_id'] = Auth::id();
                        return Category::create($data)->getKey();
                    }),

                Forms\Components\Select::make('type')
                    ->options([
                        'income' => 'Income',
                        'expense' => 'Expense',
                        'transfer' => 'Transfer',
                    ])
                    ->required()
                    ->reactive()
                    ->default('expense')
                    ->afterStateUpdated(function ($state, Forms\Set $set, Forms\Get $get) {
                        // Auto-set category type based on transaction type
                        if ($state === 'income' || $state === 'expense') {
                            $categoryId = $get('category_id');
                            if ($categoryId) {
                                $category = Category::find($categoryId);
                                if ($category && $category->type !== $state) {
                                    $set('category_id', null);
                                }
                            }
                        }
                    }),

                Forms\Components\TextInput::make('amount')
                    ->numeric()
                    ->prefix('Rp')
                    ->required()
                    ->step(0.01)
                    ->minValue(0.01)
                    ->maxValue(999999999.99),

                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g., Gaji Bulanan, Makan Siang, Belanja Groceries'),

                Forms\Components\DatePicker::make('transaction_date')
                    ->required()
                    ->default(now())
                    ->maxDate(now()),

                Forms\Components\Textarea::make('description')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull()
                    ->placeholder('Optional details about this transaction...'),

                // Hidden field untuk user_id
                Forms\Components\Hidden::make('user_id')
                    ->default(function () {
                        return Auth::id();
                    }),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('transaction_date')
                    ->date('d M Y')
                    ->sortable()
                    ->searchable()
                    ->label('Date'),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(30)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 30 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->colors([
                        'success' => 'income',
                        'danger' => 'expense',
                        'info' => 'transfer',
                    ])
                    ->icons([
                        'heroicon-o-arrow-trending-up' => 'income',
                        'heroicon-o-arrow-trending-down' => 'expense',
                        'heroicon-o-arrow-right-circle' => 'transfer',
                    ]),

                Tables\Columns\TextColumn::make('category.name')
                    ->badge()
                    ->color(fn ($record) => $record->category?->color ?? 'gray')
                    ->default('No Category'),

                Tables\Columns\TextColumn::make('account.name')
                    ->toggleable()
                    ->label('Account'),

                Tables\Columns\TextColumn::make('amount')
                    ->money('IDR', locale: 'id')
                    ->sortable()
                    ->color(fn ($record) => match($record->type) {
                        'income' => 'success',
                        'expense' => 'danger',
                        'transfer' => 'info',
                        default => 'gray'
                    })
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'income' => 'Income',
                        'expense' => 'Expense',
                        'transfer' => 'Transfer',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('account')
                    ->relationship('account', 'name', function (Builder $query) {
                        return $query->where('user_id', Auth::id());
                    })
                    ->multiple()
                    ->searchable(),

                Tables\Filters\SelectFilter::make('category')
                    ->relationship('category', 'name', function (Builder $query) {
                        return $query->where('user_id', Auth::id());
                    })
                    ->multiple()
                    ->searchable(),

                Tables\Filters\Filter::make('transaction_date')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until Date')
                            ->default(now()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('transaction_date', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('transaction_date', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'From ' . \Carbon\Carbon::parse($data['from'])->toFormattedDateString();
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Until ' . \Carbon\Carbon::parse($data['until'])->toFormattedDateString();
                        }
                        return $indicators;
                    }),

                Tables\Filters\Filter::make('amount_range')
                    ->form([
                        Forms\Components\TextInput::make('amount_from')
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Amount From'),
                        Forms\Components\TextInput::make('amount_to')
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Amount To'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['amount_from'],
                                fn (Builder $query, $amount): Builder => $query->where('amount', '>=', $amount),
                            )
                            ->when(
                                $data['amount_to'],
                                fn (Builder $query, $amount): Builder => $query->where('amount', '<=', $amount),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('transaction_date', 'desc')
            ->striped()
            ->paginated([10, 25, 50, 100])
            ->modifyQueryUsing(function (Builder $query) {
                // Filter berdasarkan user yang login
                if (Auth::check()) {
                    return $query->where('user_id', Auth::id());
                }
                return $query;
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransactions::route('/'),
            'create' => Pages\CreateTransaction::route('/create'),
            'edit' => Pages\EditTransaction::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['account', 'category']);

        if (Auth::check()) {
            return $query->where('user_id', Auth::id());
        }

        return $query;
    }
}
