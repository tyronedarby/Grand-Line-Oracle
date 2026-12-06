<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('markets', function (Blueprint $table) {
            $table->json('options')->nullable();
        });
        Schema::table('prediction_entries', function (Blueprint $table) {
            $table->unsignedTinyInteger('choice')->change();
        });
    }

    public function down(): void
    {
        if (DB::table('markets')->whereNotNull('options')->exists()) {
            throw new RuntimeException('Custom answers are in use. Rolling back would erase the meaning of these predictions.');
        }
        Schema::table('prediction_entries', function (Blueprint $table) {
            $table->boolean('choice')->change();
        });
        Schema::table('markets', function (Blueprint $table) {
            $table->dropColumn('options');
        });
    }
};
