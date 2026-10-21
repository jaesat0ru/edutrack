# EduTrack Schema Reference

## Storage

Every record below is a Firestore document. There are no SQL domain tables. Headings keep the original table names because the code still refers to them (validation rules such as `exists:users,id` are resolved against Firestore by `App\Support\DocumentPresenceVerifier`).

| Name | Firestore collection |
|---|---|
| users | `app_users` |
| subjects | `app_subjects` |
| course classes | `app_course_classes` |
| workgroups (with member and roster ID arrays) | `app_workgroups` |
| tasks | `workgroup_tasks` |
| task_submissions / task_comments / task_activity_logs | `task_submissions`, `task_comments`, `task_activity_logs` |
| reports | `app_reports` |
| plagiarism_checks | `app_plagiarism_checks` |
| progress_trends | `app_progress_trends` |
| history_events | `app_history_events` |
| academic_records | `app_academic_records` |
| sessions / password reset tokens | `app_sessions`, `app_password_reset_tokens` |
| numeric ID counters | `counters` |

IDs of the `app_*` collections are integers kept in `counters`. Task, submission, comment and log IDs are Firestore auto-IDs (strings).

### users

Stores authenticated users and their application role. The agreed role values are `admin`, `lecturer`, `team_leader`, and `team_member`.

Public student signup always creates a `team_member`; students cannot choose or self-assign `team_leader`. Lecturers can assign team leader status while assigning tasks to a group. Both student roles use the student option on the login page.

### subjects

Stores subject code, name, optional description, assigned lecturer, credit count, and semester.

### workgroups

Also stores `final_report_id` (the final PDF submitted by the team leader, a row in `reports`) and `finalized_at` (set when the final file is submitted; tasks of a finalized workgroup are read-only until the lecturer assigns a new task).

Belongs to a subject. It may reference one lecturer and one team leader. Its team members are stored as an array of user IDs (`member_ids`), not a pivot table.

### tasks

Also stores `requires_proof` (boolean). Tasks assigned through the lecturer flow or created by the team leader need leader-approved proof before they count toward contribution. Older tasks keep the old rules. **Firestore is the source of truth for tasks** (collection `workgroup_tasks`; submissions, comments and activity logs are in `task_submissions`, `task_comments`, `task_activity_logs`). The old SQL `tasks`/`task_*` tables are no longer used by the app.

A task belongs to a workgroup and may be assigned to one user through `assigned_to` (both stored as strings). The leader designation is per task and does not change the student's account role; the designated leader must be among that task's assigned members.
### task_submissions

Proof of work uploaded for a task: `task_id`, `user_id`, optional `file_path` + `original_name` (stored on the disk named by `UPLOADS_DISK` under `submissions/{task_id}`), optional `link`, `note`, `status` (`submitted`, `approved`, `rejected`), `review_note`, `reviewed_by`, `reviewed_at`. A task counts toward contribution only when it has an approved submission (for tasks with `requires_proof = true`).

### task_comments

Short comments on a task: `task_id`, `user_id`, `body`.

### reports

Belongs to a workgroup and may reference the user who generated it through `generated_by`.

### plagiarism_checks

Belongs to a report and stores similarity results and optional JSON details.

### progress_trends

Belongs to a workgroup and stores a dated completion percentage.

### academic_records

Stores dated CGPA snapshots for a student. The pair `user_id` and `recorded_at` is unique, so a lecturer's same-day correction updates that day's snapshot. A nullable integer `semester` (1-8) holds the student's own per-semester CGPA result; one record per student and semester is kept by `CgpaController`.

### history_events

Belongs to a user (optionally a workgroup) and stores one entry of the Academic History Log: `type` (deadline, plagiarism, cgpa, report, contribution, academic_risk), `title`, and `message`.

### workgroup membership

Members are the `member_ids` array on the workgroup document.

## User settings columns

`app_users` documents also store `is_active` (boolean, default true; false blocks sign-in), `cgpa_goal` (decimal, nullable) and the notification preferences `notify_deadlines`, `notify_plagiarism`, `notify_contribution`, `notify_academic_risk`, `notify_email` (booleans, default true, set by `User::defaults()`). `extracted_text` on a report caches the plain text of an uploaded report for similarity checks.

## Relationships

- `Subject` has many `Workgroup` records.
- `Subject` may belong to a lecturer.
- `Workgroup` belongs to `Subject`, `User` as lecturer, and `User` as team leader.
- `Workgroup` lists its member `User` IDs.
- `Workgroup` has many `Task`, `Report`, and `ProgressTrend` records.
- `Task` belongs to `Workgroup` and its assigned `User`.
- `Report` belongs to `Workgroup` and its generating `User`, and has one `PlagiarismCheck`.
- `PlagiarismCheck` belongs to `Report`.
- `ProgressTrend` belongs to `Workgroup`.
- `AcademicRecord` belongs to a student `User`.

## Academic-risk thresholds

A student is marked `At Risk` when any trigger is met: CGPA drops by at least 0.20 points between the two latest records; at least two assigned tasks are overdue and incomplete; or the student's contribution is below 25% while they have assigned work. These risk details are included in the lecturer workgroup monitoring response under `members[].academic_risk`, with a summary in `alerts[]`.