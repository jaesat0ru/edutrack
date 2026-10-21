<?php

namespace Tests\Unit;

use App\Models\Report;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class DocumentPresenceVerifierTest extends TestCase
{
    public function test_exists_rules_for_reports_read_the_document_store(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = Workgroup::create(['name' => 'G', 'lecturer_id' => $lecturer->id]);
        $report = Report::create(['workgroup_id' => $workgroup->id, 'title' => 'R', 'file_path' => 'reports/r.pdf']);

        $this->assertTrue(Validator::make(['id' => $report->id], ['id' => 'exists:reports,id'])->passes());
        $this->assertTrue(Validator::make(['id' => 99999], ['id' => 'exists:reports,id'])->fails());
    }
}
