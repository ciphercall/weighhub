<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('w_vendor')
            ->where(function ($query) {
                $query->whereNull('vId')->orWhere('vId', '');
            })
            ->orderBy('id')
            ->chunkById(500, function ($vendors): void {
                foreach ($vendors as $vendor) {
                    $baseId = sprintf('VND-%05d', $vendor->id);
                    $generatedId = $baseId;
                    $suffix = 1;

                    while (DB::table('w_vendor')
                        ->where('vId', $generatedId)
                        ->where('id', '<>', $vendor->id)
                        ->exists()) {
                        $generatedId = $baseId . '-' . $suffix++;
                    }

                    DB::table('w_vendor')
                        ->where('id', $vendor->id)
                        ->update(['vId' => $generatedId]);
                }
            }, 'id');
    }

    public function down(): void
    {
        // Keep assigned vendor IDs; rolling back must not erase identifiers.
    }
};
