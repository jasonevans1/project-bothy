<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('status_blocks', function (Blueprint $table) {
            $table->foreignId('owner_member_id')->nullable()->constrained('members');
        });

        Schema::table('todos', function (Blueprint $table) {
            $table->foreignId('status_block_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('todos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('status_block_id');
        });

        Schema::table('status_blocks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_member_id');
        });
    }
};
