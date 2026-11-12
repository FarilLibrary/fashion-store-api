<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\DB;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('markPaid')
                ->label('Tandai dibayar')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status === Order::PENDING)
                ->action(function () {
                    $done = DB::transaction(function () {
                        $order = Order::whereKey($this->record->getKey())->lockForUpdate()->first();

                        if ($order->status !== Order::PENDING) {
                            return false;
                        }

                        $order->update(['status' => Order::PAID]);
                        $order->payments()->where('status', 'pending')
                            ->update(['status' => 'settlement', 'paid_at' => now()]);

                        return true;
                    });

                    $this->record->refresh();

                    $done
                        ? Notification::make()->title('Order ditandai dibayar')->success()->send()
                        : Notification::make()->title('Status order sudah berubah')->warning()->send();
                }),

            Action::make('cancel')
                ->label('Batalkan order')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Stok akan dikembalikan.')
                ->visible(fn (): bool => $this->record->status === Order::PENDING)
                ->action(function () {
                    $done = DB::transaction(function () {
                        $order = Order::whereKey($this->record->getKey())->lockForUpdate()->first();

                        if ($order->status !== Order::PENDING) {
                            return false;
                        }

                        $order->releaseStock();
                        $order->update(['status' => Order::CANCELLED]);
                        $order->payments()->where('status', 'pending')->update(['status' => 'failed']);

                        return true;
                    });

                    $this->record->refresh();

                    $done
                        ? Notification::make()->title('Order dibatalkan, stok dikembalikan')->success()->send()
                        : Notification::make()->title('Status order sudah berubah')->warning()->send();
                }),
        ];
    }
}