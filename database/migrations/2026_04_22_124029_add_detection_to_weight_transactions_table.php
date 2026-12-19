<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('weight_transactions', 'detection')) {
            Schema::table('weight_transactions', function (Blueprint $table) {
                $table->string('detection')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('weight_transactions', 'detection')) {
            Schema::table('weight_transactions', function (Blueprint $table) {
                $table->dropColumn('detection');
            });
        }
    }
};
