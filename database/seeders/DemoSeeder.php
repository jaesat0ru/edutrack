<?php

namespace Database\Seeders;

use App\Models\CourseClass;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use App\Services\HistoryService;
use App\Services\PlagiarismService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Local demo data for the EduTrack presentation (written to Firestore through the repositories).
 *
 *   php artisan migrate:fresh
 *   php artisan db:seed --class=DemoSeeder
 *
 * Every demo account uses the password "password".
 * The seeder refuses to run outside the local environment.
 */
class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(ContributionService $contributions, HistoryService $history, PlagiarismService $plagiarism): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo data may only be seeded in the local environment.');
        }

        $password = self::PASSWORD;

        $make = fn (string $name, string $email, string $role): User => User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => $password,
                'institution' => 'German-Malaysian Institute',
                'course' => $role === 'lecturer' ? 'Software Engineering' : 'Diploma in Software Engineering',
                'is_active' => true,
            ]
        );

        $make('EduTrack Admin', 'admin@edutrack.test', 'admin');
        $lecturer = $make('Sir Firdaus', 'lecturer@edutrack.test', 'lecturer');

        $subject = Subject::updateOrCreate(
            ['code' => 'FYP02'],
            ['name' => 'Final Year Project', 'lecturer_id' => $lecturer->id, 'credits' => 3, 'semester' => 'Sem 5']
        );
        $class = CourseClass::updateOrCreate(
            ['subject_id' => $subject->id, 'name' => 'DSWE 5'],
            ['lecturer_id' => $lecturer->id]
        );
        $roster = [];

        $groups = [
            'Alpha Team' => [
                'leader' => ['Aina', 'aina@edutrack.test'],
                'members' => [['Bala', 'bala@edutrack.test'], ['Chen', 'chen@edutrack.test'], ['Danish', 'danish@edutrack.test']],
            ],
            'Beta Team' => [
                'leader' => ['Emir', 'emir@edutrack.test'],
                'members' => [['Farah', 'farah@edutrack.test'], ['Gopal', 'gopal@edutrack.test'], ['Hana', 'hana@edutrack.test']],
            ],
            'Gamma Team' => [
                'leader' => ['Irfan', 'irfan@edutrack.test'],
                'members' => [['Julia', 'julia@edutrack.test'], ['Kumar', 'kumar@edutrack.test'], ['Lina', 'lina@edutrack.test']],
            ],
        ];

        $workgroups = [];

        foreach ($groups as $groupName => $group) {
            $leader = $make(...[...$group['leader'], 'team_member']);
            $members = collect($group['members'])
                ->map(fn (array $m): User => $make($m[0], $m[1], 'team_member'));

            $workgroup = Workgroup::updateOrCreate(
                ['name' => $groupName, 'subject_id' => $subject->id],
                ['course_class_id' => $class->id, 'lecturer_id' => $lecturer->id, 'team_leader_id' => $leader->id, 'finalized_at' => null, 'final_report_id' => null]
            );
            $studentIds = $members->pluck('id')->push($leader->id)->all();
            $workgroup->members()->sync($studentIds);
            foreach (Task::forWorkgroup($workgroup) as $oldTask) {
                $oldTask->submissions->each->delete();
                $oldTask->comments->each->delete();
                $oldTask->activityLogs->each->delete();
                $oldTask->delete();
            }

            foreach ($studentIds as $studentId) {
                $roster[$studentId] = ['subject_id' => $subject->id];
            }

            $workgroups[$groupName] = [$workgroup, $leader, $members];
        }

        $class->students()->sync($roster);

        $due = now()->addDays(3)->setTime(23, 59);

        // Alpha Team: one member has not done anything, so the final file is still locked.
        [$alpha, $aina, $alphaMembers] = $workgroups['Alpha Team'];
        $this->part($alpha, $aina, 'Plan the project and write the introduction', $due, 'approved', 10, 3);
        $this->part($alpha, $alphaMembers[0], 'Design the database', $due, 'approved', 8, 3);
        $this->part($alpha, $alphaMembers[1], 'Build the login and dashboard pages', $due, 'submitted', 5, 2);
        $this->part($alpha, $alphaMembers[2], 'Write the testing chapter', $due, 'none', 0, 0);

        // Beta and Gamma: every part approved and the final file submitted. Their text is
        // almost the same, so the plagiarism check flags them.
        $betaText = $this->essay();
        $gammaText = $this->essay(changed: true);

        foreach (['Beta Team' => $betaText, 'Gamma Team' => $gammaText] as $groupName => $text) {
            [$workgroup, $leader, $members] = $workgroups[$groupName];

            $this->part($workgroup, $leader, 'Plan the project and write the introduction', $due, 'approved', 9, 3);

            foreach ($members as $index => $member) {
                $this->part($workgroup, $member, ['Design the database', 'Build the pages', 'Write the testing chapter'][$index], $due, 'approved', 7 + $index, 3);
            }

            $path = 'reports/demo-'.strtolower(str_replace(' ', '-', $groupName)).'.pdf';
            Storage::disk('local')->put($path, $this->pdf($text));

            $report = Report::updateOrCreate(
                ['workgroup_id' => $workgroup->id, 'file_path' => $path],
                ['generated_by' => $leader->id, 'title' => $groupName.' final report', 'extracted_text' => $text]
            );

            $workgroup->update(['final_report_id' => $report->id, 'finalized_at' => now()]);
        }

        foreach (['Beta Team', 'Gamma Team'] as $groupName) {
            $workgroups[$groupName][0]->reports()->each(fn (Report $report) => $plagiarism->check($report));
        }

        foreach ($workgroups as [$workgroup, $leader, $members]) {
            $firstTask = Task::forWorkgroup($workgroup)->first();

            if ($firstTask !== null) {
                $contributions->recalculateForTask($firstTask);
            }

            // A small upward trend for the dashboard chart.
            foreach ([[5, 10], [3, 40], [1, 70]] as [$daysAgo, $percentage]) {
                $workgroup->progressTrends()->updateOrCreate(
                    ['recorded_at' => today()->subDays($daysAgo)],
                    ['completion_percentage' => $percentage]
                );
            }

            $history->record($leader, 'task', 'You are the team leader of '.$workgroup->name, 'Create one task for every member, including yourself.', $workgroup);
        }
    }

    /**
     * Create one member task with the requested proof state.
     */
    private function part(Workgroup $workgroup, User $member, string $title, $due, string $state, float $hours, int $activity): Task
    {
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $member->id,
            'title' => $title,
            'description' => 'Demo task for '.$member->name.'.',
            'status' => match ($state) {
                'approved' => 'completed',
                'submitted' => 'in_progress',
                default => 'pending',
            },
            'due_date' => $due,
            'actual_hours' => $hours,
            'completion_percentage' => match ($state) {
                'approved' => 100,
                'submitted' => 60,
                default => 0,
            },
            'requires_proof' => true,
        ]);

        if ($state !== 'none') {
            TaskSubmission::create([
                'task_id' => $task->id,
                'user_id' => $member->id,
                'link' => 'https://docs.google.com/document/d/demo-'.$task->id,
                'note' => 'Here is my part of the work.',
                'status' => $state === 'approved' ? 'approved' : 'submitted',
                'review_note' => $state === 'approved' ? 'Looks good.' : null,
                'reviewed_by' => $state === 'approved' ? $workgroup->team_leader_id : null,
                'reviewed_at' => $state === 'approved' ? now() : null,
            ]);
        }

        for ($i = 0; $i < $activity; $i++) {
            TaskActivityLog::create(['task_id' => $task->id, 'user_id' => $member->id, 'action' => 'progress_updated']);
        }

        return $task;
    }

    private function essay(bool $changed = false): string
    {
        $text = 'EduTrack is a web based classroom progress management system. It helps lecturers assign group tasks, '
            .'monitor the contribution of every student and detect free riders early. Team leaders divide the assignment '
            .'into parts, members upload their work as proof, and the leader approves each part before the final report '
            .'is combined and submitted. The lecturer then compares the final reports of different groups to protect '
            .'academic integrity. The system uses Laravel for the backend, MySQL for the database and plain CSS for the interface. '
            .'Testing was done with PHPUnit feature tests, manual smoke testing and selenium to test the functionalityof every role.';

        return $changed
            ? str_replace(['web based', 'free riders'], ['web-based', 'free-riders'], $text).' Future work includes email notifications.'
            : $text;
    }

    /**
     * A tiny valid one-page PDF containing the text, so downloads work in the demo.
     */
    private function pdf(string $text): string
    {
        $lines = explode("\n", wordwrap($text, 80, "\n", true));
        $stream = "BT /F1 11 Tf 50 780 Td 14 TL\n";

        foreach ($lines as $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $stream .= "({$safe}) Tj T*\n";
        }

        $stream .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
