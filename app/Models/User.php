<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'institution', 'course', 'role', 'profile_photo_path', 'cgpa_goal', 'notify_deadlines', 'notify_plagiarism', 'notify_contribution', 'notify_academic_risk', 'notify_email'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public function ledWorkgroups(): HasMany
    {
        return $this->hasMany(Workgroup::class, 'team_leader_id');
    }

    public function lecturedWorkgroups(): HasMany
    {
        return $this->hasMany(Workgroup::class, 'lecturer_id');
    }

    public function workgroups(): BelongsToMany
    {
        return $this->belongsToMany(Workgroup::class, 'workgroup_user');
    }

    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_to');
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class);
    }

    public function generatedReports(): HasMany
    {
        return $this->hasMany(Report::class, 'generated_by');
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class, 'lecturer_id');
    }

    public function historyEvents(): HasMany
    {
        return $this->hasMany(HistoryEvent::class);
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'cgpa_goal' => 'decimal:2',
            'notify_deadlines' => 'boolean',
            'notify_plagiarism' => 'boolean',
            'notify_contribution' => 'boolean',
            'notify_academic_risk' => 'boolean',
            'notify_email' => 'boolean',
        ];
    }
}
