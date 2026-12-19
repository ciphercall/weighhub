<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('w_material')
            ->where(function ($query) {
                $query->whereNull('mId')->orWhere('mId', '');
            })
            ->orderBy('id')
            ->chunkById(500, function ($materials): void {
                foreach ($materials as $material) {
                    $baseId = sprintf('MAT-%05d', $material->id);
                    $generatedId = $baseId;
                    $suffix = 1;

                    while (DB::table('w_material')
                        ->where('mId', $generatedId)
                        ->where('id', '<>', $material->id)
                        ->exists()) {
                        $generatedId = $baseId . '-' . $suffix++;
                    }

                    DB::table('w_material')
                        ->where('id', $material->id)
                        ->update(['mId' => $generatedId]);
                }
            }, 'id');
    }

    public function down(): void
    {
        // Keep assigned material IDs; rolling back must not erase identifiers.
    }
};
