<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\SystemDataController;
use App\Models\User;
use App\Session\SessionRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    /** How far back "Login activity" looks in the security log. */
    private const ACTIVITY_DAYS = 14;

    public function show(Request $request): View
    {
        return view('dashboard.settings', [
            'loginActivity' => $this->recentSignIns($request->user()),
            'signedInDevices' => $this->signedInDevices($request),
        ]);
    }

    /**
     * The user's own sign-ins and failed sign-ins from the security log, newest first.
     * Failed attempts only store a fingerprint of the email, so they are matched the same way.
     *
     * @return array<int, array{time: Carbon, failed: bool}>
     */
    private function recentSignIns(User $user): array
    {
        $fingerprint = hash_hmac('sha256', mb_strtolower($user->email), (string) config('app.key'));
        $rows = [];

        for ($day = 0; $day < self::ACTIVITY_DAYS; $day++) {
            $file = SystemDataController::securityLogFile(now()->subDays($day)->format('Y-m-d'));

            if (! is_file($file)) {
                continue;
            }

            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                if (! preg_match('/^\[(?<time>[^\]]+)\]\s+\S+\.[A-Z]+:\s+(?<event>login_succeeded|login_failed)\s*(?<context>\{.*\})?/', $line, $m)) {
                    continue;
                }

                $context = json_decode($m['context'] ?? '', true) ?: [];
                $failed = $m['event'] === 'login_failed';
                $mine = $failed
                    ? hash_equals($fingerprint, (string) ($context['email_fingerprint'] ?? ''))
                    : (int) ($context['user_id'] ?? 0) === (int) $user->id;

                if ($mine) {
                    $rows[] = ['time' => Carbon::parse($m['time']), 'failed' => $failed];
                }
            }
        }

        return collect($rows)->sortByDesc('time')->take(8)->values()->all();
    }

    /**
     * Browsers where this account is signed in right now.
     *
     * @return array<int, array{device: string, last_active: Carbon, current: bool}>
     */
    private function signedInDevices(Request $request): array
    {
        $since = now()->subMinutes((int) config('session.lifetime'))->timestamp;

        return collect(app(SessionRepository::class)->active($since, 200))
            ->filter(fn (array $row): bool => (int) ($row['user_id'] ?? 0) === (int) $request->user()->id)
            ->map(fn (array $row): array => [
                'device' => $this->deviceName((string) ($row['user_agent'] ?? '')),
                'last_active' => Carbon::createFromTimestamp((int) $row['last_activity'], config('app.timezone')),
                'current' => $row['id'] === $request->session()->getId(),
            ])
            ->values()
            ->all();
    }

    private function deviceName(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') => 'Opera',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'A browser',
        };

        $system = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iPhone / iPad',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'Mac',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'an unknown device',
        };

        return "{$browser} on {$system}";
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'institution' => ['nullable', 'string', 'max:255'],
            'course' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = \Illuminate\Support\Facades\Hash::make($validated['password']);
        }

        $user->update($validated);

        return back()->with('status', 'Profile updated successfully.');
    }

    public function updateAlerts(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notify_deadlines' => ['boolean'],
            'notify_plagiarism' => ['boolean'],
            'notify_contribution' => ['boolean'],
            'notify_academic_risk' => ['boolean'],
            'notify_email' => ['boolean'],
            'email_alerts' => ['boolean'],
        ]);

        $request->user()->update($validated);

        return back()->with('status', 'Notification preferences updated.');
    }
}
