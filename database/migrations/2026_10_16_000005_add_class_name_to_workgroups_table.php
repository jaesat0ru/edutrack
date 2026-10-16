<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The class (e.g. "SWE 5") a workgroup belongs to, so lecturers can browse
     * Subject -> Class -> Group.
     */
    public function up(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            $table->string('class_name', 50)->nullable()->after('subject_id');
        });
    }

    public function down(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            $table->dropColumn('class_name');
        });
    }
};
