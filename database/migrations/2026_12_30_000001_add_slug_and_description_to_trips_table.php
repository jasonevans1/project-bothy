<?php

use App\Models\Trip;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->string('slug')->nullable()->after('name')->unique();
            $table->string('description', 500)->nullable()->after('slug');
        });

        foreach (DB::table('trips')->orderBy('id')->pluck('name', 'id') as $id => $name) {
            DB::table('trips')->where('id', $id)->update(['slug' => Trip::uniqueSlug($name)]);
        }

        Schema::table('trips', function (Blueprint $table) {
            $table->string('slug')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'description']);
        });
    }
};
