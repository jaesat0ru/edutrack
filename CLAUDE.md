# EduTrack rules (read before every task)

Stack: Laravel + Blade + plain CSS (public/css). Do NOT add new frameworks, npm packages or composer packages unless I ask.

Roles: admin, lecturer, team_leader, team_member. A team leader is decided per workgroup (`workgroups.team_leader_id`); the account role of a student can stay `team_member`. Every route must have auth + role middleware (see routes/web.php and docs/authorization-matrix.md). Every new action needs a Policy/Gate check. A user must never see or edit another group's data.

Data: Firestore is the source of truth for users (`app_users`, login through the `firestore` auth provider), subjects (`app_subjects`), classes (`app_course_classes`), workgroups (`app_workgroups`) tasks, reports (`app_reports`), plagiarism checks (`app_plagiarism_checks`), progress trends (`app_progress_trends`), history events (`app_history_events`) and academic records (`app_academic_records`). These models extend `App\Models\Document` and use repositories under `App\Repositories`. Sessions (`SESSION_DRIVER=firestore`, collection `app_sessions`, `App\Session\FirestoreSessionHandler`) and password reset tokens (`app_password_reset_tokens`, broker driver `firestore`) also live in Firestore. MySQL is no longer read for domain data, sessions or reset tokens; only `CACHE_STORE` and `QUEUE_CONNECTION` still default to the database tables; the old SQL domain tables are unused but kept until the final cleanup stage. The SQL-to-Firestore mirror was removed. Student tasks, task submissions, task comments and task activity logs live in Firestore (collections `workgroup_tasks`, `task_submissions`, `task_comments`, `task_activity_logs`) behind `App\Repositories\TaskRepository` / `TaskChildRepository`; they are the source of truth for those records. There are no legacy mirror collections; Firestore uses REST transport (see AppServiceProvider). Uploaded files use the disks in `config('filesystems.uploads')` (private) and `uploads_public` (profile photos); never hardcode `'local'`/`'public'` in code.

UI rules:
- Extend resources/views/layouts/app.blade.php for student pages, layouts/admin.blade.php for admin.
- Reuse existing CSS classes (card, card__title, data-table, page-title, not-ready). NEVER edit existing files in public/css. Put new styles in public/css/edutrack-ui.css (or a new file).
- Match the Figma screen I attach. Same colours, spacing, wording.
- Every page needs: empty state message, validation errors shown, success message.

Working rules:
- Make the smallest change that does the job. Do NOT refactor, rename routes, rename tables or touch unrelated files.
- Never edit old migrations. Add a new migration.
- Before changing anything: list the files you will change and wait for my OK.
- After changing: write or update a PHPUnit test, run `php artisan test`, and tell me the result honestly. If a test fails, say so. Do not hide or delete failing tests.
- If you are not sure, ask me. Do not guess.
