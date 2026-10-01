<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
    ];

    public function backup(): BinaryFileResponse|JsonResponse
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

        $path = 'backups/edutrack-backup-'.now()->format('Ymd-His').'.json';
        Storage::disk('local')->put($path, json_encode($data, JSON_PRETTY_PRINT));

        return Storage::disk('local')->download($path, basename($path));
    }

    public function archiveReports(): BinaryFileResponse|JsonResponse
    {
        $files = collect(Storage::disk('local')->files('reports'));

        if ($files->isEmpty()) {
            return response()->json(['message' => 'No reports to archive.'], 404);
        }

        $zipPath = storage_path('app/'.uniqid('edutrack-reports-').'.zip');

        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            return response()->json(['message' => 'Unable to create archive.'], 500);
        }

        foreach ($files as $file) {
            $zip->addFile(Storage::disk('local')->path($file), $file);
        }

        $zip->close();

        return response()->download($zipPath, basename($zipPath))->deleteFileAfterSend();
    }

    public function sessions(): JsonResponse
    {
        if (config('session.driver') !== 'database' || ! DB::getSchemaBuilder()->hasTable('sessions')) {
            return response()->json([
                'driver' => config('session.driver'),
                'count' => 0,
                'sessions' => [],
            ]);
        }

        $rows = DB::table('sessions')
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['id', 'user_id', 'ip_address', 'last_activity']);

        $names = DB::table('users')->pluck('name', 'id');

        return response()->json([
            'driver' => 'database',
            'count' => DB::table('sessions')->count(),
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
        $file = storage_path('logs/laravel.log');

        if (! is_file($file)) {
            return response('(no log file)', 200, ['Content-Type' => 'text/plain']);
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES);
        $tail = array_slice($lines === false ? [] : $lines, -200);

        return response(implode("\n", $tail), 200, ['Content-Type' => 'text/plain']);
    }

    public function clearLogs(): RedirectResponse
    {
        $deleted = 0;

        foreach (glob(storage_path('logs/*.log')) ?: [] as $file) {
            if (file_put_contents($file, '') !== false) {
                $deleted++;
            }
        }

        return back()->with('status', "Cleared {$deleted} log file(s).");
    }
}
