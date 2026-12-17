<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consumer_preferences', function (Blueprint $table) {
            $table->boolean('filter_by_skin')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('consumer_preferences', function (Blueprint $table) {
            $table->dropColumn('filter_by_skin');
        });
    }
};
