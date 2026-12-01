<?php

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Report;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

it('creates consistent demo data and can be run twice without duplicates', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe(5)
        ->and(DB::table('courses')->count())->toBe(6)
        ->and(DB::table('class_rooms')->count())->toBe(7)
        ->and(DB::table('students')->count())->toBe(24)
        ->and(Report::count())->toBe(7)
        ->and(Grade::count())->toBe(144)
        ->and(DB::table('student_grades')->count())->toBe(576)
        ->and(DB::table('attendance_and_activity')->count())->toBe(96);

    $activeYear = app(\App\Services\AcademicYearService::class)->getCurrentAcademicYear();
    expect($activeYear)->toBeInstanceOf(AcademicYear::class)
        ->and($activeYear->classRooms()->count())->toBe(6)
        ->and(Report::with('reportStatus')->get()->pluck('reportStatus.name')->unique()->sort()->values()->all())
        ->toBe(['dikirim', 'ditolak', 'draft', 'terverifikasi']);

    foreach (Report::whereHas('classRoom', fn ($query) => $query->where('academic_year_id', $activeYear->id))->get() as $report) {
        expect($report->grades()->count())->toBe(24)
            ->and($report->gradeComponents()->count())->toBe(4)
            ->and((float) $report->gradeComponents()->sum('weight'))->toBe(1.0)
            ->and($report->attendanceAndActivities()->count())->toBe(16);
    }

    $verified = Report::whereHas('reportStatus', fn ($query) => $query->where('name', 'terverifikasi'))->firstOrFail();
    expect($verified->signatureKaprodi)->not->toBeNull()
        ->and($verified->signatureGkmp)->not->toBeNull()
        ->and($verified->verifikator_kaprodi)->not->toBeNull()
        ->and($verified->verifikator_gkmp)->not->toBeNull()
        ->and(\Illuminate\Support\Facades\Storage::disk('public')->exists('signatures/'.$verified->signatureKaprodi->path))->toBeTrue()
        ->and(\Illuminate\Support\Facades\Storage::disk('public')->exists('signatures/'.$verified->signatureGkmp->path))->toBeTrue();
});

it('shows the lecturer dashboard counts in the correct order', function () {
    $this->seed(DemoSeeder::class);
    $this->withoutVite();

    $response = $this->actingAs(User::where('email', 'pengajar@demo.example.test')->firstOrFail())->get('/');

    $response->assertOk();
    $response->assertSeeInOrder(['6', 'Jumlah Laporan', '5', 'Laporan Belum Selesai', '1', 'Laporan Sudah Selesai']);
});

it('does not mark missing report sections as complete', function () {
    $this->seed(DemoSeeder::class);

    $report = Report::whereDoesntHave('cpmks')->firstOrFail();
    $progress = $report->progres();

    expect($progress['metodeEvaluasi'])->toBeFalse()
        ->and($progress['presensiDanKeaktifan'])->toBeFalse()
        ->and($progress['penilaianMahasiswa'])->toBeFalse();
});

it('marks filled report sections complete but rejects incomplete rows', function () {
    $this->seed(DemoSeeder::class);

    $report = Report::has('cpmks')->firstOrFail();
    $progress = $report->progres();
    expect($progress['metodeEvaluasi'])->toBeTrue()
        ->and($progress['presensiDanKeaktifan'])->toBeTrue()
        ->and($progress['penilaianMahasiswa'])->toBeTrue();

    $report->cpmks()->first()->update(['description' => null]);
    $report->attendanceAndActivities()->first()->update(['student_present' => null]);
    $report->grades()->first()->update(['letter' => null]);

    $progress = $report->fresh()->progres();
    expect($progress['metodeEvaluasi'])->toBeFalse()
        ->and($progress['presensiDanKeaktifan'])->toBeFalse()
        ->and($progress['penilaianMahasiswa'])->toBeFalse();
});

it('supports the signature model soft-delete lifecycle', function () {
    $this->seed(DemoSeeder::class);

    $signature = \App\Models\Signature::firstOrFail();
    $signature->delete();

    $this->assertSoftDeleted('signatures', ['id' => $signature->id]);
    expect(\App\Models\Signature::withTrashed()->findOrFail($signature->id)->trashed())->toBeTrue();
});

it('loads student grade rows without a query per student', function () {
    $this->seed(DemoSeeder::class);

    $report = Report::has('grades')->firstOrFail();
    $table = new \App\Livewire\Table\StudentGradeTable();
    $table->mount($report);
    DB::flushQueryLog();
    DB::enableQueryLog();

    $rows = $table->data();
    $queryCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($rows)->toHaveCount(24)
        ->and($queryCount)->toBeLessThanOrEqual(4);
});
