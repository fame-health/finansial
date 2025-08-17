<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AccountResource\Pages;
use App\Models\Account;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AccountResource extends Resource
{
    protected static ?string $model = Account::class;
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Financial';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('BCA Saving, Mandiri, Cash'),

                Forms\Components\Select::make('type')
                    ->options([
                        'savings' => 'Savings',
                        'checking' => 'Checking',
                        'cash' => 'Cash',
                        'investment' => 'Investment',
                    ])
                    ->required()
                    ->default('savings'),

                Forms\Components\TextInput::make('balance')
                    ->numeric()
                    ->prefix('Rp')
                    ->default(0)
                    ->helperText('Initial balance (will be updated automatically from transactions)')
                    ->step(0.01),

                // Hidden field untuk user_id jika menggunakan authentication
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
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('type')
                    ->colors([
                        'success' => 'savings',
                        'primary' => 'checking',
                        'warning' => 'cash',
                        'info' => 'investment',
                    ]),

                Tables\Columns\TextColumn::make('balance')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('transactions_count')
                    ->counts('transactions')
                    ->label('Transactions'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options([
                        'savings' => 'Savings',
                        'checking' => 'Checking',
                        'cash' => 'Cash',
                        'investment' => 'Investment',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->modifyQueryUsing(function (Builder $query) {
                // Filter berdasarkan user yang login jika menggunakan authentication
                if (Auth::check()) {
                    return $query->where('user_id', Auth::id());
                }
                return $query;
            });
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAccounts::route('/'),
            'create' => Pages\CreateAccount::route('/create'),
            'edit' => Pages\EditAccount::route('/{record}/edit'),
        ];
    }

    // Override untuk memastikan user_id terisi saat create
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (Auth::check()) {
            return $query->where('user_id', Auth::id());
        }

        return $query;
    }
}
