<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('detail_booking', function (Blueprint $table) {
            $table->boolean('play_reminder_sent')->default(false)->after('harga_final');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_booking', function (Blueprint $table) {
            $table->dropColumn('play_reminder_sent');
        });
    }
};
