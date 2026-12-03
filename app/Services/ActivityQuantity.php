<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ActivityQuantity
{
    /**
     * @return array{quantity_target: int|null, quantity_unit: string|null, quantity_step: int}|array{}
     */
    public static function settings(Request $request, Model $record, bool $locked): array
    {
        if (!$request->has('completion_mode') || $locked) {
            return [];
        }
        /** @var array{completion_mode: 'checkbox'}|array{completion_mode: 'quantity', quantity_target: int|string|bool|float, quantity_unit: string, quantity_step: int|string|bool|float} $data Validated conditional quantity fields. */
        $data = $request->validate([
            'completion_mode' => 'required|in:checkbox,quantity',
            'quantity_target' => 'exclude_unless:completion_mode,quantity|required|integer|min:1|max:1000000',
            'quantity_unit' => 'exclude_unless:completion_mode,quantity|required|string|max:32',
            'quantity_step' => 'exclude_unless:completion_mode,quantity|required|integer|min:1|lte:quantity_target',
        ], [
            'completion_mode.*' => t('quantity.invalid_mode'),
            'quantity_target.*' => t('quantity.invalid_target'),
            'quantity_unit.*' => t('quantity.unit_required'),
            'quantity_step.*' => t('quantity.invalid_step'),
        ], [
            'completion_mode' => t('quantity.mode'),
            'quantity_target' => t('quantity.target'),
            'quantity_unit' => t('quantity.unit'),
            'quantity_step' => t('quantity.step'),
        ]);
        if ($data['completion_mode'] === 'checkbox') {
            return ['quantity_target' => null, 'quantity_unit' => null, 'quantity_step' => 1];
        }
        $unit = trim($data['quantity_unit']);
        if ($unit === '') {
            throw ValidationException::withMessages(['quantity_unit' => t('quantity.unit_required')]);
        }
        return ['quantity_target' => (int) $data['quantity_target'], 'quantity_unit' => $unit, 'quantity_step' => (int) $data['quantity_step']];
    }

    public static function next(int $current, int $target, int $step, string $direction): int
    {
        if ($target < 1 || $step < 1 || !in_array($direction, ['increase', 'decrease'], true)) {
            throw new \InvalidArgumentException('Invalid quantity adjustment.');
        }
        return max(0, min($target, $current + ($direction === 'increase' ? $step : -$step)));
    }
}
