<?php

namespace App\Http\Requests\Encode;

use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\VisitFields;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

/**
 * The encoding form (prototype/prototype.html, "Encode Patient"; rules in
 * planning/mvp-scope.md section 2). Shared by "Save & New" and "Save
 * changes". The browser checks the same things first; this is the check
 * that counts.
 *
 * The field rules and messages live in App\Services\VisitFields, which the
 * downtime import uses too. What stays here is the one rule that depends on
 * who is signed in:
 * - Category: ER encoders and Admin pick any; other encoders keep their
 *   office's category.
 */
abstract class VisitRequest extends FormRequest
{
    /** The visit being edited, or null for a new one. */
    abstract protected function editedVisit(): ?Visit;

    private ?VisitFields $fields = null;

    /**
     * M.I. is saved uppercase, without periods or spaces: "j." becomes "J".
     * The serial number is tidied the same way (VisitFields::normalize).
     */
    protected function prepareForValidation(): void
    {
        foreach (['middle_initial', 'serial_no'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge(Arr::only(VisitFields::normalize($this->all()), [$field]));
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = $this->fields()->rules($this->categoryRule());
        $rules['serial_no'][] = $this->serialRule();

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->fields()->messages();
    }

    /**
     * The values to save on the visit. "Other (specify)" text is kept only
     * when that entry is chosen.
     *
     * @return array<string, mixed>
     */
    public function visitAttributes(): array
    {
        return $this->fields()->visitAttributes($this->validated());
    }

    /**
     * Name, M.I., sex and birthdate live on the patient, so saving them
     * corrects all of that patient's visits (planning/database-schema.md).
     *
     * The serial number is saved for personnel (retirees too) only. A visit as
     * anyone else leaves the number on file alone.
     *
     * @return array<string, mixed>
     */
    public function patientAttributes(): array
    {
        $fields = ['last_name', 'first_name', 'middle_initial', 'sex', 'birthdate'];

        return $this->safe()->only($this->fields()->hasSerial() ? [...$fields, 'serial_no'] : $fields);
    }

    private function fields(): VisitFields
    {
        return $this->fields ??= new VisitFields($this->all(), $this->editedVisit());
    }

    /**
     * A serial number belongs to one person: refuse one that is already on
     * file for another patient (not in Trash).
     */
    private function serialRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! $this->fields()->hasSerial()) {
                return;
            }

            $patientId = $this->editedVisit()?->patient_id ?? filter_var($this->input('patient_id'), FILTER_VALIDATE_INT);
            $owner = Patient::ownerOfSerial($value, $patientId === false ? null : (int) $patientId);

            if ($owner !== null) {
                $fail("This serial number is already on file for {$owner->patient_no}. Find that patient, or check the number.");
            }
        };
    }

    /**
     * ER encoders and Admin choose any category. Other encoders keep their
     * office's category (or, when editing, the visit's own).
     */
    private function categoryRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            /** @var User $user */
            $user = $this->user();

            if ($user->canChooseCategory()) {
                return;
            }

            $allowed = $this->editedVisit()?->category ?? $user->defaultCategory();

            if ($value !== $allowed->value) {
                $fail("The category is set by your office ({$allowed->value}).");
            }
        };
    }
}
