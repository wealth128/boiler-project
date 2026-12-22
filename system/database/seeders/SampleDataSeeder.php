<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\ReportDataVersion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * DEVELOPMENT ONLY: about a year of made-up visits, to try the Reports by
 * hand (documentations/developer/developer-guide.md, "Sample data"). 1,000
 * visits of 700 patients, from January of this year to today, all categories.
 *
 * Runs ONLY on a database whose name ends in "_test" (patient_census_test) and
 * only on an empty one. Every `php artisan test` empties that database again:
 *
 *   $env:DB_DATABASE = 'patient_census_test'
 *   php artisan migrate:fresh --seeder=SampleDataSeeder
 *   Remove-Item Env:DB_DATABASE
 *
 * The accounts are the ones of DatabaseSeeder (admin, sysadmin, encoder,
 * viewer) with the SEED_* passwords in .env. The same random seed gives the
 * same people every time.
 */
class SampleDataSeeder extends Seeder
{
    public const PATIENTS = 700;

    public const VISITS = 1000;

    private const LAST_NAMES = ['Santos', 'Reyes', 'Cruz', 'Bautista', 'Ocampo', 'Garcia', 'Mendoza', 'Torres', 'Andrada', 'Castillo', 'Flores', 'Villanueva', 'Ramos', 'Castro', 'Rivera', 'Aquino', 'Navarro', 'Salazar', 'Mercado', 'Dela Cruz'];

    private const MALE_NAMES = ['Juan', 'Jose', 'Mark', 'John', 'Michael', 'Angelo', 'Christian', 'Paolo', 'Ramon', 'Rogelio', 'Eduardo', 'Antonio', 'Carlo', 'Daniel', 'Gabriel'];

    private const FEMALE_NAMES = ['Maria', 'Ana', 'Cristina', 'Grace', 'Rosa', 'Elena', 'Teresa', 'Angelica', 'Jasmine', 'Carmela', 'Liza', 'Patricia', 'Sofia', 'Diana', 'Lourdes'];

    public function run(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("SampleDataSeeder only runs on a *_test database, not \"{$database}\".");
        }

        if (DB::table('patients')->exists() || DB::table('visits')->exists()) {
            throw new RuntimeException('SampleDataSeeder needs an empty database: run migrate:fresh first.');
        }

        $this->call(DatabaseSeeder::class);

        mt_srand(20261222);

        $encoder = User::query()->where('username', 'encoder')->value('id') ?? User::query()->where('username', 'admin')->value('id');
        $now = CarbonImmutable::now();
        $start = $now->startOfYear();
        $people = $this->patients($start);

        $times = [];
        for ($i = 0; $i < self::VISITS; $i++) {
            $times[] = $start->addSeconds(mt_rand(0, (int) $start->diffInSeconds($now)));
        }
        sort($times);

        $diagnoses = DB::table('diagnoses')->orderBy('id')->get(['id', 'is_other'])->all();
        $visits = [];

        foreach ($times as $i => $at) {
            // The first visits go round every patient once, so nobody is without a visit.
            $person = $people[$i < self::PATIENTS ? $i : mt_rand(0, self::PATIENTS - 1)];
            $diagnosis = $diagnoses[mt_rand(0, count($diagnoses) - 1)];
            $roll = mt_rand(0, 99);
            $stamp = $at->format('Y-m-d H:i:s');

            $visits[] = [
                'id' => $i + 1,
                'visit_no' => Visit::formatNumber($i + 1),
                'patient_id' => $person['id'],
                'visited_at' => $stamp,
                'age' => (int) CarbonImmutable::parse($person['birthdate'])->diffInYears($at),
                'branch_id' => $person['branch_id'],
                'rank_id' => $person['rank_id'],
                'rank_other' => $person['rank_other'],
                'diagnosis_id' => $diagnosis->id,
                'diagnosis_other' => $diagnosis->is_other ? 'Insect bite, left arm' : null,
                'category' => $roll < 60 ? 'ER' : ($roll < 85 ? 'OPD' : 'Admission'),
                'remarks' => mt_rand(0, 4) === 0 ? 'Walk-in' : null,
                'encoded_by' => $encoder,
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
        }

        foreach (array_chunk($visits, 500) as $rows) {
            DB::table('visits')->insert($rows);
        }

        // Rows written straight to the tables don't raise it by themselves.
        ReportDataVersion::bump();
        DB::statement('ANALYZE TABLE visits, patients');

        $this->command?->info(self::PATIENTS.' patients and '.self::VISITS." visits added to {$database}.");
    }

    /** @return list<array{id: int, birthdate: string, branch_id: int, rank_id: int, rank_other: string|null}> */
    private function patients(CarbonImmutable $start): array
    {
        $ranks = DB::table('ranks')
            ->join('branches', 'branches.id', '=', 'ranks.branch_id')
            ->orderBy('ranks.id')
            ->get(['ranks.id', 'ranks.branch_id', 'ranks.is_other', 'branches.is_afp', 'branches.name as branch']);
        [$retired, $active] = $ranks->where('is_afp', 1)
            ->partition(fn (object $rank): bool => str_starts_with($rank->branch, 'Retired'))
            ->map(fn ($list) => $list->values()->all());
        $civilians = $ranks->where('is_afp', 0)->values()->all();
        $people = [];
        $rows = [];

        for ($id = 1; $id <= self::PATIENTS; $id++) {
            $roll = mt_rand(0, 99);
            $isActive = $roll < 55;
            $list = $isActive ? $active : ($roll < 65 ? $retired : $civilians);
            $rank = $list[mt_rand(0, count($list) - 1)];
            // Those in service are of working age, a retiree is older, anyone else is any age.
            [$from, $to] = $isActive ? [1972, 2004] : ($rank->is_afp ? [1945, 1968] : [1945, 2022]);
            $birthdate = sprintf('%04d-%02d-%02d', mt_rand($from, $to), mt_rand(1, 12), mt_rand(1, 28));
            $male = mt_rand(0, 99) < ($rank->is_afp ? 80 : 45);
            $names = $male ? self::MALE_NAMES : self::FEMALE_NAMES;

            $rows[] = [
                'id' => $id,
                'patient_no' => Patient::formatNumber($id),
                'last_name' => self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)],
                'first_name' => $names[mt_rand(0, count($names) - 1)],
                'middle_initial' => mt_rand(0, 9) === 0 ? null : chr(mt_rand(65, 90)).'.',
                'sex' => $male ? 'Male' : 'Female',
                'birthdate' => $birthdate,
                // Some are left blank, as on the real form.
                'serial_no' => $rank->is_afp && mt_rand(0, 9) > 0 ? (string) (800000 + $id) : null,
                'created_at' => $start->format('Y-m-d H:i:s'),
                'updated_at' => $start->format('Y-m-d H:i:s'),
            ];
            $people[] = [
                'id' => $id,
                'birthdate' => $birthdate,
                'branch_id' => $rank->branch_id,
                'rank_id' => $rank->id,
                'rank_other' => $rank->is_other ? 'Civilian volunteer' : null,
            ];
        }

        DB::table('patients')->insert($rows);

        return $people;
    }
}
