<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'actual_hours')) {
                $table->decimal('actual_hours', 8, 2)->nullable();
            }

            if (! Schema::hasColumn('tasks', 'completion_percentage')) {
                $table->unsignedTinyInteger('completion_percentage')->default(0);
            }

            if (! Schema::hasColumn('tasks', 'contribution_score')) {
                $table->decimal('contribution_score', 5, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
    }
};