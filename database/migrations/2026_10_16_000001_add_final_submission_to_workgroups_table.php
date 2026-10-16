<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            if (! Schema::hasColumn('workgroups', 'final_report_id')) {
                $table->unsignedBigInteger('final_report_id')->nullable();
            }

            if (! Schema::hasColumn('workgroups', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            $table->dropColumn(['final_report_id', 'finalized_at']);
        });
    }
};
