<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columnsToAdd = [];

        if (! Schema::hasColumn('w_material', 'oldmId')) {
            $columnsToAdd[] = 'oldmId';
        }

        if (! Schema::hasColumn('w_material', 'mNameBangla')) {
            $columnsToAdd[] = 'mNameBangla';
        }

        if ($columnsToAdd === []) {
            return;
        }

        Schema::table('w_material', function (Blueprint $table) use ($columnsToAdd): void {
            foreach ($columnsToAdd as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Preserve material identity data if this migration is rolled back.
    }
};
