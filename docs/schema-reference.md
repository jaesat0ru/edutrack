# EduTrack Schema Reference

## Tables

> The application currently reads and writes its operational data through Laravel's SQL/Eloquent layer. Firestore demo fixtures are seeded separately and are not yet used by login or application workflows. Do not treat Firestore as the production source of truth until the repository and authentication migration is complete.

### users

Stores authenticated users and their application role. The agreed role values are `admin`, `lecturer`, `team_leader`, and `team_member`.

Public student signup always creates a `team_member`; students cannot choose or self-assign `team_leader`. Lecturers can assign team leader status while assigning tasks to a group. Both student roles use the student option on the login page.

### subjects

Stores subject code, name, optional description, assigned lecturer, credit count, and semester.

### workgroups

Also stores `final_report_id` (the final PDF submitted by the team leader, a row in `reports`) and `finalized_at` (set when the final file is submitted; tasks of a finalized workgroup are read-only until the lecturer assigns a new task).

Belongs to a subject. It may reference one lecturer and one team leader, and has many team members through `workgroup_user`.
Lecturer-created workgroups are also stored in Firestore as
`workgroups/sql-{id}`, with `workgroup_id`, `name`, a subject object and subject ID,
student records and IDs, and the creating `lecturer_id`.

### tasks

Also stores `requires_proof` (boolean). Tasks assigned through the lecturer flow or created by the team leader need leader-approved proof before they count toward contribution. Older tasks keep the old rules. **MySQL is the source of truth for tasks**; the lecturer flow writes the SQL rows first and mirrors to Firestore afterwards.

The SQL task table belongs to a workgroup and may be assigned to one user
through `assigned_to`. Lecturer-created Firestore task documents are stored in
the top-level `tasks/{taskId}` collection. Each document stores `task_id`,
`title`, ISO-8601 `due_date` or null, and `assigned_to` (an array of student
records with student ID, name, email, and task-specific role). Compatibility
fields `task_name`, `deadline`, `members`, `member_ids`, `team_leader_id`, and
`team_leader` are also written, along with `status` and workgroup metadata. The
leader designation is per task and does not change the student's account role;
the designated leader must be among that task's assigned members. The lecturer
form's Task name entry is stored as `title`, and its student picker filters the
selected workgroup's students by typed name. Existing documents from the former
top-level `Tasks` collection can be moved into a workgroup's nested `tasks`
subcollection with `php artisan firestore:tasks-to-workgroups --force`.

### task_submissions

Proof of work uploaded for a task: `task_id`, `user_id`, optional `file_path` + `original_name` (stored on the private `local` disk under `submissions/{task_id}`), optional `link`, `note`, `status` (`submitted`, `approved`, `rejected`), `review_note`, `reviewed_by`, `reviewed_at`. A task counts toward contribution only when it has an approved submission (for tasks with `requires_proof = true`).

### task_comments

Short comments on a task: `task_id`, `user_id`, `body`.

### reports

Belongs to a workgroup and may reference the user who generated it through `generated_by`.

### plagiarism_checks

Belongs to a report and stores similarity results and optional JSON details.

### progress_trends

Belongs to a workgroup and stores a dated completion percentage.

### academic_records

Stores dated CGPA snapshots for a student. The pair `user_id` and `recorded_at` is unique, so a lecturer's same-day correction updates that day's snapshot.

### history_events

Belongs to a user (optionally a workgroup) and stores one entry of the Academic History Log: `type` (deadline, plagiarism, cgpa, report, contribution, academic_risk), `title`, and `message`.

### workgroup_user

Pivot table connecting users to workgroups as team members. The pair `workgroup_id` and `user_id` is unique.

## User settings columns

`users` also stores `cgpa_goal` (decimal, nullable) and the notification preferences `notify_deadlines`, `notify_plagiarism`, `notify_contribution`, `notify_academic_risk`, `notify_email` (booleans). `reports.extracted_text` caches the plain text of an uploaded report for similarity checks.

## Relationships

- `Subject` has many `Workgroup` records.
- `Subject` may belong to a lecturer.
- `Workgroup` belongs to `Subject`, `User` as lecturer, and `User` as team leader.
- `Workgroup` belongs to many `User` records as members.
- `Workgroup` has many `Task`, `Report`, and `ProgressTrend` records.
- `Task` belongs to `Workgroup` and its assigned `User`.
- `Report` belongs to `Workgroup` and its generating `User`, and has one `PlagiarismCheck`.
- `PlagiarismCheck` belongs to `Report`.
- `ProgressTrend` belongs to `Workgroup`.
- `AcademicRecord` belongs to a student `User`.

## Academic-risk thresholds

A student is marked `At Risk` when any trigger is met: CGPA drops by at least 0.20 points between the two latest records; at least two assigned tasks are overdue and incomplete; or the student's contribution is below 25% while they have assigned work. These risk details are included in the lecturer workgroup monitoring response under `members[].academic_risk`, with a summary in `alerts[]`.