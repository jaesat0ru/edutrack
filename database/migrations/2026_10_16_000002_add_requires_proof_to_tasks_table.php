<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks', 'requires_proof')) {
                // Tasks created through the assignment flow need leader-approved proof
                // before they count toward contribution. Older tasks keep the old rules.
                $table->boolean('requires_proof')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('requires_proof');
        });
    }
};
