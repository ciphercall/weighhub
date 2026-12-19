<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@demo.local'],
            [
                'name'          => 'Demo Admin',
                'username'      => 'demo_admin',
                'password'      => Hash::make('Demo@12345'),
                'isSuperAdmin'  => true,
                'isAdmin'       => true,
                'isBanned'      => false,
                'status'        => 1,
                'email_verified_at' => $now,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]
        );

        $sectorId = DB::table('sectors')->where('name', 'Demo Weighbridge Sector')->value('id');
        if (! $sectorId) {
            $sectorId = DB::table('sectors')->insertGetId([
                'name'          => 'Demo Weighbridge Sector',
                'isFarm'        => false,
                'isSalesPoint'  => true,
                'salesPointName' => 'Demo Sales Point',
                'description'   => 'Seeded demo sector',
                'status'        => '1',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if (! DB::table('dealers')->where('phone', '+10000000001')->exists()) {
            DB::table('dealers')->insert([
                'dealerCode'    => 'DLR-DEMO-01',
                'dealerType'    => 'Regular',
                'tradeName'     => 'Demo Traders',
                'contactPerson' => 'Demo Contact',
                'address'       => 'Demo City',
                'phone'         => '+10000000001',
                'email'         => 'dealer@demo.local',
                'isDueable'     => false,
                'status'        => '1',
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        if (DB::table('weight_transactions')->where('sector_id', $sectorId)->exists()) {
            return;
        }

        $rows = [
            ['10:05:00', 'TRK-101', 'Feed Raw', 18250.00, 6250.00, 'Finished'],
            ['11:20:00', 'TRK-102', 'Maize', 21400.00, 8400.00, 'Finished'],
            ['12:10:00', 'TRK-103', 'Soybean Meal', 19680.00, 7120.00, 'Finished'],
            ['13:45:00', 'TRK-104', 'Rice Bran', 15890.00, 5990.00, 'Finished'],
            ['14:30:00', 'TRK-105', 'Feed Raw', 23010.00, 8910.00, 'Finished'],
            ['15:15:00', 'TRK-106', 'Limestone', 17020.00, 6220.00, 'Unfinished'],
            ['16:05:00', 'TRK-107', 'Feed Raw', 20995.00, 7895.00, 'Finished'],
            ['16:50:00', 'TRK-108', 'Maize', 22150.00, 8150.00, 'Finished'],
        ];

        foreach ($rows as $i => [$time, $vehicle, $material, $gross, $tare, $status]) {
            $date = $now->copy()->subDays($i % 3)->format('Y-m-d');
            $net  = $gross - $tare;
            $price = 22.50;
            $amount = round($net * $price / 1000, 2);

            DB::table('weight_transactions')->insert([
                'transaction_id' => 'DEMO-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'weight_type'    => 'Gross/Tare',
                'transfer_type'  => 'Inbound',
                'select_mode'    => 'Manual',
                'vehicle_type'   => 'Truck',
                'vehicle_no'     => $vehicle,
                'material'       => $material,
                'productType'    => 'Raw Material',
                'gross_weight'   => $gross,
                'gross_time'     => $date . ' ' . $time,
                'gross_operator' => 'Demo Admin',
                'tare_weight'    => $tare,
                'tare_time'      => $date . ' ' . $time,
                'tare_operator'  => 'Demo Admin',
                'volume'         => $net,
                'price'          => $price,
                'amount'         => $amount,
                'discount'       => 0,
                'real_net'       => $net,
                'customer_id'    => null,
                'vendor_id'      => null,
                'customer_name'  => 'Demo Traders',
                'sector_id'      => $sectorId,
                'sector_name'    => 'Demo Weighbridge Sector',
                'note'           => 'Seeded demo record',
                'username'       => 'demo_admin',
                'status'         => $status,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }
    }
}
