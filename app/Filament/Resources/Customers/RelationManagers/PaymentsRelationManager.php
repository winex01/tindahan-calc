<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Support\Pin;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('M d, Y h:i A'),
                TextColumn::make('amount')->money('PHP'),
                TextColumn::make('note')->placeholder('—'),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([DeleteAction::make()->schema([Pin::field()])]);
    }
}
