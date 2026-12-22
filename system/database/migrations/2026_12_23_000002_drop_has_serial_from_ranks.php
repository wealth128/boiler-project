<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retirees are now in an AFP branch (Retired), so "who has a serial number" is only
     * the branch's is_afp. The mark on single types is not needed any more.
     */
    public function up(): void
    {
        Schema::table('ranks', function (Blueprint $table) {
            $table->dropColumn('has_serial');
        });
    }

    public function down(): void
    {
        Schema::table('ranks', function (Blueprint $table) {
            $table->boolean('has_serial')->default(false)->after('is_other');
        });

        DB::table('ranks')
            ->whereIn('branch_id', DB::table('branches')->where('name', 'Retired')->select('id'))
            ->update(['has_serial' => true]);
    }
};
