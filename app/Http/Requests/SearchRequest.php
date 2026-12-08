<?php

namespace App\Http\Requests;

use App\Models\DataType;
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
            if (! $property->isFilterable()) {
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
}
