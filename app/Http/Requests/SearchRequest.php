<?php

namespace App\Http\Requests;

use App\Models\DataType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    public const MAX_VALUES_PER_FILTER = 25;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'data_type' => ['required', 'integer', Rule::exists('data_types', 'id')],
            'q' => ['nullable', 'string', 'max:255'],
            'filters' => ['nullable', 'array'],
            'filters.*' => ['nullable', 'array', 'max:'.self::MAX_VALUES_PER_FILTER],
            'filters.*.*' => ['nullable', 'string', 'max:255'],
            'ranges' => ['nullable', 'array'],
            'ranges.*' => ['nullable', 'array'],
            'ranges.*.from' => ['nullable', 'date'],
            'ranges.*.to' => ['nullable', 'date'],
            'include_claimed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The end of a date range may not lie before its start.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ((array) $this->input('ranges', []) as $name => $range) {
                    $from = is_array($range) ? ($range['from'] ?? null) : null;
                    $to = is_array($range) ? ($range['to'] ?? null) : null;

                    if (is_string($from) && is_string($to) && $from !== '' && $to !== ''
                        && ! $validator->errors()->has("ranges.$name.from") && ! $validator->errors()->has("ranges.$name.to")
                        && CarbonImmutable::parse($to)->lt(CarbonImmutable::parse($from))) {
                        $validator->errors()->add("ranges.$name.to", __('The end date may not be before the start date.'));
                    }
                }
            },
        ];
    }

    /**
     * Invalid searches go back to the search window, not to the results page.
     */
    protected function getRedirectUrl(): string
    {
        $dataType = $this->query('data_type', $this->input('data_type'));

        return route('search.index', is_numeric($dataType) ? ['data_type' => (int) $dataType] : []);
    }

    /**
     * Claimed objects are left out of the results unless asked for.
     */
    public function includeClaimed(): bool
    {
        return $this->boolean('include_claimed');
    }

    public function term(): ?string
    {
        $term = trim((string) $this->input('q', ''));

        return $term === '' ? null : $term;
    }

    /**
     * The submitted filter values, limited to the filterable properties of the
     * data type and stripped of empty and duplicate values.
     *
     * @return array<string, list<string>>
     */
    public function filterValues(DataType $dataType): array
    {
        $submitted = $this->input('filters', []);
        $submitted = is_array($submitted) ? $submitted : [];
        $filters = [];

        foreach ($dataType->properties as $property) {
            if (! $property->isFilterable() || $property->usesRangeFilter()) {
                continue;
            }

            $values = collect($submitted[$property->name] ?? [])
                ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
                ->map(fn (string $value): string => trim($value))
                ->unique()
                ->values()
                ->all();

            if ($values !== []) {
                $filters[$property->name] = $values;
            }
        }

        return $filters;
    }

    /**
     * The submitted start and end values for the date properties of the data
     * type; a range may have only a start or only an end.
     *
     * @return array<string, array{from: string|null, to: string|null}>
     */
    public function rangeValues(DataType $dataType): array
    {
        $submitted = $this->input('ranges', []);
        $submitted = is_array($submitted) ? $submitted : [];
        $ranges = [];

        foreach ($dataType->properties as $property) {
            if (! $property->isFilterable() || ! $property->usesRangeFilter()) {
                continue;
            }

            $range = is_array($submitted[$property->name] ?? null) ? $submitted[$property->name] : [];
            $from = is_string($range['from'] ?? null) ? trim($range['from']) : '';
            $to = is_string($range['to'] ?? null) ? trim($range['to']) : '';

            if ($from !== '' || $to !== '') {
                $ranges[$property->name] = ['from' => $from ?: null, 'to' => $to ?: null];
            }
        }

        return $ranges;
    }
}
