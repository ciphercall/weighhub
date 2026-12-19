<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columnsToAdd = [];

        if (! Schema::hasColumn('w_customer', 'oldcId')) {
            $columnsToAdd[] = 'oldcId';
        }

        if (! Schema::hasColumn('w_customer', 'cNameBangla')) {
            $columnsToAdd[] = 'cNameBangla';
        }

        if ($columnsToAdd === []) {
            return;
        }

        Schema::table('w_customer', function (Blueprint $table) use ($columnsToAdd): void {
            foreach ($columnsToAdd as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Preserve customer identity data if this migration is rolled back.
    }
};
