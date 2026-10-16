<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('reports', 'extracted_text')) {
            Schema::table('reports', function (Blueprint $table) {
                $table->longText('extracted_text')->nullable()->after('file_path');
            });
        }
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('extracted_text');
        });
    }
};
