<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ideas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained();
            $table->foreignId('created_by')->constrained('members');
            $table->string('category');
            $table->string('title');
            $table->string('url', 2048)->nullable();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->string('region')->nullable();
            $table->unsignedInteger('est_cost_pp_minor')->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('duration')->nullable();
            $table->boolean('booking_required')->default(false);
            $table->string('book_ahead_note')->nullable();
            $table->string('status')->default('proposed');
            $table->foreignId('decided_by')->nullable()->constrained('members');
            $table->dateTime('decided_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['trip_id', 'status']);
            $table->index(['trip_id', 'category']);
            $table->index(['trip_id', 'region']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ideas');
    }
};
