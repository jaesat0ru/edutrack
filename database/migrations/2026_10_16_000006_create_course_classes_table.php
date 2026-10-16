<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Classes (e.g. "SWE 5") become a list the admin manages. Existing
     * workgroups.class_name values are turned into classes and linked.
     */
    public function up(): void
    {
        Schema::create('course_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['subject_id', 'name']);
        });

        Schema::table('workgroups', function (Blueprint $table) {
            $table->foreignId('course_class_id')->nullable()->after('subject_id')
                ->constrained('course_classes')->nullOnDelete();
        });

        $existing = DB::table('workgroups')
            ->whereNotNull('class_name')
            ->where('class_name', '!=', '')
            ->orderBy('id')
            ->get(['id', 'subject_id', 'class_name', 'lecturer_id']);

        foreach ($existing as $workgroup) {
            $name = trim($workgroup->class_name);
            $classId = DB::table('course_classes')
                ->where('subject_id', $workgroup->subject_id)
                ->where('name', $name)
                ->value('id');

            $classId ??= DB::table('course_classes')->insertGetId([
                'subject_id' => $workgroup->subject_id,
                'name' => $name,
                'lecturer_id' => $workgroup->lecturer_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('workgroups')->where('id', $workgroup->id)->update(['course_class_id' => $classId]);
        }

        Schema::table('workgroups', function (Blueprint $table) {
            $table->dropColumn('class_name');
        });
    }

    public function down(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            $table->string('class_name', 50)->nullable()->after('subject_id');
        });

        foreach (DB::table('course_classes')->get(['id', 'name']) as $class) {
            DB::table('workgroups')->where('course_class_id', $class->id)->update(['class_name' => $class->name]);
        }

        Schema::table('workgroups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_class_id');
        });

        Schema::dropIfExists('course_classes');
    }
};
