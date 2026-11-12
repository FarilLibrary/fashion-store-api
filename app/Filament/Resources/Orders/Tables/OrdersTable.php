<?php

namespace App\Filament\Resources\Orders\Tables;

use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
        ->defaultSort('created_at', 'desc')
        ->columns([
            TextColumn::make('order_number')->label('No. Order')->searchable(),
            TextColumn::make('user.name')->label('Pelanggan')->searchable(),
            TextColumn::make('grand_total')
                ->label('Total')
                ->money('IDR', locale: 'id', decimalPlaces: 0)
                ->sortable(),
            TextColumn::make('status')
                ->badge()
                ->color(fn (string $state): string => match ($state) {
                    'paid' => 'success',
                    'pending' => 'warning',
                    'cancelled' => 'danger',
                    default => 'gray',
                })
                ->sortable(),
            TextColumn::make('expired_at')->label('Batas bayar')->dateTime()->sortable(),
            TextColumn::make('created_at')->label('Dibuat')->dateTime()->sortable(),
        ])
        ->filters([
            SelectFilter::make('status')->options([
                'pending' => 'Pending',
                'paid' => 'Paid',
                'cancelled' => 'Cancelled',
                'expired' => 'Expired',
            ]),
        ])
        ->recordActions([
            ViewAction::make(),
        ]);
    }
}
