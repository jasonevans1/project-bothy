<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained();
            $table->foreignId('created_by')->constrained('members');
            $table->foreignId('owner_member_id')->nullable()->constrained('members');
            $table->string('type');
            $table->string('title');
            $table->date('date');
            $table->dateTime('starts_at')->nullable(); // UTC; only for events with a time
            $table->text('notes')->nullable();
            $table->foreignId('idea_id')->nullable()->constrained()->nullOnDelete();
            $table->string('system_key')->nullable(); // set on the events the trip settings page owns
            $table->timestamps();

            $table->index(['trip_id', 'date']);
            $table->unique(['trip_id', 'system_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
