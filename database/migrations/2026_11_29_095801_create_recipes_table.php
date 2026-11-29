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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('found_by')->nullable();
            $table->string('source')->nullable();
            $table->text('tip')->nullable();
            $table->string('image_path')->nullable();
            $table->string('icon')->default('bowl');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedSmallInteger('rest_minutes')->nullable();
            $table->unsignedTinyInteger('servings')->default(4);
            $table->string('difficulty')->default('easy');
            $table->boolean('is_favorite')->default(false);
            $table->unsignedTinyInteger('rating')->default(0);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
