<?php

declare(strict_types=1);

namespace App\Handlers;

use App\Enums\CityNormalizationRule;

class CitySearchHandler
{
    private array $variations = [];

    public function __construct(private string $original)
    {
        $this->variations[] = $original;
    }

    public static function make(string $city): self
    {
        return new self($city);
    }

    public function exactMatch(): self
    {
        $this->applyRules([
            CityNormalizationRule::EXACT_MATCH,
        ]);
        return $this;
    }

    public function normalize(): self
    {
        $this->applyRules([
            CityNormalizationRule::TRIM,
            CityNormalizationRule::REMOVE_QUOTES,
            CityNormalizationRule::NORMALIZE_SPACES
        ]);

        return $this;
    }

    public function withoutPrefixes(): self
    {
        $this->applyRule(CityNormalizationRule::REMOVE_PREFIXES);
        return $this;
    }

    public function normalizeArabic(): self
    {
        $this->applyRule(CityNormalizationRule::NORMALIZE_ARABIC);
        return $this;
    }

    public function removeDescriptors(): self
    {
        $this->applyRule(CityNormalizationRule::REMOVE_DESCRIPTORS);
        return $this;
    }

    public function getVariations(): array
    {
        return array_unique($this->variations);
    }

    private function applyRules(array $rules): void
    {
        foreach ($rules as $rule) {
            $this->applyRule($rule);
        }
    }

    private function applyRule(CityNormalizationRule $rule): void
    {
        $lastVariation = end($this->variations);
        $normalized = $rule->apply($lastVariation);

        if ($normalized !== $lastVariation) {
            $this->variations[] = $normalized;
        }
    }
}
