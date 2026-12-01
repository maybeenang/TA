<?php

namespace Database\Seeders;

use App\Enums\ReportStatusEnum;
use App\Enums\RolesEnum;
use App\Models\AcademicYear;
use App\Models\AttendanceAndActivity;
use App\Models\ClassRoom;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\Fakultas;
use App\Models\Grade;
use App\Models\GradeComponent;
use App\Models\GradeScale;
use App\Models\Lecturer;
use App\Models\ProgramStudi;
use App\Models\Quistionnaire;
use App\Models\Report;
use App\Models\ReportLecturers;
use App\Models\Signature;
use App\Models\Student;
use App\Models\StudentClassroom;
use App\Models\StudentGrade;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/** Synthetic demo data for disposable local and testing databases only. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('DemoSeeder is restricted to local and testing environments.');
        }

        Model::withoutEvents(function () {
            DB::transaction(function () {
                $statuses = [];
                foreach (ReportStatusEnum::cases() as $status) {
                    $statuses[$status->value] = \App\Models\ReportStatus::firstOrCreate(['name' => $status->value]);
                }
                foreach (RolesEnum::cases() as $role) {
                    Role::findOrCreate($role->value, 'web');
                }

                $faculty = Fakultas::firstOrCreate(['name' => 'Fakultas Teknologi Demo']);
                $program = ProgramStudi::firstOrCreate([
                    'name' => 'Program Studi Informatika Demo',
                ], ['fakultas_id' => $faculty->id]);

                foreach (['tahun_akademik' => 'Tahun Akademik', 'pengguna' => 'Pengguna', 'kelas' => 'Kelas', 'mahasiswa' => 'Mahasiswa'] as $key => $name) {
                    $program->settings()->firstOrCreate(['key' => $key], ['name' => $name, 'is_shown' => true]);
                }

                $accounts = [
                    ['admin', 'Admin Demo', RolesEnum::ADMIN],
                    ['pengajar', 'Dosen Demo', RolesEnum::TENAGAPENGAJAR],
                    ['kaprodi', 'Kaprodi Demo', RolesEnum::KAPRODI],
                    ['gkmp', 'GKMP Demo', RolesEnum::GKMP],
                    ['superadmin', 'Super Admin Demo', RolesEnum::SUPERADMIN],
                ];
                $lecturers = [];
                foreach ($accounts as $index => [$key, $name, $role]) {
                    $user = User::firstOrCreate(['email' => "$key@demo.example.test"], [
                        'name' => $name,
                        'password' => env('DEMO_SEED_PASSWORD', 'local-demo-only'),
                        'program_studi_id' => $program->id,
                        'email_verified_at' => now(),
                    ]);
                    $user->assignRole($role->value);
                    $lecturers[$key] = Lecturer::firstOrCreate(['user_id' => $user->id], ['nip' => sprintf('DEMO%05d', $index + 1)]);
                }

                // Clearly labeled synthetic images, not actual signatures.
                $signatures = [];
                foreach (['kaprodi', 'gkmp'] as $key) {
                    $filename = "demo-$key.png";
                    if (! Storage::disk('public')->exists("signatures/$filename")) {
                        $image = imagecreatetruecolor(180, 50);
                        $white = imagecolorallocate($image, 255, 255, 255);
                        $black = imagecolorallocate($image, 30, 30, 30);
                        imagefill($image, 0, 0, $white);
                        imagestring($image, 5, 12, 17, 'DEMO - '.strtoupper($key), $black);
                        ob_start();
                        imagepng($image);
                        $bytes = ob_get_clean();
                        imagedestroy($image);
                        Storage::disk('public')->put("signatures/$filename", $bytes);
                    }
                    $signatures[$key] = Signature::firstOrCreate(
                        ['user_id' => $lecturers[$key]->user_id, 'path' => $filename],
                        ['name' => 'Demo '.strtoupper($key)]
                    );
                }

                $year = (int) now()->year;
                $secondHalf = now()->month >= 7;
                $currentYear = AcademicYear::firstOrCreate([
                    'name' => $secondHalf ? "$year/".($year + 1) : ($year - 1)."/$year",
                    'semester' => $secondHalf ? 'Ganjil' : 'Genap',
                ], [
                    'start_date' => now()->startOfYear()->addMonths($secondHalf ? 6 : 0)->toDateString(),
                    'end_date' => now()->startOfYear()->addMonths($secondHalf ? 6 : 0)->addMonths(6)->subDay()->toDateString(),
                ]);
                $previousYear = AcademicYear::firstOrCreate([
                    'name' => ($year - 1)."/$year",
                    'semester' => $secondHalf ? 'Genap' : 'Ganjil',
                ], [
                    'start_date' => $secondHalf ? now()->startOfYear()->toDateString() : now()->subYear()->startOfYear()->addMonths(6)->toDateString(),
                    'end_date' => $secondHalf ? now()->startOfYear()->addMonths(6)->subDay()->toDateString() : now()->subYear()->endOfYear()->toDateString(),
                ]);

                $names = ['Aditya Pratama', 'Amara Putri', 'Bagas Saputra', 'Citra Lestari', 'Dimas Ramadhan', 'Dinda Permata', 'Farhan Maulana', 'Fitri Wulandari', 'Galih Prakoso', 'Hana Safitri', 'Indra Kurniawan', 'Intan Maharani', 'Jaka Purnama', 'Kirana Sari', 'Larasati Putri', 'Maya Anggraini', 'Nadia Rahma', 'Naufal Hakim', 'Putri Ananda', 'Raka Prasetyo', 'Rani Oktavia', 'Rizky Firmansyah', 'Sinta Amelia', 'Yoga Permana'];
                $students = [];
                foreach ($names as $index => $name) {
                    $students[] = Student::firstOrCreate(['nim' => sprintf('DEMO%04d', $index + 1)], [
                        'name' => $name,
                        'program_studi_id' => $program->id,
                    ]);
                }

                $courses = [
                    ['DEMO101', 'Algoritma dan Pemrograman', '3'],
                    ['DEMO102', 'Basis Data', '3'],
                    ['DEMO103', 'Rekayasa Perangkat Lunak', '3'],
                    ['DEMO104', 'Pemrograman Web', '3'],
                    ['DEMO105', 'Jaringan Komputer', '3'],
                    ['DEMO106', 'Interaksi Manusia dan Komputer', '2'],
                ];
                $states = [ReportStatusEnum::DRAFT, ReportStatusEnum::DIKIRIM, ReportStatusEnum::TERVERIFIKASI, ReportStatusEnum::DITOLAK];
                $components = ['Tugas' => 0.25, 'Kuis' => 0.15, 'UTS' => 0.25, 'UAS' => 0.35];
                $scales = [ ['A', 85, 100, 4], ['AB', 75, 84, 3.5], ['B', 65, 74, 3], ['BC', 55, 64, 2.5], ['C', 45, 54, 2], ['D', 25, 44, 1], ['E', 0, 24, 0] ];

                foreach ($courses as $index => [$code, $name, $credit]) {
                    $course = Course::firstOrCreate(['code' => $code], ['name' => $name, 'credit' => $credit, 'program_studi_id' => $program->id]);
                    $classroom = ClassRoom::firstOrCreate([
                        'course_id' => $course->id, 'academic_year_id' => $currentYear->id, 'name' => 'RA',
                    ], ['lecturer_id' => $lecturers['pengajar']->id, 'mode' => 'offline', 'schedule' => 'Senin 08.00']);
                    $state = $states[$index % count($states)];
                    $report = Report::firstOrCreate(['class_room_id' => $classroom->id], [
                        'report_status_id' => $statuses[$state->value]->id,
                        'responsible_lecturer' => $lecturers['pengajar']->id,
                        'teaching_methods' => 'Perkuliahan, diskusi, latihan, dan proyek kelompok.',
                        'self_evaluation' => 'Mahasiswa aktif mengikuti diskusi dan latihan.',
                        'follow_up_plan' => 'Menambah latihan terstruktur untuk materi berikutnya.',
                        'verified_at' => $state === ReportStatusEnum::TERVERIFIKASI ? now()->subDays(5) : null,
                        'signature_kaprodi_id' => $state === ReportStatusEnum::TERVERIFIKASI ? $signatures['kaprodi']->id : null,
                        'signature_gkmp_id' => $state === ReportStatusEnum::TERVERIFIKASI ? $signatures['gkmp']->id : null,
                        'verifikator_kaprodi' => $state === ReportStatusEnum::TERVERIFIKASI ? $lecturers['kaprodi']->user_id : null,
                        'verifikator_gkmp' => $state === ReportStatusEnum::TERVERIFIKASI ? $lecturers['gkmp']->user_id : null,
                        'note' => $state === ReportStatusEnum::DITOLAK ? 'Mohon lengkapi penjelasan hasil evaluasi.' : null,
                    ]);
                    ReportLecturers::firstOrCreate(['report_id' => $report->id, 'lecturer_id' => $lecturers['pengajar']->id]);

                    for ($week = 1; $week <= 16; $week++) {
                        AttendanceAndActivity::firstOrCreate(['report_id' => $report->id, 'week' => $week], [
                            'meeting_name' => "Pertemuan $week", 'student_present' => 20 + ($week % 5), 'student_active' => 12 + ($week % 8),
                        ]);
                    }
                    for ($number = 1; $number <= 3; $number++) {
                        Cpmk::firstOrCreate(['report_id' => $report->id, 'code' => "CPMK$number"], [
                            'description' => "Mahasiswa mampu menerapkan konsep $name pada latihan $number.",
                            'criteria' => 'Ketepatan, pemahaman, dan penerapan', 'average_score' => 75 + $number,
                        ]);
                    }
                    foreach ($scales as [$letter, $min, $max, $score]) {
                        GradeScale::firstOrCreate(['report_id' => $report->id, 'letter' => $letter], ['min_score' => $min, 'max_score' => $max, 'score' => $score]);
                    }
                    foreach (['Materi disampaikan dengan jelas.', 'Latihan membantu memahami materi.', 'Umpan balik diberikan tepat waktu.'] as $statement) {
                        Quistionnaire::firstOrCreate(['report_id' => $report->id, 'statement' => $statement], [
                            'strongly_agree' => 45, 'agree' => 40, 'disagree' => 10, 'strongly_disagree' => 5,
                        ]);
                    }
                    $gradeComponents = [];
                    foreach ($components as $component => $weight) {
                        $gradeComponents[] = GradeComponent::firstOrCreate(['report_id' => $report->id, 'name' => $component], ['weight' => $weight]);
                    }
                    foreach ($students as $studentIndex => $student) {
                        StudentClassroom::firstOrCreate(['student_id' => $student->id, 'class_room_id' => $classroom->id]);
                        $score = 65 + (($studentIndex * 7 + $index * 3) % 31);
                        $letter = $score >= 85 ? 'A' : ($score >= 75 ? 'AB' : 'B');
                        $grade = Grade::firstOrCreate(['student_id' => $student->id, 'class_room_id' => $classroom->id, 'report_id' => $report->id], ['total_score' => $score, 'letter' => $letter]);
                        foreach ($gradeComponents as $component) {
                            StudentGrade::firstOrCreate(['grade_id' => $grade->id, 'grade_component_id' => $component->id], ['score' => $score]);
                        }
                    }
                }

                // Include a prior semester so filters are useful in the demo.
                $course = Course::where('code', 'DEMO101')->firstOrFail();
                $oldClass = ClassRoom::firstOrCreate(['course_id' => $course->id, 'academic_year_id' => $previousYear->id, 'name' => 'RA'], ['lecturer_id' => $lecturers['pengajar']->id, 'mode' => 'offline']);
                Report::firstOrCreate(['class_room_id' => $oldClass->id], ['report_status_id' => $statuses[ReportStatusEnum::DRAFT->value]->id, 'responsible_lecturer' => $lecturers['pengajar']->id]);
            });
        });

        Cache::forget('current_academic_year');
        Cache::forget('all_academic_years');
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
