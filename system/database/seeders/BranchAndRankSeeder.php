<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Rank;
use Illuminate\Database\Seeder;

/**
 * Branches of service and their ranks.
 *
 * DRAFT lists copied from prototype/prototype.html, highest rank first.
 * The hospital must verify them. Admin can edit them later in Lists.
 */
class BranchAndRankSeeder extends Seeder
{
    /** Shown as "Other (specify)"; the encoder types the actual value. */
    public const OTHER = 'Other (specify)';

    private const ARMY_RANKS = ['GEN', 'LTGEN', 'MGEN', 'BGEN', 'COL', 'LTC', 'MAJ', 'CPT', '1LT', '2LT', 'CMS', 'SMS', 'MSG', 'TSG', 'SSG', 'SGT', 'CPL', 'PFC', 'PVT'];

    private const NAVY_RANKS = ['ADM', 'VADM', 'RADM', 'COMMO', 'CAPT', 'CDR', 'LCDR', 'LT', 'LTJG', 'ENS', 'CMCPO', 'MCPO', 'SCPO', 'CPO', 'PO1', 'PO2', 'PO3', 'SN1', 'SN2', 'ASN'];

    private const AIR_FORCE_RANKS = ['GEN', 'LTGEN', 'MGEN', 'BGEN', 'COL', 'LTC', 'MAJ', 'CPT', '1LT', '2LT', 'CMS', 'SMS', 'MSG', 'TSG', 'SSG', 'SGT', 'A1C', 'A2C', 'AM'];

    private const MARINES_RANKS = ['MGEN', 'BGEN', 'COL', 'LTC', 'MAJ', 'CPT', '1LT', '2LT', 'CMS', 'SMS', 'MSG', 'TSG', 'SSG', 'SGT', 'CPL', 'PFC', 'PVT'];

    /**
     * name => [is_afp, ranks]
     *
     * @var array<string, array{0: bool, 1: list<string>}>
     */
    public const BRANCHES = [
        'Army' => [true, self::ARMY_RANKS],
        'Navy' => [true, self::NAVY_RANKS],
        'Air Force' => [true, self::AIR_FORCE_RANKS],
        'Marines' => [true, self::MARINES_RANKS],
        // Retirees are personnel: they have an AFP serial number (decided 2026-12-23).
        // Each service again with the same ranks, and a plain "Retired" for a service
        // that is not known. That one has a rank with its own name, because a visit
        // always needs a rank.
        'Retired Army' => [true, self::ARMY_RANKS],
        'Retired Navy' => [true, self::NAVY_RANKS],
        'Retired Air Force' => [true, self::AIR_FORCE_RANKS],
        'Retired Marines' => [true, self::MARINES_RANKS],
        'Retired' => [true, ['Retired']],
        'Others' => [false, ['Dependent', 'Civilian Employee', 'Civilian', self::OTHER]],
    ];

    public function run(): void
    {
        $branchOrder = 0;

        foreach (self::BRANCHES as $branchName => [$isAfp, $ranks]) {
            $branch = Branch::firstOrCreate(
                ['name' => $branchName],
                ['is_afp' => $isAfp, 'sort_order' => ++$branchOrder, 'is_active' => true],
            );

            foreach ($ranks as $index => $rankName) {
                Rank::withTrashed()->firstOrCreate(
                    ['branch_id' => $branch->id, 'name' => $rankName],
                    ['is_other' => $rankName === self::OTHER, 'sort_order' => $index + 1],
                );
            }
        }
    }
}
