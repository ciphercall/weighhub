<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columnsToAdd = [];

        if (! Schema::hasColumn('w_vendor', 'oldvId')) {
            $columnsToAdd[] = 'oldvId';
        }

        if (! Schema::hasColumn('w_vendor', 'vNamebangla')) {
            $columnsToAdd[] = 'vNamebangla';
        }

        if ($columnsToAdd === []) {
            return;
        }

        Schema::table('w_vendor', function (Blueprint $table) use ($columnsToAdd): void {
            foreach ($columnsToAdd as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Preserve vendor identity data if this migration is rolled back.
    }
};
