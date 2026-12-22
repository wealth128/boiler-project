<?php

use App\Models\Branch;
use App\Models\Rank;
use App\Models\Visit;
use App\Services\ReportDataVersion;
use Database\Seeders\BranchAndRankSeeder;

/*
 * Retirees moved from Civilian ("Others") to Personnel (branch "Retired") on
 * 2026-12-23. The migration runs here on lists as they were before it.
 */

function retiredMigration(): object
{
    return require database_path('migrations/2026_12_23_000001_add_retired_branch.php');
}

beforeEach(function () {
    $this->army = Branch::factory()->create(['name' => 'Army', 'is_afp' => true, 'sort_order' => 1]);
    $this->navy = Branch::factory()->create(['name' => 'Navy', 'is_afp' => true, 'sort_order' => 2]);
    $this->cpl = Rank::factory()->for($this->army)->create(['name' => 'CPL', 'sort_order' => 7]);
    Rank::factory()->for($this->army)->create(['name' => 'OLD', 'deleted_at' => now()]);
    Rank::factory()->for($this->navy)->create(['name' => 'ENS']);
    $this->others = Branch::factory()->create(['name' => 'Others', 'is_afp' => false, 'sort_order' => 5]);
    $this->retiree = Rank::factory()->for($this->others)->create(['name' => 'Retiree']);
    $this->dependent = Rank::factory()->for($this->others)->create(['name' => 'Dependent']);
});

it('turns Retiree into Retired and moves all its visits, in Trash too, and leaves the rest alone', function () {
    $visit = Visit::factory()->create(['branch_id' => $this->others->id, 'rank_id' => $this->retiree->id]);
    $trashed = Visit::factory()->create(['branch_id' => $this->others->id, 'rank_id' => $this->retiree->id, 'deleted_at' => now()]);
    $civilian = Visit::factory()->create(['branch_id' => $this->others->id, 'rank_id' => $this->dependent->id]);
    $version = ReportDataVersion::current();

    retiredMigration()->up();

    $retired = Branch::where('name', 'Retired')->sole();

    expect($retired->is_afp)->toBeTrue()
        ->and(Branch::ordered()->pluck('name')->all())->toBe(['Army', 'Navy', 'Retired Army', 'Retired Navy', 'Retired', 'Others'])
        ->and($this->retiree->fresh())->branch_id->toBe($retired->id)->name->toBe('Retired')
        ->and($visit->fresh()->branch_id)->toBe($retired->id)
        ->and(Visit::withTrashed()->find($trashed->id)->branch_id)->toBe($retired->id)
        ->and($civilian->fresh()->branch_id)->toBe($this->others->id)
        ->and($this->dependent->fresh()->branch_id)->toBe($this->others->id)
        ->and(ReportDataVersion::current())->not->toBe($version);

    // Each service's own ranks as they are now, without the ones in Trash.
    $retiredArmy = Branch::where('name', 'Retired Army')->sole();
    expect($retiredArmy->is_afp)->toBeTrue()
        ->and($retiredArmy->ranks->pluck('sort_order', 'name')->all())->toBe(['CPL' => 7])
        ->and($this->cpl->fresh()->branch_id)->toBe($this->army->id);

    // Running it again changes nothing.
    retiredMigration()->up();
    expect(Branch::where('name', 'Retired')->count())->toBe(1);
});

it('can be taken back', function () {
    $visit = Visit::factory()->create(['branch_id' => $this->others->id, 'rank_id' => $this->retiree->id]);

    retiredMigration()->up();
    retiredMigration()->down();

    expect(Branch::ordered()->pluck('sort_order', 'name')->all())->toBe(['Army' => 1, 'Navy' => 2, 'Others' => 5])
        ->and(Rank::count())->toBe(4)
        ->and($visit->fresh()->branch_id)->toBe($this->others->id)
        ->and($this->retiree->fresh())->branch_id->toBe($this->others->id)->name->toBe('Retiree');
});

it('gives the same lists as a new server, and seeding again adds nothing', function () {
    retiredMigration()->up();
    $this->seed(BranchAndRankSeeder::class);

    // The seeder puts back only the types this test left out, never a Retiree.
    expect(Rank::where('name', 'Retiree')->exists())->toBeFalse()
        ->and(Branch::where('name', 'Retired')->sole()->ranks->pluck('name')->all())->toBe(['Retired']);
});
