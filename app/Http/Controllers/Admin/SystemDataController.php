<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemDataController extends Controller
{
    private const BACKUP_TABLES = [
        'subjects',
        'workgroups',
        'workgroup_user',
        'tasks',
        'reports',
        'plagiarism_checks',
        'progress_trends',
        'history_events',
        'academic_records',
    ];

    public function backup(): StreamedResponse|JsonResponse
    {
        $data = [
            'generated_at' => now()->toIso8601String(),
            'users' => DB::table('users')
                ->select('id', 'name', 'email', 'institution', 'course', 'role', 'created_at', 'updated_at')
                ->get(),
        ];

        foreach (self::BACKUP_TABLES as $table) {
            $data[$table] = DB::table($table)->get();
        }

        $path = 'backups/edutrack-backup-'.now()->format('Ymd-His').'-'.Str::uuid().'.json';
        $contents = json_encode($data, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        abort_unless(Storage::disk('local')->put($path, $contents), 500, 'Unable to write the system backup.');

        return Storage::disk('local')->download($path, basename($path));
    }

    public function archiveReports(): BinaryFileResponse|JsonResponse
    {
        $files = collect(Storage::disk('local')->allFiles('reports'));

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

        foreach ($files as $file) {
            if (! $zip->addFile(Storage::disk('local')->path($file), $file)) {
                $zip->close();
                @unlink($zipPath);

                return response()->json(['message' => 'Unable to add a report to the archive.'], 500);
            }
        }

        if (! $zip->close()) {
            @unlink($zipPath);

            return response()->json(['message' => 'Unable to finish the report archive.'], 500);
        }

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend();
    }

    public function sessions(): JsonResponse
    {
        if (config('session.driver') !== 'database' || ! DB::getSchemaBuilder()->hasTable('sessions')) {
            return response()->json([
                'status' => 'unavailable',
                'driver' => config('session.driver'),
                'message' => 'Active sessions are only available when the database session driver is enabled.',
                'count' => null,
                'sessions' => [],
            ]);
        }

        $activeSince = now()->subMinutes((int) config('session.lifetime'))->timestamp;
        $rows = DB::table('sessions')
            ->where('last_activity', '>=', $activeSince)
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['id', 'user_id', 'ip_address', 'last_activity']);

        $names = DB::table('users')->pluck('name', 'id');

        return response()->json([
            'status' => 'available',
            'driver' => 'database',
            'count' => DB::table('sessions')->where('last_activity', '>=', $activeSince)->count(),
            'sessions' => $rows->map(fn ($row): array => [
                'id' => substr($row->id, 0, 8),
                'user' => $row->user_id !== null ? ($names[$row->user_id] ?? null) : 'Guest',
                'ip_address' => $row->ip_address,
                'last_activity' => date('Y-m-d H:i:s', (int) $row->last_activity),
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
