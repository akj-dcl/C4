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
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('slug')->unique();
            $table->string('status')->default('draft'); // draft, published, closed, archived
            $table->string('visibility')->default('public'); // public, internal, restricted
            $table->string('theme_color')->nullable();
            $table->string('header_image')->nullable();
            $table->boolean('is_anonymous')->default(false);
            $table->boolean('requires_login')->default(true);
            $table->boolean('one_response_per_user')->default(false);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('show_progress_bar')->default(true);
            $table->boolean('allow_edit_response')->default(false);
            $table->text('confirmation_message')->nullable();
            $table->string('redirect_url')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->integer('max_responses')->nullable();
            $table->integer('response_count')->default(0);
            $table->foreignId('channel_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('surveys');
    }
};
