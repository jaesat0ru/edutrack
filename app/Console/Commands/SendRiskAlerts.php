<?php

namespace App\Console\Commands;

use App\Models\HistoryEvent;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AcademicRiskService;
use App\Services\GroupMonitoringService;
use App\Services\HistoryService;
use Illuminate\Console\Command;

class SendRiskAlerts extends Command
{
    protected $signature = 'history:risk-alerts';

    protected $description = 'Warn students who are At Risk or Need Attention in a workgroup (at most once a week per warning)';

    public function handle(GroupMonitoringService $monitoring, HistoryService $history): int
    {
        $created = 0;

        Workgroup::query()->get()->filter(fn (Workgroup $workgroup): bool => $workgroup->members->isNotEmpty())
            ->each(function (Workgroup $workgroup) use ($monitoring, $history, &$created): void {
                $label = $workgroup->subject?->code ?? $workgroup->name;

                foreach ($monitoring->statsFor($workgroup)['members'] as $row) {
                    $risk = $row['academic_risk'];

                    if ($risk['level'] === AcademicRiskService::ON_TRACK) {
                        continue;
                    }

                    $title = $risk['level'] === AcademicRiskService::AT_RISK
                        ? "You are At Risk in {$label}"
                        : "Your {$label} work needs attention";

                    // The same warning at most once a week; a worse level is sent straight away.
                    $alreadyWarned = HistoryEvent::query()
                        ->where('user_id', $row['id'])
                        ->where('workgroup_id', $workgroup->id)
                        ->where('type', 'academic_risk')
                        ->where('title', $title)
                        ->get()
                        ->contains(fn (HistoryEvent $event): bool => $event->created_at !== null && $event->created_at->gte(now()->subDays(7)));

                    if ($alreadyWarned) {
                        continue;
                    }

                    $student = $workgroup->members->firstWhere('id', $row['id']) ?? User::find($row['id']);
                    $message = ucfirst(implode('; ', array_merge($risk['reasons'], $risk['warnings']))).'.';

                    if ($history->record($student, 'academic_risk', $title, $message, $workgroup) !== null) {
                        $created++;
                    }
                }
            });

        $this->info("Created {$created} risk alert(s).");

        return self::SUCCESS;
    }
}
