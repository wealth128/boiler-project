import type { PatientKind } from './types';

const OPTIONS: { value: PatientKind; label: string }[] = [
    { value: 'personnel', label: 'Personnel' },
    { value: 'civilian', label: 'Civilian' },
];

type PatientKindFieldProps = {
    value: PatientKind | '';
    onChange: (value: PatientKind) => void;
    invalid?: boolean;
};

/**
 * Personnel / Civilian, the first choice on the form, as two joined buttons
 * like Sex. It is not saved: the branch says the same thing (an AFP branch is
 * personnel, "Others" is a civilian). Personnel get the Serial No. box, and
 * so does a civilian of the type Retiree.
 */
export function PatientKindField({
    value,
    onChange,
    invalid,
}: PatientKindFieldProps) {
    return (
        <div
            role="radiogroup"
            aria-labelledby="encode-kind-label"
            aria-invalid={invalid || undefined}
            className="flex h-9 overflow-hidden rounded-md border border-input shadow-xs aria-invalid:border-destructive"
        >
            {OPTIONS.map((option, index) => (
                <label
                    key={option.value}
                    className="flex flex-1 cursor-pointer items-center justify-center text-sm font-medium not-first:border-l not-first:border-input has-checked:bg-navy-soft has-checked:font-bold has-checked:text-navy has-focus-visible:outline-2 has-focus-visible:-outline-offset-2 has-focus-visible:outline-ring"
                >
                    <input
                        type="radio"
                        name="patient_kind"
                        id={index === 0 ? 'encode-kind' : undefined}
                        value={option.value}
                        checked={value === option.value}
                        onChange={() => onChange(option.value)}
                        className="sr-only"
                    />
                    {option.label}
                </label>
            ))}
        </div>
    );
}
