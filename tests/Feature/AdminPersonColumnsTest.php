<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Tests\TestCase;

class AdminPersonColumnsTest extends TestCase
{
    public function test_lecturer_column_in_manage_subjects_is_left_aligned(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Siti Rohana binti Abdullah']);
        Subject::create(['code' => 'ENG 1012', 'name' => 'English for Communication', 'credits' => 2, 'semester' => 'Sem 1', 'lecturer_id' => $lecturer->id]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.subjects'))
            ->assertOk()
            ->assertSee('<th class="admin-cell--left">Lecturer</th>', false)
            ->assertSeeInOrder(['<td class="admin-cell--left">', 'class="admin-person"', 'Siti Rohana binti Abdullah'], false);
    }
}
