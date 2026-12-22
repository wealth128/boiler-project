<?php

use App\Models\Patient;
use App\Models\Visit;
use Database\Seeders\SampleDataSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/*
 * The made-up data for trying the Reports by hand
 * (documentations/developer/developer-guide.md, "Sample data").
 */

beforeEach(function () {
    foreach (['admin', 'sysadmin', 'encoder', 'viewer'] as $account) {
        config(["census.seed.{$account}_password" => 'Sample-pass-1']);
    }
});

it('fills an empty test database with visits that follow the encoding rules', function () {
    $this->travelTo(Carbon::parse('2026-12-22 10:00', 'Asia/Manila'));

    $this->seed(SampleDataSeeder::class);

    $wrongSerials = DB::table('patients')
        ->join('visits', 'visits.patient_id', '=', 'patients.id')
        ->join('ranks', 'ranks.id', '=', 'visits.rank_id')
        ->join('branches', 'branches.id', '=', 'visits.branch_id')
        ->whereNotNull('patients.serial_no')->where('branches.is_afp', false)->where('ranks.has_serial', false);

    expect(Patient::count())->toBe(SampleDataSeeder::PATIENTS)
        ->and(Visit::count())->toBe(SampleDataSeeder::VISITS)
        ->and(Visit::distinct()->count('category'))->toBe(3)
        ->and(Visit::where('visited_at', '>', now())->orWhere('visited_at', '<', '2026-01-01')->count())->toBe(0)
        ->and(Patient::whereNotNull('serial_no')->count())->toBe(Patient::whereNotNull('serial_no')->distinct()->count('serial_no'))
        ->and($wrongSerials->count())->toBe(0);
});

it('refuses a database that already has patients', function () {
    Patient::factory()->create();

    $this->seed(SampleDataSeeder::class);
})->throws(RuntimeException::class, 'needs an empty database');

it('refuses a database whose name does not end in _test, before writing anything', function () {
    DB::shouldReceive('connection->getDatabaseName')->andReturn('patient_census');

    (new SampleDataSeeder)->run();
})->throws(RuntimeException::class, 'only runs on a *_test database');
