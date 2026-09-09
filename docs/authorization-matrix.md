# EduTrack Authorization Matrix

The `role` middleware is the server-side access boundary. Blade views may hide controls for usability, but route middleware must enforce every permission.

| Capability | Team Member | Team Leader | Lecturer | Admin |
|---|---:|---:|---:|---:|
| View academic-progress dashboard | Yes | Yes | No | No |
| Manage personal tasks | Yes | No | No | No |
| View academic progress | Yes | Yes | No | No |
| Assign, update, and delete workgroup tasks | No | Yes | No | No |
| Manage workgroup | No | Yes | No | No |
| Manage workgroup progress | No | Yes | No | No |
| Manage academic monitoring | No | No | Yes | No |
| Generate analytics and reports | No | No | Yes | No |
| Detect plagiarism | No | No | Yes | No |
| Generate progress report | No | No | Yes | No |
| View subject trend | No | No | Yes | No |
| Manage system data | No | No | No | Yes |

## Middleware usage

```php
Route::middleware(['auth', 'role:lecturer'])->group(function () {
    // Lecturer-only academic monitoring and reporting routes
});
```

Unauthorized authenticated users receive HTTP `403` with the message `Access denied.`. Guests are handled by Laravel's existing `auth` middleware and redirected to the login route.