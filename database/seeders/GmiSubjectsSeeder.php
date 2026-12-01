<?php

namespace Database\Seeders;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * 21 Diploma in Software Engineering subjects for Sem 1 to Sem 5, spread over the six lecturers.
 * Codes follow the existing "SPG 2443" style (3 letters, a space, 4 digits); the last digit is the credit hours.
 * These are sample subjects, not GMI's official course list.
 *
 * Run: php artisan db:seed --class=GmiSubjectsSeeder
 * A subject whose code already exists is left as it is, so running it twice changes nothing.
 * A lecturer account that cannot be found leaves the subject unassigned (the admin can pick one later).
 */
class GmiSubjectsSeeder extends Seeder
{
    /** @var array<string, string> short key => lecturer email */
    public const LECTURERS = [
        'firdaus' => 'lecturer@edutrack.test',
        'nurulhuda' => 'nurulhuda.ismail82@gmail.com',
        'faizal' => 'faizal.zainuddin76@gmail.com',
        'meiling' => 'meiling.lim85@gmail.com',
        'rajesh' => 'rajesh.krishnan79@gmail.com',
        'rohana' => 'sitirohana.abdullah81@gmail.com',
    ];

    /** @var array<int, array{string, string, int, string, string}> [code, name, credits, semester, lecturer key] */
    public const SUBJECTS = [
        ['SPG 1013', 'Programming Fundamentals', 3, 'Sem 1', 'nurulhuda'],
        ['SPG 1023', 'Computer System Architecture', 3, 'Sem 1', 'faizal'],
        ['MTH 1013', 'Mathematics for Computing', 3, 'Sem 1', 'meiling'],
        ['ENG 1012', 'English for Communication', 2, 'Sem 1', 'rohana'],

        ['SPG 1033', 'Object-Oriented Programming', 3, 'Sem 2', 'nurulhuda'],
        ['SPG 1043', 'Database Systems', 3, 'Sem 2', 'meiling'],
        ['MTH 1023', 'Discrete Mathematics', 3, 'Sem 2', 'meiling'],
        ['GER 1012', 'German Language 1', 2, 'Sem 2', 'rohana'],

        ['SPG 2013', 'Data Structures and Algorithms', 3, 'Sem 3', 'nurulhuda'],
        ['SPG 2023', 'Software Requirements Engineering', 3, 'Sem 3', 'rajesh'],
        ['SPG 2033', 'Data Communication and Networking', 3, 'Sem 3', 'faizal'],
        ['GER 2012', 'German Language 2', 2, 'Sem 3', 'rohana'],

        ['SPG 2053', 'Mobile Application Development', 3, 'Sem 4', 'nurulhuda'],
        ['SPG 2063', 'Software Design and Architecture', 3, 'Sem 4', 'rajesh'],
        ['SPG 2073', 'Software Testing and Quality Assurance', 3, 'Sem 4', 'rajesh'],
        ['SPG 2083', 'Operating Systems', 3, 'Sem 4', 'faizal'],
        ['MPU 2012', 'Penghayatan Etika dan Peradaban', 2, 'Sem 4', 'rohana'],

        ['SPG 3013', 'Cloud Computing', 3, 'Sem 5', 'faizal'],
        ['SPG 3023', 'Information Security', 3, 'Sem 5', 'meiling'],
        ['SPG 3033', 'Software Project Management', 3, 'Sem 5', 'firdaus'],
        ['ENT 3012', 'Fundamentals of Entrepreneurship', 2, 'Sem 5', 'rajesh'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo subjects may only be seeded in the local environment.');
        }

        $lecturerIds = collect(self::LECTURERS)->map(
            fn (string $email) => User::query()->where('email', $email)->where('role', 'lecturer')->first()?->id
        );

        foreach (self::SUBJECTS as [$code, $name, $credits, $semester, $lecturer]) {
            Subject::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'credits' => $credits,
                    'semester' => $semester,
                    'lecturer_id' => $lecturerIds[$lecturer],
                ]
            );
        }
    }
}
