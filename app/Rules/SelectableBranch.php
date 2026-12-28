<?php

namespace App\Rules;

use App\Models\Branch;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts an active branch, or an inactive one the record is already linked to.
 */
class SelectableBranch implements ValidationRule
{
    /**
     * @param  array<int, int|string|null>  $currentIds
     */
    public function __construct(protected array $currentIds = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $branch = Branch::query()->find((int) $value);
        $isCurrent = in_array((int) $value, array_map('intval', $this->currentIds), true);

        if ($branch === null || (! $branch->is_active && ! $isCurrent)) {
            $fail('Select a valid branch.');
        }
    }
}
