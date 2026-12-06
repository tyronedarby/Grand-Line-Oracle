<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $t) {
            $t->id();
            $t->string('section', 20);
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->string('category', 80);
            $t->text('summary');
            $t->longText('body');
            $t->string('status', 40);
            $t->boolean('is_public')->default(true);
            $t->unsignedInteger('spoiler_chapter')->nullable();
            $t->unsignedInteger('spoiler_episode')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['section', 'is_public', 'published_at']);
        });
        Schema::create('markets', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('state', 16)->default('draft');
            $t->text('criteria');
            $t->timestamp('closes_at');
            $t->index(['state', 'closes_at']);
        });
        Schema::create('prediction_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('market_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('choice');
            $t->unsignedInteger('amount');
            $t->timestamps();
            $t->unique(['market_id', 'user_id']);
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('entry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('body');
            $t->timestamps();
        });
        foreach (['theory_votes', 'bookmarks', 'crew_members'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('entry_id')->constrained()->cascadeOnDelete();
                $t->primary(['user_id', 'entry_id']);
            });
        }
        Schema::create('prediction_suggestions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('question');
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'prediction_suggestions', 'crew_members', 'bookmarks', 'theory_votes', 'comments', 'prediction_entries', 'markets', 'entries'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
