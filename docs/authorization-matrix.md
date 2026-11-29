# EduTrack Authorization Matrix

The `role` middleware is the server-side access boundary. Blade views may hide controls for usability, but route middleware must enforce every permission.

| Capability | Team Member | Team Leader | Lecturer | Admin |
|---|---:|---:|---:|---:|
| View academic-progress dashboard | Yes | Yes | No | No |
| Manage personal tasks | Yes | Yes | No | No |
| View academic progress | Yes | Yes | No | No |
| Assign, update, and delete workgroup tasks | No | Yes (own workgroup only) | No | No |
| Manage workgroup | No | Yes (own workgroup only) | No | No |
| Manage workgroup progress | No | Yes (own workgroup only) | No | No |
| Upload proof of work for own task | Yes | Yes | No | No |
| Review proof (approve / request redo) | No | Yes (own workgroup only) | No | No |
| Delete own proof upload (only while waiting for review, group not locked) | Yes | Yes | No | No |
| Submit the final group PDF | No | Yes (own workgroup only, all parts approved) | No | No |
| Reopen a submitted final PDF (unlocks the group; old PDF is kept) | No | No | Own workgroups | No |
| Download a proof file | Own file only | Own workgroup | Own workgroups | No |
| Download the final group PDF | Own workgroup | Own workgroup | Own workgroups | No |
| Comment on a task | Own task | Own workgroup | Own workgroups | No |
| Delete a comment | Own comments only | Own comments only | Own comments only | No |
| Create workgroups, assign tasks and choose the team leader | No | No | Yes | No (manages accounts only) |
| Manage academic monitoring | No | No | Yes | No |
| Generate analytics and reports | No | No | Yes | No |
| Detect plagiarism | No | No | Yes | No |
| Generate progress report | No | No | Yes | No |
| View subject trend | No | No | Yes | No |
| Manage classes (create / edit / delete a subject's classes) | No | No | No | Yes |
| Browse own subjects, classes and groups (incl. empty classes assigned to them) | No | No | Own only | No |
| Manage system data | No | No | No | Yes |
| Manage users (JSON endpoints) | No | No | No | Yes |

## Who is the team leader?

The team leader is decided **per workgroup** (`workgroups.team_leader_id`). The lecturer chooses the leader when assigning a task, and the student's account role stays `team_member`. Routes allow both student roles, and `WorkgroupPolicy::lead` / `TaskPolicy` decide what a person may do in each workgroup. The leader's own task is reviewed by the leader.

## Admin user-management endpoints

The admin-only JSON endpoints support listing (paginated), viewing, creating, updating, and deleting users under `/admin/api/users`. Passwords are write-only, hashed by the user model, and never included in responses. User deletion is rejected when academic or workgroup records still depend on that user; self-deletion and removal/demotion of the last administrator are also rejected.

## Daily alerts address (the one route without login)

`GET /cron/daily-alerts/{token}` runs the daily deadline reminders and risk alerts. The host runs no scheduler, so an outside service (cron-job.org) opens this address once a day. It has no `auth` or `role` middleware on purpose; instead:

- the `{token}` must equal the secret `CRON_TOKEN` (compared with `hash_equals`), and the address answers `404` when the token is wrong or when `CRON_TOKEN` is missing or shorter than 32 characters;
- it runs at most once per day (a cache lock), so repeated calls never send double alerts;
- it is rate limited (`throttle:10,1`) and returns only counts, never user data.

## Middleware usage

```php
Route::middleware(['auth', 'role:lecturer'])->group(function () {
    // Lecturer-only academic monitoring and reporting routes
});
```

Unauthorized authenticated users receive HTTP `403` with the message `Access denied.`. Guests are handled by Laravel's existing `auth` middleware and redirected to the login route.