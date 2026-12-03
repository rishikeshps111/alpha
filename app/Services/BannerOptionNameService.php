<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BannerOptionNameService
{
    private ?array $names = null;

    public function names(): array
    {
        if ($this->names !== null) {
            return $this->names;
        }
        $this->names = [];
        if (Schema::hasTable('banner_option_names')) {
            foreach (DB::table('banner_option_names')->get() as $row) {
                // Skill modes use the same names as the user module, without banner-specific aliases.
                if (in_array($row->group_key, ['mci_achievement.template', 'happy_delivery.template'], true)) continue;
                $this->names[$row->group_key][$row->option_value] = $row->display_name;
            }
        }

        return $this->names;
    }

    public function label(string $group, ?string $value): ?string
    {
        return $value === null ? null : ($this->names()[$group][$value] ?? $value);
    }

    public function canonicalValue(string $group, mixed $value, array $allowed): mixed
    {
        if (!is_string($value) || in_array($value, $allowed, true)) return $value;
        $matches = array_values(array_filter($allowed, fn ($canonical) => $this->label($group, $canonical) === $value));
        return count($matches) === 1 ? $matches[0] : $value;
    }

    public function options(string $group, array $values): array
    {
        return array_map(fn ($value) => ['value' => $value, 'label' => $this->label($group, $value)], array_values($values));
    }

    public function definitions(): array
    {
        $base = app(BannerOptionService::class)->incomeTemplateOptions();

        return [
            'category.display' => Schema::hasTable('banner_categories') ? \App\Models\BannerCategory::orderBy('sort_order')->pluck('name')->all() : [],
            'trophy_achievement.template' => AdditionalBannerTemplateService::TROPHIES,
            'expert_certificate_4_7_days.template' => ['4–7 Days Expert Certificate'],
            'consistency.template' => ['Learning Mode', 'Teaching Mode', 'Duplication Mode', 'SM'],
            'consistency.pv' => ['150pv', '300pv'],
            'income.system' => ['LTD System', 'ST System'],
            'income.template' => array_values(array_unique(array_merge($base, array_map(fn ($value) => 'DM '.$value, $base)))),
            'mode_achievement.template' => ['FAST START TM (TM)', 'DUPLICATION MODE (DM)'],
            'level_achievement.template' => ['12% ABD Achiever', 'Bronze Director', 'Silver Director', 'Gold Director', 'Star Director', 'Diamond Director', 'Crown Director'],
        ];
    }

    public function schema(array $schema): array
    {
        foreach ($schema as $category => &$section) {
            $stored = Schema::hasTable('banner_categories') ? \App\Models\BannerCategory::where('slug', $category)->first() : null;
            $section['label'] = $this->label('category.display', $stored?->name ?? ($section['display_name'] ?? $category));
            foreach ($section['fields'] as &$field) {
                if (empty($field['options'])) {
                    continue;
                }
                $group = $field['name'] === 'selected_system' ? $category.($category === 'consistency' ? '.pv' : '.system') : $category.'.template';
                $field['options'] = $this->renameOptions($group, $field['options']);
            }
            unset($field);
        }
        unset($section);

        return $schema;
    }

    private function renameOptions(string $group, array $options): array
    {
        foreach ($options as &$option) {
            if (! is_array($option)) {
                continue;
            }
            if (array_key_exists('value', $option)) {
                $option['label'] = $this->names()[$group][$option['value']] ?? $option['label'] ?? $option['value'];
            } else {
                $option = $this->renameOptions($group, $option);
            }
        }
        unset($option);

        return $options;
    }
}
