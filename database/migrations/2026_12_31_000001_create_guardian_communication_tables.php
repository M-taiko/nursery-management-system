<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guardian_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('from_guardian');
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'guardian_id', 'id']);
        });

        Schema::create('nursery_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20);
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'created_at']);
        });

        Schema::create('nursery_post_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_post_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path');
            $table->string('thumbnail_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('mime_type')->nullable();
            $table->timestamps();
        });

        Schema::create('nursery_post_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['nursery_post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursery_post_likes');
        Schema::dropIfExists('nursery_post_media');
        Schema::dropIfExists('nursery_posts');
        Schema::dropIfExists('chat_messages');
    }
};
