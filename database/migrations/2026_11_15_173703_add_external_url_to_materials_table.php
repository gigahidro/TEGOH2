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
        Schema::table('materials', function (Blueprint $table) {
            $table->string('external_url', 1000)->nullable()->after('description');
            $table->string('storage_key')->nullable()->change();
            $table->string('file_type')->default('DOCUMENT')->change();
            $table->integer('file_size_kb')->default(0)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('external_url');
        });
    }
};
