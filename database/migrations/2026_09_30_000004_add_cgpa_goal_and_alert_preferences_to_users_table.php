<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('cgpa_goal', 4, 2)->nullable()->after('profile_photo_path');
            $table->boolean('notify_deadlines')->default(true)->after('cgpa_goal');
            $table->boolean('notify_plagiarism')->default(true)->after('notify_deadlines');
            $table->boolean('notify_contribution')->default(false)->after('notify_plagiarism');
            $table->boolean('notify_academic_risk')->default(true)->after('notify_contribution');
            $table->boolean('notify_email')->default(true)->after('notify_academic_risk');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'cgpa_goal',
                'notify_deadlines',
                'notify_plagiarism',
                'notify_contribution',
                'notify_academic_risk',
                'notify_email',
            ]);
        });
    }
};
