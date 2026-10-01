<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Patches databases that were migrated while the role was briefly renamed to
 * "teacher", restoring the original "lecturer" naming. No-op on fresh installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'teacher')
            ->update(['role' => 'lecturer']);

        DB::table('users')
            ->where('email', 'teacher@edutrack.test')
            ->update(['email' => 'lecturer@edutrack.test']);

        if (Schema::hasColumn('workgroups', 'teacher_id') && ! Schema::hasColumn('workgroups', 'lecturer_id')) {
            Schema::table('workgroups', function (Blueprint $table) {
                $table->dropForeign(['teacher_id']);
                $table->renameColumn('teacher_id', 'lecturer_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('workgroups', 'lecturer_id') && ! Schema::hasColumn('workgroups', 'teacher_id')) {
            Schema::table('workgroups', function (Blueprint $table) {
                $table->dropForeign(['lecturer_id']);
                $table->renameColumn('lecturer_id', 'teacher_id');
            });
        }

        DB::table('users')
            ->where('role', 'lecturer')
            ->update(['role' => 'teacher']);

        DB::table('users')
            ->where('email', 'lecturer@edutrack.test')
            ->update(['email' => 'teacher@edutrack.test']);
    }
};
