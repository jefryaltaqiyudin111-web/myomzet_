<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@myomzet.com'],
            [
                'name' => 'Firman (Pemilik Toko)',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $kasir = User::updateOrCreate(
            ['email' => 'kasir@myomzet.com'],
            [
                'name' => 'Sari (Petugas Kasir)',
                'password' => Hash::make('password'),
                'role' => 'kasir',
            ]
        );

        $this->call(ProductCatalogSeeder::class);

        // Seed sample transactions over the last 7 days using canonical SMB-* products
        $pBeras = Product::where('sku', 'SMB-001')->first();
        $pMinyak = Product::where('sku', 'SMB-017')->first();
        $pIndomie = Product::where('sku', 'SMB-041')->first();

        if (Transaction::count() === 0 && $pBeras && $pMinyak && $pIndomie) {
            $sampleDays = [6, 5, 4, 3, 2, 1, 0];
            $counter = 1;

            foreach ($sampleDays as $daysAgo) {
                $date = Carbon::now()->subDays($daysAgo)->setTime(10 + ($daysAgo % 6), 15);
                $selected = [
                    ['product' => $pBeras, 'qty' => 1 + ($daysAgo % 2)],
                    ['product' => $pMinyak, 'qty' => 2],
                    ['product' => $pIndomie, 'qty' => 5],
                ];

                $total = 0;
                foreach ($selected as $line) {
                    $total += $line['product']->selling_price * $line['qty'];
                }

                $paymentMethod = $daysAgo % 3 === 0 ? 'qris' : 'tunai';
                $paidAmount = $paymentMethod === 'qris' ? $total : (int) (ceil($total / 50000) * 50000);

                $tx = new Transaction([
                    'invoice_number' => 'TRX-'.$date->format('Ymd').'-'.str_pad((string) $counter++, 4, '0', STR_PAD_LEFT),
                    'user_id' => $daysAgo % 2 === 0 ? $kasir->id : $admin->id,
                    'customer_name' => $daysAgo % 2 === 0 ? 'Pelanggan Umum' : 'Ibu Rina',
                    'payment_method' => $paymentMethod,
                    'total_amount' => $total,
                    'paid_amount' => $paidAmount,
                    'change_amount' => $paidAmount - $total,
                ]);
                $tx->created_at = $date;
                $tx->updated_at = $date;
                $tx->save();

                foreach ($selected as $line) {
                    $p = $line['product'];
                    $txItem = new TransactionItem([
                        'transaction_id' => $tx->id,
                        'product_id' => $p->id,
                        'quantity' => $line['qty'],
                        'unit_price' => $p->selling_price,
                        'cost_price' => $p->cost_price,
                        'subtotal' => $p->selling_price * $line['qty'],
                    ]);
                    $txItem->created_at = $date;
                    $txItem->updated_at = $date;
                    $txItem->save();
                }
            }
        }
    }
}
