<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone'),
                TextColumn::make('balance')->label('Utang')->money('PHP'),
                TextColumn::make('credit_limit')->label('Limit')->money('PHP')->placeholder('No limit'),
                TextColumn::make('utang_days')
                    ->label('Unpaid for')
                    ->suffix(' days')
                    ->badge()
                    ->color(fn (int $state) => $state >= 30 ? 'danger' : 'gray')
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Pay')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Customer $record) => $record->balance > 0)
                    ->schema([
                        TextInput::make('amount')
                            ->required()
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue(fn (Customer $record) => $record->balance)
                            ->prefix('₱'),
                        TextInput::make('note')->maxLength(255),
                    ])
                    ->action(fn (Customer $record, array $data) => $record->payments()->create($data))
                    ->successNotificationTitle('Payment saved'),
                EditAction::make(),
            ]);
    }
}
