<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Users and workgroups now live in Firestore, so the rows that still live in SQL
 * (reports, trends, history, academic records) can no longer point at them with
 * a database foreign key. The columns and their values stay as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->dropForeign(['workgroup_id']);
            $table->dropForeign(['generated_by']);
        });

        Schema::table('progress_trends', function (Blueprint $table): void {
            $table->dropForeign(['workgroup_id']);
        });

        Schema::table('history_events', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['workgroup_id']);
        });

        Schema::table('academic_records', function (Blueprint $table): void {
            $table->dropForeign(['user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table): void {
            $table->foreign('workgroup_id')->references('id')->on('workgroups')->cascadeOnDelete();
            $table->foreign('generated_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('progress_trends', function (Blueprint $table): void {
            $table->foreign('workgroup_id')->references('id')->on('workgroups')->cascadeOnDelete();
        });

        Schema::table('history_events', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('workgroup_id')->references('id')->on('workgroups')->nullOnDelete();
        });

        Schema::table('academic_records', function (Blueprint $table): void {
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
