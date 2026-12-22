<?php

use App\Enums\Office;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Diagnosis;
use App\Models\Patient;
use App\Models\Rank;
use App\Models\Visit;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ImportFile;

/*
 * The AFP serial number (decided 2026-12-20): for personnel (retirees too) only,
 * never required, one person per number. Encode, the searches, Records and the
 * downtime import.
 */

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-10-09 14:00', 'Asia/Manila'));

    $this->army = Branch::factory()->create(['name' => 'Army', 'is_afp' => true, 'sort_order' => 1]);
    $this->retired = Branch::factory()->create(['name' => 'Retired', 'is_afp' => true, 'sort_order' => 5]);
    $this->others = Branch::factory()->create(['name' => 'Others', 'is_afp' => false, 'sort_order' => 6]);
    $this->cpl = Rank::factory()->for($this->army)->create(['name' => 'CPL']);
    $this->retiree = Rank::factory()->for($this->retired)->create(['name' => 'Retired']);
    $this->dependent = Rank::factory()->for($this->others)->create(['name' => 'Dependent']);
    $this->hypertension = Diagnosis::factory()->create(['name' => 'Hypertension']);

    $this->encoder = userWithRole('encoder', ['office' => Office::ER]);
    $this->actingAs($this->encoder);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function serialForm(object $test, array $overrides = []): array
{
    return [
        'patient_id' => null,
        'last_name' => 'Dela Cruz',
        'first_name' => 'Juan',
        'middle_initial' => 'M',
        'sex' => 'Male',
        'birthdate' => '1990-05-01',
        'age' => 36,
        'branch_id' => $test->army->id,
        'rank_id' => $test->cpl->id,
        'diagnosis_id' => $test->hypertension->id,
        'category' => 'ER',
        'serial_no' => '812345',
        ...$overrides,
    ];
}

/** @return array<string, mixed> */
function serialCivilian(object $test): array
{
    return ['branch_id' => $test->others->id, 'rank_id' => $test->dependent->id];
}

it('saves the serial number of personnel, uppercase with single spaces', function () {
    $this->post('/visits', serialForm($this, ['serial_no' => '  o-12345   pa ']))->assertSessionHasNoErrors();

    expect(Patient::sole()->serial_no)->toBe('O-12345 PA');
});

it('saves personnel without a serial number: it may not be known yet', function () {
    $this->post('/visits', serialForm($this, ['serial_no' => '']))->assertSessionHasNoErrors();

    expect(Patient::sole()->serial_no)->toBeNull()
        ->and(Visit::count())->toBe(1);
});

it('saves the serial number of a retiree too, under the AFP branch Retired', function () {
    $this->post('/visits', serialForm($this, ['branch_id' => $this->retired->id, 'rank_id' => $this->retiree->id]))->assertSessionHasNoErrors();

    expect(Patient::sole()->serial_no)->toBe('812345');

    $branches = collect($this->get('/encode')->inertiaProps('branches'))->pluck('is_afp', 'name');
    expect($branches->all())->toBe(['Army' => true, 'Retired' => true, 'Others' => false]);
});

it('gives a type that Admin adds under Retired a serial number too', function () {
    $this->actingAs(userWithRole('admin'))->post('/settings/ranks', ['branch_id' => $this->retired->id, 'name' => 'Veteran'])->assertSessionHasNoErrors();

    $veteran = Rank::where('name', 'Veteran')->sole();
    $this->post('/visits', serialForm($this, ['branch_id' => $this->retired->id, 'rank_id' => $veteran->id]))->assertSessionHasNoErrors();

    expect(Patient::sole()->serial_no)->toBe('812345');
});

it('counts a retiree as AFP personnel in the reports', function () {
    $this->post('/visits', serialForm($this, ['branch_id' => $this->retired->id, 'rank_id' => $this->retiree->id]))->assertSessionHasNoErrors();

    $summary = $this->actingAs(userWithRole('admin'))->get('/reports?type=monthly&month=2026-10')->inertiaProps('report.summary');

    expect($summary['afp'])->toBe(['afp' => 1, 'others' => 0]);

    // One line "Retired", not the branch and the same word again under it.
    $table = collect($this->get('/reports?type=monthly&month=2026-10&category=er')->inertiaProps('sections.ER'))->firstWhere('key', 'branch_rank');
    expect(array_column($table['rows'], 'cells'))->toBe([['Retired', 1], ['AFP personnel', 1], ['Others (not AFP personnel)', 0]]);
});

it('never saves a serial number for a civilian, even when one is sent', function () {
    $this->post('/visits', serialForm($this, serialCivilian($this)))->assertSessionHasNoErrors();

    expect(Patient::sole()->serial_no)->toBeNull();
});

it('adds or corrects the number on a later visit, and leaves it alone when the patient comes back as a civilian', function () {
    $patient = Patient::factory()->create(['last_name' => 'Dela Cruz', 'first_name' => 'Juan', 'birthdate' => '1990-05-01']);

    $this->post('/visits', serialForm($this, ['patient_id' => $patient->id]))->assertSessionHasNoErrors();
    expect($patient->fresh()->serial_no)->toBe('812345');

    // Written in as a dependent: the number stays on file.
    $this->post('/visits', serialForm($this, ['patient_id' => $patient->id, 'serial_no' => '', ...serialCivilian($this)]))->assertSessionHasNoErrors();
    expect($patient->fresh()->serial_no)->toBe('812345');

    // A request that does not mention it changes nothing either.
    $form = serialForm($this, ['patient_id' => $patient->id]);
    unset($form['serial_no']);
    $this->post('/visits', $form)->assertSessionHasNoErrors();
    expect($patient->fresh()->serial_no)->toBe('812345');
});

it('refuses a number that is already on file for someone else', function () {
    $owner = Patient::factory()->create(['serial_no' => '812345']);
    $message = "This serial number is already on file for {$owner->fresh()->patient_no}. Find that patient, or check the number.";

    $this->post('/visits', serialForm($this))->assertSessionHasErrors(['serial_no' => $message]);
    expect(Visit::count())->toBe(0);

    // The same on Save changes.
    $visit = Visit::factory()->create(['encoded_by' => $this->encoder->id, 'visited_at' => now()]);
    $this->put("/visits/{$visit->id}", serialForm($this))->assertSessionHasErrors(['serial_no' => $message]);

    // The owner keeps using it, and a number that is only in Trash is free.
    $this->post('/visits', serialForm($this, ['patient_id' => $owner->id]))->assertSessionHasNoErrors();
    Visit::query()->whereBelongsTo($owner)->forceDelete();
    $owner->delete();
    $this->post('/visits', serialForm($this, ['last_name' => 'Reyes']))->assertSessionHasNoErrors();
});

it('refuses a number with other characters or more than 20', function (string $serial) {
    $this->post('/visits', serialForm($this, ['serial_no' => $serial]))
        ->assertSessionHasErrors(['serial_no' => 'Use letters, numbers and dashes only, up to 20.']);
})->with(['=1+1', '-123', '<b>', '123456789012345678901']);

it('finds a patient by serial number on Encode and in Patient Records', function () {
    $juan = Patient::factory()->create(['last_name' => 'Dela Cruz', 'serial_no' => 'O-812345']);
    Patient::factory()->create(['last_name' => 'Santos', 'serial_no' => '700111']);
    Patient::factory()->create(['last_name' => 'Trashed', 'serial_no' => '812345', 'deleted_at' => now()]);
    $visit = Visit::factory()->for($juan)->create(['visited_at' => now()]);

    foreach (['812345', 'O-812345', 'o-812'] as $typed) {
        $this->getJson('/patients/search?q='.urlencode($typed))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $juan->id)
            ->assertJsonPath('data.0.serial_no', 'O-812345');
    }

    $this->actingAs(userWithRole('admin'));

    foreach (['812345', 'o-812'] as $typed) {
        $this->get('/records/patients?q='.urlencode($typed))
            ->assertInertia(fn (Assert $page) => $page->has('patients.data', 1)->where('patients.data.0.id', $juan->id));
        $this->get('/records/visits?q='.urlencode($typed))
            ->assertInertia(fn (Assert $page) => $page->has('visits.data', 1)->where('visits.data.0.id', $visit->id));
    }

    // Two digits are too few for a serial number: only IDs are searched.
    $this->get('/records/patients?q=V-812345')->assertInertia(fn (Assert $page) => $page->has('patients.data', 0));
});

it('loads the number into the form when a visit is edited', function () {
    $visit = Visit::factory()->for(Patient::factory()->create(['serial_no' => '812345']))->create(['encoded_by' => $this->encoder->id, 'visited_at' => now()]);

    $this->get("/encode?edit={$visit->id}")
        ->assertInertia(fn (Assert $page) => $page->where('editing.patient.serial_no', '812345'));
});

it('writes a change of the number to the audit log under a readable name', function () {
    $patient = Patient::factory()->create(['last_name' => 'Dela Cruz', 'first_name' => 'Juan', 'middle_initial' => 'M', 'sex' => 'Male', 'birthdate' => '1990-05-01']);

    $this->post('/visits', serialForm($this, ['patient_id' => $patient->id]));

    expect(AuditLog::where('action', 'patient.updated')->sole()->changes)
        ->toEqual(['old' => ['serial_no' => null], 'new' => ['serial_no' => '812345']]);

    $this->actingAs(userWithRole('admin'))->get('/audit-log?action=patient.updated')
        ->assertInertia(fn (Assert $page) => $page->where('entries.data.0.details.0.field', 'Serial No.'));
});

it('imports the number: new patients get it, a patient without one gets it, one on file is never changed', function () {
    $without = Patient::factory()->create(['last_name' => 'Reyes', 'first_name' => 'Ana', 'birthdate' => '1985-02-03', 'sex' => 'Female', 'middle_initial' => null]);
    $with = Patient::factory()->create(['last_name' => 'Santos', 'first_name' => 'Maria', 'birthdate' => '1980-01-01', 'sex' => 'Female', 'middle_initial' => null, 'serial_no' => '500500']);
    $this->actingAs(userWithRole('admin'));

    $file = ImportFile::xlsx([
        ImportFile::row(['serial_no' => '812345', 'visit_date' => '2018-03-05']),
        ImportFile::row(['last_name' => 'Reyes', 'first_name' => 'Ana', 'birthdate' => '1985-02-03', 'sex' => 'Female', 'serial_no' => '700111']),
        ImportFile::row(['last_name' => 'Santos', 'first_name' => 'Maria', 'birthdate' => '1980-01-01', 'sex' => 'Female', 'serial_no' => '999999']),
    ]);
    $location = $this->post('/records/import', ['file' => $file])->headers->get('Location');
    parse_str((string) parse_url((string) $location, PHP_URL_QUERY), $query);

    $this->post('/records/import/confirm', ['token' => $query['file'], 'rows' => [2, 3, 4], 'new_patient_rows' => []])->assertSessionHasNoErrors();

    expect(Patient::where('last_name', 'Dela Cruz')->sole()->serial_no)->toBe('812345')
        ->and($without->fresh()->serial_no)->toBe('700111')
        ->and($with->fresh()->serial_no)->toBe('500500')
        ->and(Visit::whereYear('visited_at', 2018)->count())->toBe(1);

    // The old visit is in the report of its own month.
    expect($this->get('/reports?type=monthly&month=2018-03&category=er')->inertiaProps('report.totals'))->toMatchArray(['patients' => 1, 'visits' => 1]);
});
