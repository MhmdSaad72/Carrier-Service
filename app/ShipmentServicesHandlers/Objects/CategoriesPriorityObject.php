<?php

declare(strict_types=1);

namespace App\ShipmentServicesHandlers\Objects;

use App\Models\CategoryDivision;


class CategoriesPriorityObject
{
    protected array $data;

    public function __construct(array|string $data)
    {
        $this->data = is_string($data) ? json_decode($data, true) : $data;
    }

    public function detectDataFormat(): string
    {
        $checkArr = $this->data[array_keys($this->data)[0]] ?? $this->data[0];
        if (key_exists('service_categories', $checkArr)) return 'readable';
        return key_exists('category', $checkArr[0] ?? $checkArr) ? 'readable' : 'db_format';
    }

    public function getReadableFormat(): array
    {
        if ($this->detectDataFormat() == 'readable') {
            return $this->data;
        }
        $all_divisions = CategoryDivision::with('serviceCategories')->get();
        return array_map(function ($i) use ($all_divisions) {
            $cd = $all_divisions->where('id', $i['id'])->first();
            $cd = $cd->serviceCategories->transform(function ($c) use ($i) {
                $c->selected = in_array($c->id, is_array($i['categories_ids']) ? $i['categories_ids'] : [$i['categories_ids']]);
                return $c;
            });
            return $cd->toArray();
        }, $this->data);
    }

    public function getDBSaveFormat($asJson = false): array|string|false
    {
        if ($this->detectDataFormat() == 'db_format') {
            return $this->data;
        }
        $arr = [];
        array_map(function ($v) use (&$arr) {
            $categories = array_values(array_filter($v['service_categories'] ?? $v, fn($c) => $c['selected']));
            //dd($v, $categories);
            $ids = count($categories) == 0 ? [] : (
                $v['allow_multi'] ?? ($v[0]['category_division']['allow_multi'] ?? false) ? array_map(fn($c) => $c['id'], $categories) : $categories[0]['id']
            );

            if (!empty($ids)) {
                $devisionKey = $v['division'] ?? $v[0]['division'];
                $divisionId =  $v['id'] ?? $v[0]['category_division']['id'];
                $arr[$devisionKey] = ['id' => $divisionId, 'categories_ids' => $ids ?? []];
            }
            return $v;
        }, $this->data);

        return $asJson ? json_encode($arr) : $arr;
    }
}
