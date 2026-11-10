<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpireOrders extends Command
{
    protected $signature = 'orders:expire';
    protected $description = 'Batalkan order pending yang sudah lewat batas bayar dan kembalikan stok';

    public function handle(): int
    {
        $count = 0;

        $ids = Order::where('status', Order::PENDING)
            ->where('expired_at', '<', now())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, &$count) {
                $order = Order::whereKey($id)->lockForUpdate()->first();

                if (! $order || $order->status !== Order::PENDING) {
                    return;
                }

                $order->releaseStock();
                $order->update(['status' => Order::EXPIRED]);
                $order->payments()->where('status', 'pending')->update(['status' => 'expired']);
                $count++;
            });
        }

        $this->info("Order kedaluwarsa diproses: {$count}");

        return self::SUCCESS;
    }
}