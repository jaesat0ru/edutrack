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
use Illuminate\Http\Request;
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

    /** Plain-English names for the events AuthController writes to the security log. */
    private const EVENT_LABELS = [
        'login_succeeded' => 'Login succeeded',
        'login_failed' => 'Failed login (wrong email or password)',
        'logout' => 'Logout',
        'login_rejected_role' => 'Login blocked: wrong role chosen',
        'login_rejected_inactive' => 'Login blocked: account deactivated',
    ];

    /**
     * The daily security log file for a date, read from the logging config (the
     * daily driver adds the date to the file name). Tests point this elsewhere so
     * they never touch the real log.
     */
    public static function securityLogFile(string $date): string
    {
        $info = pathinfo((string) config('logging.channels.security.path', storage_path('logs/security.log')));

        return $info['dirname'].DIRECTORY_SEPARATOR.$info['filename'].'-'.$date.'.'.($info['extension'] ?? 'log');
    }

    /** @return array<int, string> all daily security log files */
    public static function securityLogFiles(): array
    {
        return glob(self::securityLogFile('*')) ?: [];
    }

    public function logs(Request $request): Response|JsonResponse
    {
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : now()->format('Y-m-d');
        $file = self::securityLogFile($date);

        if ($request->wantsJson()) {
            return response()->json([
                'date' => $date,
                'dates' => collect(self::securityLogFiles())
                    ->map(fn (string $path): ?string => preg_match('/(\d{4}-\d{2}-\d{2})\.\w+$/', $path, $match) ? $match[1] : null)
                    ->filter()
                    ->push(now()->format('Y-m-d'))
                    ->unique()
                    ->sortDesc()
                    ->values(),
                'rows' => $this->readableRows(is_file($file) ? $this->tail($file) : []),
            ]);
        }

        if (! is_file($file)) {
            return response('(no security events)', 200, ['Content-Type' => 'text/plain']);
        }

        return response(implode("\n", $this->tail($file)), 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * Turn raw log lines into rows with a time, a plain event name and the person's
     * name and email instead of "user_id 5". Newest first.
     *
     * @param  array<int, string>  $lines
     */
    private function readableRows(array $lines): array
    {
        $parsed = collect($lines)->map(function (string $line): ?array {
            if (! preg_match('/^\[(?<time>[^\]]+)\]\s+\S+\.(?<level>[A-Z]+):\s+(?<event>\S+)\s*(?<context>\{.*\})?/', $line, $m)) {
                return null;
            }

            $context = json_decode($m['context'] ?? '', true) ?: [];

            return [
                'time' => $m['time'],
                'level' => strtolower($m['level']),
                'event' => $m['event'],
                'user_id' => $context['user_id'] ?? null,
            ];
        })->filter();

        $people = \App\Models\User::query()
            ->whereIn('id', $parsed->pluck('user_id')->filter()->unique())
            ->get(['id', 'name', 'email'])
            ->keyBy('id');

        return $parsed->reverse()->map(fn (array $row): array => [
            'time' => \Illuminate\Support\Carbon::parse($row['time'])->format('d M Y, h:i:s A'),
            'event' => self::EVENT_LABELS[$row['event']] ?? ucfirst(str_replace('_', ' ', $row['event'])),
            'warning' => $row['level'] !== 'info',
            'user' => $row['user_id'] === null
                ? ($row['event'] === 'login_failed' ? 'Unknown (email hidden for privacy)' : '—')
                : (($person = $people->get($row['user_id'])) ? "{$person->name} ({$person->email})" : "Deleted user #{$row['user_id']}"),
        ])->values()->all();
    }

    /** @return array<int, string> the last 200 lines of a log file */
    private function tail(string $file): array
    {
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

        return $lines;
    }

    public function clearLogs(): RedirectResponse
    {
        $deleted = 0;

        foreach (self::securityLogFiles() as $file) {
            abort_if(file_put_contents($file, '') === false, 500, 'Unable to clear the security log.');
            $deleted++;
        }

        return back()->with('status', "Cleared {$deleted} log file(s).");
    }
}
