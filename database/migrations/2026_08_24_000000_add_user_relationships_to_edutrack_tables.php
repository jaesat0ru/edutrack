<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workgroups', function (Blueprint $table) {
            $table->foreignId('lecturer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('team_leader_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::create('workgroup_user', function (Blueprint $table) {
            $table->foreignId('workgroup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['workgroup_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workgroup_user');

        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['generated_by']);
            $table->dropColumn('generated_by');
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['assigned_to']);
            $table->dropColumn('assigned_to');
        });

        Schema::table('workgroups', function (Blueprint $table) {
            $table->dropForeign(['lecturer_id']);
            $table->dropForeign(['team_leader_id']);
            $table->dropColumn(['lecturer_id', 'team_leader_id']);
        });
    }
};