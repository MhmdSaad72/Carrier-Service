<?php

declare(strict_types=1);

namespace App\Http\Requests\Traits;

use Hypervel\Support\Str;

trait WeightResolutionTrait
{
    protected function resolveWeight(array &$data): void
    {
        $weight = $this->input('weight');
        $weight_unit = $this->input('weight_unit', 'kg');
        $parcels = $this->input('parcels', []);
        $pieces = $this->input('number_of_pieces', 1);
        $uniformDimensions = $this->input('parcels_have_same_dimensions');
        if (!is_null($weight)) {
            $data['weight'] = $this->isKilogram($weight_unit) ? $weight : $this->toKilograms($weight, $weight_unit);
            if (!empty($parcels)) {
                $parcelsWeight = $this->calcWeightFromParcels($parcels, $pieces, $uniformDimensions);
                $data['weight'] = max($parcelsWeight, $data['weight']);
            }
        } else {
            $data['weight'] = empty($parcels) ? 1 : ($this->calcWeightFromParcels($parcels, $pieces, $uniformDimensions) ?? 1);
        }
    }

    private function isKilogram(string $unit): bool
    {
        return in_array(Str::lower($unit), ['kg', 'كجم', 'كيلوجرام', 'كيلو جرام']);
    }

    private function toKilograms(float|int $value, string $unit): float
    {
        return match (Str::lower($unit)) {
            'جم', 'جرام', 'gm', 'gram' => ceil($value / 1000),
            'lb', 'pound', 'ounce', 'أونصة', 'اونصة', 'أونصه', 'اونصه' => ceil($value / 2.205),
            default => $value,
        };
    }

    private function calcWeightFromParcels(array $parcels, ?int $pieces = 1, ?bool $uniformDimensions = null): ?float
    {
        $same_dimensions = $uniformDimensions ?? (count($parcels) !== $pieces);
        if (count($parcels) == $pieces) {
            $volumetric_weight = array_sum(array_map(fn($p) => ($p['height'] ?? 10) * ($p['width'] ?? 10) * ($p['length'] ?? 10), $parcels)) / 4000;
            $actual_sum = array_sum(array_map(fn($p) => ($p['actual_weight'] ?? $p['weight'] ?? 1), $parcels));
            return max($actual_sum, $volumetric_weight);
        }
        if (count($parcels) == 1 && $same_dimensions) {
            $volumetric_weight = (($parcels[0]['height'] ?? 10) * ($parcels[0]['width'] ?? 10) * ($parcels[0]['length'] ?? 10) / 4000) * $pieces;
            $actual_sum = ($parcels[0]['actual_weight'] ?? $parcels[0]['weight'] ?? 1) * $pieces;
            return max($actual_sum, $volumetric_weight);
        }
        if (count($parcels) > $pieces) {
            return count($parcels);
        }
        return null;
    }

    private function parseItemsAsString($items)
    {
        if (empty($items)) return null;
        $items = array_map(
            fn($item) => join('|', array_filter(array_map(fn($k, $v) => (!empty($v)) ? "$k: $v" : null, array_keys($item), $item))),
            $items
        );

        return join(', ', $items);
    }
}
