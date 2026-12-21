<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idea_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('idea_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained();
            $table->unsignedTinyInteger('score');
            $table->string('note', 140)->nullable();
            $table->timestamps();

            $table->unique(['idea_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idea_votes');
    }
};
