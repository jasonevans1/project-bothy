<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('todos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained();
            $table->foreignId('created_by')->constrained('members');
            $table->foreignId('assignee_id')->nullable()->constrained('members');
            $table->string('title');
            $table->text('notes')->nullable();
            $table->date('due_on')->nullable();
            $table->dateTime('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('members');
            $table->foreignId('idea_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['trip_id', 'done_at', 'due_on']);
            $table->index(['assignee_id', 'done_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('todos');
    }
};
