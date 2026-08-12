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
        Schema::table('articles', function (Blueprint $table) {
            $table->string('original_file_name')->nullable()->after('file_path')->comment('Original filename uploaded by user');
            $table->string('stored_file_name')->nullable()->after('original_file_name')->comment('Random generated filename stored on server');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['original_file_name', 'stored_file_name']);
        });
    }
};
