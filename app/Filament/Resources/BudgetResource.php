<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BudgetResource\Pages;
use App\Filament\Resources\BudgetResource\RelationManagers;
use App\Models\Budget;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class BudgetResource extends Resource
{
    protected static ?string $model = Budget::class;
    protected static ?string $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?string $navigationGroup = 'Financial';
    protected static ?int $navigationSort = 4;
    protected static ?string $modelLabel = 'Budget';
    protected static ?string $pluralModelLabel = 'Budgets';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Budget Information')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('category_id')
                            ->relationship('category', 'name', fn (Builder $query) => $query->where('type', 'expense'))
                            ->required()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Hidden::make('type')
                                    ->default('expense'),
                                Forms\Components\ColorPicker::make('color')
                                    ->default('#3b82f6'),
                            ])
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('amount')
                            ->numeric()
                            ->prefix('Rp')
                            ->required()
                            ->step(0.01)
                            ->minValue(0.01)
                            ->columnSpan(1),

                        // Hidden field untuk user_id (opsional, karena sudah dihandle di model)
                        Forms\Components\Hidden::make('user_id')
                            ->default(Auth::id()),
                    ]),

                Forms\Components\Section::make('Period')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('month')
                            ->options(self::getMonthOptions())
                            ->required()
                            ->default(now()->month)
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('year')
                            ->numeric()
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->required()
                            ->default(now()->year)
                            ->columnSpan(1),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('category.name')
                    ->badge()
                    ->color(fn ($record) => $record->category?->color ?? 'gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('period')
                    ->state(fn ($record) => Carbon::createFromDate($record->year, $record->month, 1)->format('F Y'))
                    ->sortable(['year', 'month'])
                    ->searchable(['year', 'month']),

                Tables\Columns\TextColumn::make('amount')
                    ->money('IDR')
                    ->label('Budget')
                    ->sortable(),

                Tables\Columns\TextColumn::make('spent')
                    ->money('IDR')
                    ->state(function ($record) {
                        return $record->category?->getMonthlyExpense($record->month, $record->year) ?? 0;
                    })
                    ->color('danger'),

                Tables\Columns\TextColumn::make('remaining')
                    ->money('IDR')
                    ->state(function ($record) {
                        return $record->getRemainingAmount();
                    })
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger'),

                Tables\Columns\IconColumn::make('usage')
                    ->label('Usage')
                    ->state(function ($record) {
                        $percentage = min($record->getUsagePercentage(), 100);
                        return match (true) {
                            $percentage <= 50 => 'heroicon-o-check-circle',
                            $percentage <= 80 => 'heroicon-o-exclamation-triangle',
                            default => 'heroicon-o-x-circle',
                        };
                    })
                    ->color(fn ($state) => match ($state) {
                        'heroicon-o-check-circle' => 'success',
                        'heroicon-o-exclamation-triangle' => 'warning',
                        default => 'danger',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->state(function ($record) {
                        $percentage = $record->getUsagePercentage();
                        return match (true) {
                            $percentage <= 50 => 'Safe',
                            $percentage <= 80 => 'Warning',
                            $percentage <= 100 => 'Danger',
                            default => 'Exceeded',
                        };
                    })
                    ->colors([
                        'success' => 'Safe',
                        'warning' => 'Warning',
                        'danger' => 'Danger',
                        'gray' => 'Exceeded',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('month')
                    ->options(self::getMonthOptions())
                    ->default(now()->month),

                Tables\Filters\SelectFilter::make('year')
                    ->options(function () {
                        $years = range(2020, now()->year + 5);
                        return array_combine($years, $years);
                    })
                    ->default(now()->year),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function ($record) {
                        // Add any pre-deletion logic here
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('year', 'desc')
            ->defaultSort('month', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBudgets::route('/'),
            'create' => Pages\CreateBudget::route('/create'),
            'edit' => Pages\EditBudget::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('user_id', Auth::id()) // Filter by current user
            ->with('category');
    }

    protected static function getMonthOptions(): array
    {
        return [
            1 => 'January', 2 => 'February', 3 => 'March',
            4 => 'April', 5 => 'May', 6 => 'June',
            7 => 'July', 8 => 'August', 9 => 'September',
            10 => 'October', 11 => 'November', 12 => 'December',
        ];
    }
}
