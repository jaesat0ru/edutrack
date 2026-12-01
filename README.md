# EduTrack

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)
![Status](https://img.shields.io/badge/status-Final%20Year%20Project-5938d9)

**EduTrack** is a web-based academic progress and team-contribution tracking system. It helps lecturers monitor project groups, helps students keep track of their tasks, deadlines and CGPA goals, and gives administrators the tools to manage subjects, workgroups and system data.

> Developed as a Final Year Project (FYP).

---

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Getting started](#getting-started)
- [Test accounts](#test-accounts)
- [Project structure](#project-structure)
- [Testing](#testing)
- [Team workflow](#team-workflow)
- [Team](#team)

---

## Features

EduTrack has four user roles: **Team Member**, **Team Leader**, **Lecturer** and **Admin**. Each role only sees the pages it is allowed to use (role-based access control).

### Everyone
- Register, log in and log out, with validation (empty forms, duplicate emails, wrong passwords)
- Role-based access: users are blocked from pages that belong to another role

### Students (Team Member and Team Leader)
- **Dashboard** with trends, assigned tasks and deadlines
- **My Tasks**: view assigned tasks and update status, actual hours and completion
- **Contribution**: see each member's contribution, calculated from the actual hours recorded on tasks
- **CGPA Planner**: calculate an estimated GPA and set a CGPA goal
- **History**: a log of notifications and activity, newest first
- **Settings**: update profile details, change password, upload a profile photo, choose notification preferences

### Team Leaders (in addition to the above)
- Create, edit and delete tasks in their workgroup, and assign them to members
- Set due dates and record actual hours
- Rename the workgroup and record progress by date, with a progress trend

### Lecturers
- **Group monitoring dashboard** showing each workgroup's progress, contribution and alerts
- **Subject trend**: progress trend per workgroup in a subject
- **Record student CGPA** for students in their workgroups
- **Generate progress reports** (downloadable)
- **Plagiarism checker**: run a check on an uploaded PDF or an existing report and get a similarity score

### Admins
- Create, update and delete **subjects** and assign lecturers
- Create, update and delete **workgroups**, and add or remove members
- **System data**: download a JSON backup, archive reports (ZIP), view active sessions, view and clear system logs

---

## Tech stack

| Area | Technology |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Frontend | Blade templates, HTML, CSS, vanilla JavaScript |
| Charts | Chart.js |
| Database | Laravel migrations and Eloquent ORM (connection set in `.env`) |
| Local server | `php artisan serve` or Laravel Herd |
| Automated testing | Selenium (Python) |
| Version control | Git and GitHub (feature branches and pull requests) |

---

## Getting started

### Prerequisites

- PHP 8.4 (the version we developed with)
- [Composer](https://getcomposer.org/)
- A database supported by Laravel, configured in `.env`
- Git
- Optional: [Laravel Herd](https://herd.laravel.com/) on Windows and macOS, which bundles PHP and a local web server

### Installation

```bash
# 1. Clone the repository
git clone https://github.com/jaesat0ru/edutrack.git
cd edutrack

# 2. Install PHP dependencies
composer install

# 3. Create your environment file
cp .env.example .env          # on Windows PowerShell: copy .env.example .env

# 4. Generate the app key
php artisan key:generate

# 5. Set your database details in .env, then create the tables
php artisan migrate

# 6. (Optional) Load the test accounts and sample data
php artisan db:seed

# 7. Start the app
php artisan serve
```

Open **http://127.0.0.1:8000** in your browser. With Laravel Herd, the site is also available at `http://edutrack.test`.

> **Important:** your `.env` file and any Firebase key files are **not** stored in the repository. Ask a teammate for the values you need, and **never commit them**.

> **Note:** the *Active sessions* page under Admin > System Data only works when the Firestore session driver is enabled in `.env`.

### After pulling new changes

When teammates add code, run these so your local copy keeps working:

```bash
composer install
php artisan migrate
php artisan view:clear
```

---

## Test accounts

If you ran `php artisan db:seed`, these accounts are available (password for all: `password`):

| Role | Email |
|---|---|
| Admin | `admin@edutrack.test` |
| Lecturer | `lecturer@edutrack.test` |
| Team Leader | `leader@edutrack.test` |
| Team Member | `member@edutrack.test` |

These are for **local development only**. Remove or change them before any real deployment.

---

## Project structure

```
edutrack/
├── app/
│   ├── Http/Controllers/      # Controllers (Admin/, Lecturer/ and student-side)
│   ├── Models/                # Eloquent models (User, Task, Workgroup, Subject, ...)
│   └── Services/              # Business logic (for example contribution calculation)
├── database/
│   ├── migrations/            # Database tables
│   └── seeders/               # Test data
├── docs/                      # Project documentation
├── public/
│   ├── css/                   # Page stylesheets
│   └── images/                # Logos and images
├── resources/views/
│   ├── layouts/               # Shared layouts (navbar and sidebar)
│   ├── auth/                  # Login and sign-up
│   ├── dashboard/             # Student pages
│   ├── lecturer/              # Lecturer pages
│   ├── admin/                 # Admin pages
│   └── tasks/                 # Task pages
├── routes/web.php             # All routes and role middleware
└── selenium_tests/            # Automated browser tests (Python)
```

---

## Testing

We tested the system with **smoke testing** of the main features, in two ways.

### Manual testing
Test cases were written and executed by hand for the main features of each role: authentication, tasks, workgroups, student, lecturer and admin. The test cases and results are documented in the project report.

### Automated testing (Selenium)
Selenium drives a real Chrome browser and repeats the checks automatically. It goes further than the manual tests, for example by checking that users are blocked from other roles' pages.

```bash
# One-time setup
pip install selenium

# 1. In one terminal, start the site
php artisan serve

# 2. In another terminal, run the tests
python selenium_tests/run_tests.py
```

Results are saved in `selenium_tests/results/`:

- `report.html`: the full results table (open it in a browser)
- `test_results.csv`: the same table, for Excel
- `screenshots/`: one screenshot per test

> Tests that create data (such as sign-up and creating tasks) should be run **only against a local database**, never a shared one.

---

## Team workflow

We work in feature branches and merge through pull requests:

1. Update your local copy: `git pull`
2. Create or switch to your branch: `git switch -c your-branch-name`
3. Commit your work with a clear message
4. Push the branch and open a **pull request** into `main`
5. A teammate reviews it before it is merged

Do not commit `.env`, API keys or Firebase credentials.

---

## Team

| Name | Role |
|---|---|
| Adriyana | UI/UX, Blade templates, documentation |
| Aidid | Authentication, manual testing |
| Haziq | Role-based access control |
| Isyraf | Database seeders and test data |
| Airon | Development |

---

## License

This project was created for academic purposes (Final Year Project).
