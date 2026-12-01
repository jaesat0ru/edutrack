<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Tests\TestCase;

class GroupNavLayerTest extends TestCase
{
    public function test_leader_of_several_groups_gets_the_popup_and_the_layer_fix(): void
    {
        $leader = User::factory()->create(['role' => 'team_member']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);

        foreach ([['FYP02', 'Alpha Team'], ['SPG306', 'GROUP PAMA']] as [$code, $name]) {
            Workgroup::create([
                'subject_id' => Subject::create(['code' => $code, 'name' => $code.' subject'])->id,
                'lecturer_id' => $lecturer->id,
                'team_leader_id' => $leader->id,
                'name' => $name,
            ]);
        }

        $html = $this->actingAs($leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('data-nav-groups', false)
            ->assertSee('css/group-nav-layer.css', false)
            ->getContent();

        // The fix must load after group-nav.css.
        $this->assertGreaterThan(strpos($html, 'css/group-nav.css'), strpos($html, 'css/group-nav-layer.css'));
    }

    public function test_sidebar_is_lifted_only_while_the_group_popup_is_open(): void
    {
        $css = file_get_contents(public_path('css/group-nav-layer.css'));

        $this->assertStringContainsString('.sidebar:has(.nav-groups[open])', $css);
        $this->assertStringContainsString('z-index: 50', $css);
        $this->assertStringContainsString('@media (min-width: 821px)', $css);
    }
}
