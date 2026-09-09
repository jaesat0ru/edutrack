<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->decimal('actual_hours', 8, 2)->nullable();
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->decimal('contribution_score', 5, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['actual_hours', 'completion_percentage', 'contribution_score']);
        });
    }
};