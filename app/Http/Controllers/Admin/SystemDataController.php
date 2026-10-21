<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicRecord;
use App\Session\SessionRepository;
use App\Models\CourseClass;
use App\Models\HistoryEvent;
use App\Models\PlagiarismCheck;
use App\Models\ProgressTrend;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemDataController extends Controller
{
    public function backup(): StreamedResponse|JsonResponse
    {
        $data = [
            'generated_at' => now()->toIso8601String(),
            // All application data lives in Firestore.
            'users' => User::all()->map(fn (User $user): array => Arr::only($user->toArray(), ['id', 'name', 'email', 'institution', 'course', 'role', 'created_at', 'updated_at']))->all(),
            'subjects' => Subject::all()->map->toArray()->all(),
            'workgroups' => Workgroup::all()->map->toArray()->all(),
            'course_classes' => CourseClass::all()->map->toArray()->all(),
            'tasks' => Task::all()->map->toArray()->all(),
            'reports' => Report::query()->get()->map->toArray()->all(),
            'plagiarism_checks' => PlagiarismCheck::query()->get()->map->toArray()->all(),
            'progress_trends' => ProgressTrend::query()->get()->map->toArray()->all(),
            'history_events' => HistoryEvent::query()->get()->map->toArray()->all(),
            'academic_records' => AcademicRecord::query()->get()->map->toArray()->all(),
        ];

        $path = 'backups/edutrack-backup-'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
        $contents = json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        abort_unless(Storage::disk(config('filesystems.uploads'))->put($path, $contents), 500, 'Unable to write the system backup.');

        return Storage::disk(config('filesystems.uploads'))->download($path, basename($path));
    }

    public function archiveReports(): BinaryFileResponse|JsonResponse
    {
        $files = collect(Storage::disk(config('filesystems.uploads'))->allFiles('reports'));

        if ($files->isEmpty()) {
            return response()->json(['message' => 'No reports to archive.'], 404);
        }

        if (! class_exists(\ZipArchive::class)) {
            return response()->json(['message' => 'The ZIP extension is not available on this server.'], 503);
        }

        $zipPath = storage_path('app/edutrack-reports-'.Str::uuid().'.zip');
        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(['message' => 'Unable to create archive.'], 500);
        }

        $disk = Storage::disk(config('filesystems.uploads'));
        $temporary = [];
        $cleanup = function () use ($zipPath, &$temporary): void {
            foreach ($temporary as $tmp) {
                @unlink($tmp);
            }
            @unlink($zipPath);
        };

        // Files are copied to a temp file first so this works for any disk, not only a local one.
        foreach ($files as $file) {
            $stream = $disk->readStream($file);
            $tmp = tempnam(sys_get_temp_dir(), 'rpt');
            $temporary[] = $tmp;

            if (! is_resource($stream) || file_put_contents($tmp, $stream) === false || ! $zip->addFile($tmp, $file)) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $zip->close();
                $cleanup();

                return response()->json(['message' => 'Unable to add a report to the archive.'], 500);
            }
            fclose($stream);
        }

        if (! $zip->close()) {
            $cleanup();

            return response()->json(['message' => 'Unable to finish the report archive.'], 500);
        }

        foreach ($temporary as $tmp) {
            @unlink($tmp);
        }

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend();
    }

    public function sessions(SessionRepository $store): JsonResponse
    {
        if (config('session.driver') !== 'firestore') {
            return response()->json([
                'status' => 'unavailable',
                'driver' => config('session.driver'),
                'message' => 'Active sessions are only available when the firestore session driver is enabled.',
                'count' => null,
                'sessions' => [],
            ]);
        }

        $activeSince = now()->subMinutes((int) config('session.lifetime'))->timestamp;
        $rows = $store->active($activeSince, 50);

        $names = User::all()->pluck('name', 'id')->all();

        return response()->json([
            'status' => 'available',
            'driver' => 'firestore',
            'count' => $store->countActive($activeSince),
            'sessions' => collect($rows)->map(fn (array $row): array => [
                'id' => substr($row['id'], 0, 8),
                'user' => $row['user_id'] !== null ? ($names[$row['user_id']] ?? null) : 'Guest',
                'ip_address' => $row['ip_address'],
                'last_activity' => date('Y-m-d H:i:s', (int) $row['last_activity']),
            ]),
        ]);
    }

    public function logs(): Response
    {
        $file = storage_path('logs/security-'.now()->format('Y-m-d').'.log');

        if (! is_file($file)) {
            return response('(no security events)', 200, ['Content-Type' => 'text/plain']);
        }

        $handle = fopen($file, 'rb');

        abort_if($handle === false, 500, 'Unable to read the security log.');

        $tail = [];
        $lineCount = 0;

        try {
            while (($line = fgets($handle)) !== false) {
                $tail[$lineCount % 200] = rtrim($line, "\r\n");
                $lineCount++;
            }
        } finally {
            fclose($handle);
        }

        $lines = [];
        $firstLine = max(0, $lineCount - 200);

        for ($lineNumber = $firstLine; $lineNumber < $lineCount; $lineNumber++) {
            $lines[] = $tail[$lineNumber % 200];
        }

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }

    public function clearLogs(): RedirectResponse
    {
        $deleted = 0;

        foreach (glob(storage_path('logs/security-*.log')) ?: [] as $file) {
            abort_if(file_put_contents($file, '') === false, 500, 'Unable to clear the security log.');
            $deleted++;
        }

        return back()->with('status', "Cleared {$deleted} log file(s).");
    }
}
