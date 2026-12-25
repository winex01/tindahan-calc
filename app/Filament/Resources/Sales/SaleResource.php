<?php

namespace App\Filament\Resources\Sales;

use App\Filament\Resources\Sales\Pages\ManageSales;
use App\Models\Sale;
use App\Support\Pin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;
    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('M d, h:i A')->sortable(),
                TextColumn::make('total')->money('PHP'),
                TextColumn::make('payment_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state) => $state === 'cash' ? 'success' : 'warning'),
                TextColumn::make('customer.name')->placeholder('—'),
                TextColumn::make('voided_at')
                    ->label('Status')
                    ->badge()
                    ->color('danger')
                    ->formatStateUsing(fn () => 'Voided'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('payment_type')->options(['cash' => 'Cash', 'utang' => 'Utang']),
            ])
            ->recordActions([
                Action::make('items')
                    ->icon(Heroicon::OutlinedEye)
                    ->schema([
                        RepeatableEntry::make('items')
                            ->schema([
                                TextEntry::make('product_name')->label('Item'),
                                TextEntry::make('quantity')->label('Qty'),
                                TextEntry::make('price')->money('PHP'),
                                TextEntry::make('kind')
                                    ->label('Type')
                                    ->badge()
                                    ->color(fn (string $state) => match ($state) {
                                        'Counted' => 'success',
                                        'Other amount' => 'warning',
                                        'Deleted item' => 'danger',
                                        default => 'gray',
                                    }),
                            ])
                            ->columns(4),
                        TextEntry::make('total')->money('PHP'),
                        TextEntry::make('cash_received')->money('PHP'),
                        TextEntry::make('change')->label('Sukli')->money('PHP'),
                    ])
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
                Action::make('void')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->schema([Pin::field()])
                    ->visible(fn (Sale $record) => ! $record->voided_at)
                    ->action(fn (Sale $record) => $record->void())
                    ->successNotificationTitle('Sale voided'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSales::route('/'),
        ];
    }
}
