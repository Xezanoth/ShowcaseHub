<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('username', 24)->unique();
                $table->string('email', 190)->unique();
                $table->string('password_hash');
                $table->enum('role', ['creator', 'admin'])->default('creator');
                $table->boolean('must_change_password')->default(false);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('projects')) {
            Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('title', 120);
                $table->enum('category', ['Web Dev', 'UI/UX', 'Graphic Design']);
                $table->text('description');
                $table->string('live_url', 2048)->nullable();
                $table->string('image_path');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
                $table->index('created_at');
                $table->index('category');
            });
        }

        if (!Schema::hasTable('project_tags')) {
            Schema::create('project_tags', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('tag', 32);
                $table->unique(['project_id', 'tag']);
                $table->index('tag');
            });
        }

        if (!Schema::hasTable('project_likes')) {
            Schema::create('project_likes', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->timestamp('created_at')->useCurrent();
                $table->primary(['user_id', 'project_id']);
                $table->index('project_id');
            });
        }

        if (!Schema::hasTable('project_favorites')) {
            Schema::create('project_favorites', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->timestamp('created_at')->useCurrent();
                $table->primary(['user_id', 'project_id']);
                $table->index('project_id');
            });
        }

        if (!Schema::hasTable('project_comments')) {
            Schema::create('project_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('body', 1000);
                $table->timestamp('created_at')->useCurrent();
                $table->index(['project_id', 'created_at']);
                $table->index('user_id');
            });
        }

        if (!Schema::hasTable('comment_reports')) {
            Schema::create('comment_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('comment_id')->constrained('project_comments')->cascadeOnDelete();
                $table->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
                $table->string('reason', 1000);
                $table->enum('status', ['pending', 'reviewed', 'dismissed'])->default('pending');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('reviewed_at')->nullable();
                $table->unique(['comment_id', 'reporter_id']);
                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_reports');
        Schema::dropIfExists('project_comments');
        Schema::dropIfExists('project_favorites');
        Schema::dropIfExists('project_likes');
        Schema::dropIfExists('project_tags');
        Schema::dropIfExists('projects');
        Schema::dropIfExists('users');
    }
};
