<?php

use App\Services\ReportDataVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The service of a retiree, with the ranks of that service. */
    private const SERVICES = ['Army', 'Navy', 'Air Force', 'Marines'];

    /**
     * Retirees are AFP personnel, not civilians (decided 2026-12-23). Just
     * above "Others" come "Retired Army", "Retired Navy", "Retired Air Force"
     * and "Retired Marines", each with a copy of its service's ranks as they
     * are now, and a plain "Retired" for a retiree whose service is not known.
     *
     * The old type "Retiree" becomes the one rank of plain "Retired", with the
     * same name (a visit always needs a rank). It keeps its id, and its visits
     * (in Trash too) follow it, because a visit's branch must be its rank's
     * branch. Saved copies of closed months are not touched.
     *
     * On a new server there is nothing to move yet: BranchAndRankSeeder makes
     * the lists.
     */
    public function up(): void
    {
        $others = DB::table('branches')->where('name', 'Others')->first();

        if ($others === null || DB::table('branches')->where('name', 'Retired')->exists()) {
            return;
        }

        DB::transaction(function () use ($others): void {
            $services = DB::table('branches')->whereIn('name', self::SERVICES)->orderBy('sort_order')->get();
            $order = (int) $others->sort_order;

            DB::table('branches')->where('sort_order', '>=', $order)->increment('sort_order', $services->count() + 1);

            foreach ($services as $service) {
                $branch = $this->addBranch("Retired {$service->name}", $order++);
                $ranks = DB::table('ranks')->where('branch_id', $service->id)->whereNull('deleted_at')->orderBy('sort_order')->get(['name', 'is_other', 'sort_order']);

                DB::table('ranks')->insert($ranks->map(fn (object $rank): array => ['branch_id' => $branch, ...(array) $rank])->all());
            }

            $this->moveRank((int) $others->id, 'Retiree', $this->addBranch('Retired', $order), 'Retired');
        });
    }

    /** Fails, and changes nothing, once a visit uses one of the new branches or a rank was added under Retired. */
    public function down(): void
    {
        $others = DB::table('branches')->where('name', 'Others')->first();
        $retired = DB::table('branches')->where('name', 'Retired')->first();

        if ($others === null || $retired === null) {
            return;
        }

        DB::transaction(function () use ($others, $retired): void {
            $this->moveRank((int) $retired->id, 'Retired', (int) $others->id, 'Retiree');

            $byService = DB::table('branches')->whereIn('name', array_map(fn (string $name): string => "Retired {$name}", self::SERVICES))->pluck('id');
            DB::table('ranks')->whereIn('branch_id', $byService)->delete();
            $removed = DB::table('branches')->whereIn('id', [...$byService, $retired->id])->delete();
            DB::table('branches')->where('sort_order', '>', $retired->sort_order)->decrement('sort_order', $removed);
        });
    }

    private function addBranch(string $name, int $order): int
    {
        return DB::table('branches')->insertGetId(['name' => $name, 'is_afp' => true, 'sort_order' => $order, 'is_active' => true]);
    }

    private function moveRank(int $from, string $oldName, int $to, string $newName): void
    {
        $rank = DB::table('ranks')->where('branch_id', $from)->where('name', $oldName)->value('id');

        if ($rank !== null) {
            DB::table('ranks')->where('id', $rank)->update(['branch_id' => $to, 'name' => $newName]);
            DB::table('visits')->where('rank_id', $rank)->update(['branch_id' => $to]);
        }

        // Remembered reports are counted again.
        ReportDataVersion::bump();
    }
};
