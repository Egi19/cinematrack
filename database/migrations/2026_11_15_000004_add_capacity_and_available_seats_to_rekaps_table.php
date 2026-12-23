<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $table->unsignedInteger('capacity_seat')->nullable()->after('nomor_studio');
            $table->unsignedInteger('total_show')->nullable()->after('capacity_seat');

            $table->unsignedInteger('avail_1')->nullable()->after('show_5');
            $table->unsignedInteger('avail_2')->nullable()->after('avail_1');
            $table->unsignedInteger('avail_3')->nullable()->after('avail_2');
            $table->unsignedInteger('avail_4')->nullable()->after('avail_3');
            $table->unsignedInteger('avail_5')->nullable()->after('avail_4');
        });
    }

    public function down(): void
    {
        Schema::table('rekaps', function (Blueprint $table) {
            $table->dropColumn([
                'capacity_seat',
                'total_show',
                'avail_1',
                'avail_2',
                'avail_3',
                'avail_4',
                'avail_5',
            ]);
        });
    }
};
