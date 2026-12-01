<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Extra demo accounts: 5 lecturers and 40 students with Malaysian names.
 * Accounts only; the admin puts students into classes and workgroups in Manage Classes / Manage Workgroups.
 *
 * Run: php artisan db:seed --class=MalaysianUsersSeeder
 * Uses whatever Firestore the .env points to (set FIRESTORE_EMULATOR_HOST to try it on the emulator first).
 * Accounts that already exist are left as they are, so running it twice never resets a password or profile.
 */
class MalaysianUsersSeeder extends Seeder
{
    public const PASSWORD = 'password';

    /** @var array<int, array{string, string}> [name, email] */
    public const LECTURERS = [
        ['Nurul Huda binti Ismail', 'nurulhuda.ismail82@gmail.com'],
        ['Ahmad Faizal bin Zainuddin', 'faizal.zainuddin76@gmail.com'],
        ['Lim Mei Ling', 'meiling.lim85@gmail.com'],
        ['Rajesh a/l Krishnan', 'rajesh.krishnan79@gmail.com'],
        ['Siti Rohana binti Abdullah', 'sitirohana.abdullah81@gmail.com'],
    ];

    /** @var array<int, array{string, string}> [name, email] */
    public const STUDENTS = [
        // Malay
        ['Muhammad Aiman bin Rosli', 'aiman.rosli03@gmail.com'],
        ['Ahmad Haziq bin Kamarudin', 'haziqkamarudin05@gmail.com'],
        ['Muhammad Irfan Hakimi bin Azman', 'irfanhakimi2004@gmail.com'],
        ['Amirul Syafiq bin Hamdan', 'amirulsyafiq.h04@gmail.com'],
        ['Danish Iskandar bin Mohd Nor', 'danishiskandar04@gmail.com'],
        ['Mohd Harith bin Saiful', 'harith.saiful22@gmail.com'],
        ['Adam Rayyan bin Zulkifli', 'adamrayyan.zul03@gmail.com'],
        ['Muhammad Luqman bin Ramli', 'luqmanramli0412@gmail.com'],
        ['Nik Muhammad Faris bin Nik Azlan', 'nikfaris04@gmail.com'],
        ['Wan Ahmad Zikri bin Wan Hassan', 'wanzikri03@gmail.com'],
        ['Syed Haikal bin Syed Mustafa', 'syedhaikal.m05@gmail.com'],
        ['Nur Aisyah binti Kamal', 'aisyahkamal04@gmail.com'],
        ['Nurul Izzati binti Hassan', 'izzati.hassan03@gmail.com'],
        ['Siti Nur Batrisyia binti Azhar', 'batrisyiaazhar04@gmail.com'],
        ['Nur Alya Sofea binti Rahman', 'alyasofea05@gmail.com'],
        ['Puteri Nur Qistina binti Megat Fauzi', 'puteriqistina04@gmail.com'],
        ['Nur Farhana binti Yusof', 'farhanayusof.03@gmail.com'],
        ['Aina Sofiya binti Kamil', 'ainasofiya.k04@gmail.com'],
        ['Nur Damia binti Shahrul', 'damiashahrul22@gmail.com'],
        ['Sharifah Nur Insyirah binti Syed Kamal', 'sh.insyirah04@gmail.com'],
        ['Nurin Hanis binti Faizal', 'nurinhanis0503@gmail.com'],
        ['Hani Zulaikha binti Roslan', 'hanizulaikha04@gmail.com'],
        // Chinese
        ['Tan Wei Jie', 'weijie.tan02@gmail.com'],
        ['Lim Jia Hui', 'jiahui.lim04@gmail.com'],
        ['Wong Zhi Hao', 'zhihao.wong03@gmail.com'],
        ['Ong Xin Yi', 'ongxinyi0418@gmail.com'],
        ['Lee Jun Kit', 'junkit.lee05@gmail.com'],
        ['Chong Kai Xuan', 'kaixuanchong04@gmail.com'],
        ['Ng Hui Min', 'ng.huimin03@gmail.com'],
        ['Teh Yong Sheng', 'yongsheng.teh04@gmail.com'],
        ['Goh Pei Shan', 'peishan.goh2004@gmail.com'],
        // Indian
        ['Arjun a/l Subramaniam', 'arjun.subra04@gmail.com'],
        ['Kavitha a/p Raman', 'kavitharaman21@gmail.com'],
        ['Thineshwaran a/l Muthu', 'thinesh.muthu03@gmail.com'],
        ['Priya Dharshini a/p Ganesan', 'priyadharshini.g04@gmail.com'],
        ['Sanjay a/l Ravichandran', 'sanjayravi0405@gmail.com'],
        ['Nisha a/p Selvam', 'nishaselvam03@gmail.com'],
        // Sabah and Sarawak
        ['Jessica anak Jimbun', 'jess.jimbun04@gmail.com'],
        ['Mathew Gimbang', 'mathewgimbang03@gmail.com'],
        ['Clarissa Lajim', 'clarissalajim05@gmail.com'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo accounts may only be seeded in the local environment.');
        }

        foreach (self::LECTURERS as [$name, $email]) {
            $this->account($name, $email, 'lecturer', 'Software Engineering');
        }

        foreach (self::STUDENTS as [$name, $email]) {
            // A student leads a group through workgroups.team_leader_id, so the account role stays team_member.
            $this->account($name, $email, 'team_member', 'Diploma in Software Engineering');
        }
    }

    private function account(string $name, string $email, string $role, string $course): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'role' => $role,
                'password' => self::PASSWORD,
                'institution' => 'German-Malaysian Institute',
                'course' => $course,
            ]
        );
    }
}
