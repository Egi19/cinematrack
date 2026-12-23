<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rekaps', 'is_dropped')) {
            Schema::table('rekaps', function (Blueprint $table) {
                $table->boolean('is_dropped')->default(false)->after('total_penonton');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('rekaps', 'is_dropped')) {
            Schema::table('rekaps', function (Blueprint $table) {
                $table->dropColumn('is_dropped');
            });
        }
    }
};
