<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The AFP serial number (decided 2026-12-20).
     *
     * patients.serial_no: empty for patients who have none, for patients saved
     * before this column, and while it is not known yet. Not unique here:
     * patients in Trash keep theirs. VisitRequest and ImportAnalyzer refuse a
     * number that is already on file for someone else.
     *
     * ranks.has_serial: everyone in an AFP branch has a serial number. Under
     * "Others" only the marked types do: Retiree.
     */
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('serial_no', 20)->nullable()->after('birthdate')->index();
        });

        Schema::table('ranks', function (Blueprint $table) {
            $table->boolean('has_serial')->default(false)->after('is_other');
        });

        DB::table('ranks')
            ->where('name', 'Retiree')
            ->whereIn('branch_id', DB::table('branches')->where('is_afp', false)->select('id'))
            ->update(['has_serial' => true]);
    }

    public function down(): void
    {
        Schema::table('ranks', function (Blueprint $table) {
            $table->dropColumn('has_serial');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropIndex(['serial_no']);
            $table->dropColumn('serial_no');
        });
    }
};
