<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Query filters for GET /api/equipment. Access is enforced by the `auth` route middleware.
 */
class ListEquipmentRequest extends FormRequest
{
    public const SEARCH_MAX_LENGTH = 100;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:'.self::SEARCH_MAX_LENGTH],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])],
        ];
    }

    /**
     * Trimmed search term, or null when the search is empty.
     */
    public function searchTerm(): ?string
    {
        $term = trim((string) $this->input('search', ''));

        return $term === '' ? null : $term;
    }

    public function categoryId(): ?int
    {
        return $this->filled('category_id') ? (int) $this->input('category_id') : null;
    }

    /**
     * @return 'active'|'inactive'|'all'
     */
    public function status(): string
    {
        return $this->input('status') ?: 'all';
    }
}
