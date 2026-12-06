<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('theory_votes', function (Blueprint $table) {
            $table->tinyInteger('direction')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('theory_votes', fn (Blueprint $table) => $table->dropColumn('direction'));
    }
};
