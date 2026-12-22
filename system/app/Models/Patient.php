<?php

namespace App\Models;

use App\Enums\Sex;
use App\Models\Concerns\BumpsReportVersion;
use App\Models\Concerns\MovesToTrash;
use Carbon\CarbonInterface;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * One row per person. A returning patient reuses the same row.
 *
 * @property int $id
 * @property string|null $patient_no
 * @property string $last_name
 * @property string $first_name
 * @property string|null $middle_initial
 * @property Sex $sex
 * @property Carbon $birthdate
 * @property string|null $serial_no AFP serial number, personnel (retirees too) only
 * @property int|null $import_batch_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read string $full_name
 */
#[Fillable(['last_name', 'first_name', 'middle_initial', 'sex', 'birthdate', 'serial_no', 'import_batch_id'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BumpsReportVersion, HasFactory, MovesToTrash;

    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'birthdate' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Patient ID comes from the auto-increment id: P-000001.
        static::created(function (Patient $patient): void {
            if ($patient->patient_no === null) {
                // Write only this column (not a full re-save) and fire no events.
                $patient->patient_no = static::formatNumber($patient->id);
                static::query()->whereKey($patient->id)->update(['patient_no' => $patient->patient_no]);
            }
        });
    }

    /**
     * Is there already a patient (not in Trash) with this last name, first
     * name and birthdate? The database comparison ignores upper / lower case.
     * Used by the duplicate guard when a new patient is encoded, before the
     * save and again inside it.
     */
    public static function identityExists(string $lastName, string $firstName, string $birthdate): bool
    {
        return static::query()
            ->where('last_name', trim($lastName))
            ->where('first_name', trim($firstName))
            ->whereDate('birthdate', $birthdate)
            ->exists();
    }

    /**
     * The patient (not in Trash) who already has this serial number, other
     * than $exceptId. A serial number belongs to one person.
     */
    public static function ownerOfSerial(string $serialNo, ?int $exceptId = null): ?self
    {
        return static::query()
            ->where('serial_no', $serialNo)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId))
            ->orderBy('id')
            ->first();
    }

    public static function formatNumber(int $id): string
    {
        return 'P-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    /** @return HasMany<Visit, $this> */
    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * The most recent visit not in Trash. The encoding form copies its
     * branch and rank when this patient returns.
     *
     * @return HasOne<Visit, $this>
     */
    public function latestVisit(): HasOne
    {
        return $this->hasOne(Visit::class)->ofMany(['visited_at' => 'max', 'id' => 'max']);
    }

    /**
     * Age in whole years on the given date (defaults to today).
     */
    public function ageAt(?CarbonInterface $date = null): int
    {
        return (int) $this->birthdate->diffInYears($date ?? now());
    }

    /**
     * "Dela Cruz, Juan M."
     */
    public function getFullNameAttribute(): string
    {
        $mi = $this->middle_initial ? ' '.rtrim($this->middle_initial, '.').'.' : '';

        return "{$this->last_name}, {$this->first_name}{$mi}";
    }
}
