<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\FirestoreClassStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class AdminCourseClassFirestoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $lecturer;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->lecturer = User::factory()->create(['role' => 'lecturer']);
        $this->subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Development']);
    }

    public function test_creating_a_class_saves_to_mysql_mirrors_to_firestore_and_shows_for_the_lecturer(): void
    {
        $this->mock(FirestoreClassStore::class, function (MockInterface $mock): void {
            $mock->shouldReceive('put')->once()->withArgs(fn (CourseClass $class): bool => $class->name === 'SWE 5');
        });

        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'subject_id' => $this->subject->id,
            'name' => 'SWE 5',
            'lecturer_id' => $this->lecturer->id,
        ])->assertSessionHas('status')->assertSessionMissing('warning');

        $this->assertDatabaseHas('course_classes', ['name' => 'SWE 5', 'lecturer_id' => $this->lecturer->id]);

        $this->actingAs($this->lecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('WAD201')
            ->assertSee('SWE 5');
    }

    public function test_class_is_still_saved_when_firestore_fails(): void
    {
        $this->mock(FirestoreClassStore::class, function (MockInterface $mock): void {
            $mock->shouldReceive('put')->once()->andThrow(new RuntimeException('Firestore down'));
        });

        $this->actingAs($this->admin)->post(route('admin.classes.store'), [
            'subject_id' => $this->subject->id,
            'name' => 'SWE 6',
            'lecturer_id' => $this->lecturer->id,
        ])->assertSessionHas('warning');

        $this->assertDatabaseHas('course_classes', ['name' => 'SWE 6']);
    }

    public function test_updating_and_deleting_a_class_are_mirrored(): void
    {
        $class = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 7']);

        $this->mock(FirestoreClassStore::class, function (MockInterface $mock) use ($class): void {
            $mock->shouldReceive('put')->once()->withArgs(fn (CourseClass $c): bool => $c->name === 'SWE 8');
            $mock->shouldReceive('delete')->once()->with($class->id);
        });

        $this->actingAs($this->admin)->put(route('admin.classes.update', $class), [
            'subject_id' => $this->subject->id,
            'name' => 'SWE 8',
        ])->assertSessionHas('status');

        $this->actingAs($this->admin)->delete(route('admin.classes.destroy', $class))->assertSessionHas('status');
        $this->assertDatabaseMissing('course_classes', ['id' => $class->id]);
    }

    public function test_non_admin_cannot_create_a_class(): void
    {
        $this->actingAs($this->lecturer)->post(route('admin.classes.store'), [
            'subject_id' => $this->subject->id,
            'name' => 'SWE 9',
        ])->assertForbidden();

        $this->assertDatabaseCount('course_classes', 0);
    }
}
