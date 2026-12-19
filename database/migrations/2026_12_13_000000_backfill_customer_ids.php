<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('w_customer')
            ->where(function ($query) {
                $query->whereNull('cId')->orWhere('cId', '');
            })
            ->orderBy('id')
            ->chunkById(500, function ($customers): void {
                foreach ($customers as $customer) {
                    DB::table('w_customer')
                        ->where('id', $customer->id)
                        ->update(['cId' => sprintf('CUS-%05d', $customer->id)]);
                }
            }, 'id');
    }

    public function down(): void
    {
        // Keep assigned customer IDs; rolling back must not erase identifiers.
    }
};
