<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('username', 24);
            $t->string('username_key', 24)->unique();
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 20)->default('user');
            $t->boolean('suspended')->default(false);
            $t->unsignedBigInteger('bounty')->default(0)->index();
            $t->text('bio')->nullable();
            $t->string('avatar')->nullable();
            $t->json('spoiler_preferences')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
        Schema::create('wallets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('balance')->default(0);
            $t->timestamps();
        });
        Schema::create('wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->bigInteger('amount');
            $t->timestamp('created_at');
            $t->unique(['wallet_id', 'reference']);
        });
    }

    public function down(): void
    {
        foreach (['wallet_transactions', 'wallets', 'sessions', 'password_reset_tokens', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
