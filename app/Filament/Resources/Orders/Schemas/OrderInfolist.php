<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Order')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('order_number')
                            ->label('No. Order'),
                        TextEntry::make('user.name')
                            ->label('Pelanggan'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'paid' => 'success',
                                'pending' => 'warning',
                                'cancelled' => 'danger',
                                default => 'gray',
                            }),
                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime(),
                        TextEntry::make('expired_at')
                            ->label('Batas bayar')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('-'),
                    ]),
                Section::make('Alamat pengiriman')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('address_snapshot.recipient_name')
                            ->label('Penerima'),
                        TextEntry::make('address_snapshot.phone')
                            ->label('Telepon'),
                        TextEntry::make('address_snapshot.city')
                            ->label('Kota'),
                        TextEntry::make('address_snapshot.full_address')
                            ->label('Alamat')->columnSpanFull(),
                    ]),
                Section::make('Item')
                    ->columnSpanFull()
                    ->schema([
                        RepeatableEntry::make('items')
                            ->hiddenLabel()
                            ->columns(5)
                            ->schema([
                                TextEntry::make('product_name')
                                    ->label('Produk'),
                                TextEntry::make('variant_label')
                                    ->label('Varian'),
                                TextEntry::make('quantity')
                                    ->label('Qty'),
                                TextEntry::make('price')
                                    ->label('Harga')
                                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                                TextEntry::make('subtotal')
                                    ->label('Subtotal')
                                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                            ]),
                    ]),
                Section::make('Ringkasan')
                    ->columns(4)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('subtotal')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('discount')
                            ->label('Diskon')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('shipping_cost')
                            ->label('Ongkir')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                        TextEntry::make('grand_total')
                            ->label('Total')
                            ->money('IDR', locale: 'id', decimalPlaces: 0),
                    ]),
            ]);
    }
}