<?php



namespace App\Services;



use App\Models\Banner;

use App\Models\BannerCategory;

use App\Models\Role;

use Illuminate\Http\Request;

use Illuminate\Support\Collection;

use Illuminate\Validation\Rule;



class BannerOptionService

{
    /**
     * Income artwork is administered independently of the Role records.  Keep
     * these canonical values available even when a corresponding Role has not
     * been created yet, otherwise the template upload and mobile dropdown can
     * silently lose an option.
     */
    public const INCOME_BASE_TEMPLATES = [
        'TM (8%)',
        'Bronze Director',
        'Silver Director',
        'Gold Director',
        'Star Director',
        'Diamond Director',
        'Crown Director',
    ];


    public function categories(): Collection

    {

        return BannerCategory::query()

            ->active()

            ->orderBy('sort_order', 'asc')

            ->orderBy('id', 'asc')

            ->get();

    }



    public function templateOptions(): array

    {

        return Role::query()

            ->whereHas('designation', function ($q) {

                $q->where('name', 'Director');

            })

            ->where('name', 'like', '%Director%')

            ->orderBy('name')

            ->pluck('name')

            ->map(fn ($name) => trim(preg_replace('/\s*\(.*?\)\s*/', '', $name)))

            ->filter()

            ->unique()

            ->values()

            ->all();

    }

    public function incomeTemplateOptions(): array
    {
        return collect(array_merge(self::INCOME_BASE_TEMPLATES, $this->templateOptions()))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }



    public function templateDropdownOptions(?int $categoryId = null): array

    {

        return collect($this->templateValues($categoryId))

            ->map(fn (string $template) => [

                'value' => $template,

                'label' => app(BannerOptionNameService::class)->label(($this->resolveCategory($categoryId)?->slug ?? 'income').'.template', $template),

            ])

            ->values()

            ->all();

    }



    public function templateValues(?int $categoryId = null): array

    {

        $category = $this->resolveCategory($categoryId);

        if ($category) {

            $categoryOptions = $this->categoryTemplateOptions($category);

            if ($categoryOptions !== []) {

                return $categoryOptions;

            }

        }



        return collect($this->templateOptions())

            ->filter()

            ->unique()

            ->values()

            ->all();

    }



    public function validatePayload(Request $request, ?Banner $existingBanner = null, bool $requireUserSelection = false): array

    {

        $categoryIdRule = $existingBanner

            ? ['sometimes', 'integer', 'exists:banner_categories,id']

            : ['required', 'integer', 'exists:banner_categories,id'];



        $rules = [

            'banner_category_id' => $categoryIdRule,

            'status' => ['nullable', Rule::in(Banner::STATUSES)],

            'user_id' => ['nullable', 'exists:users,id'],

            'achievement_month' => ['nullable', 'string', 'max:7'],

        ];



        // Validate the category ID first to determine the fields

        $tempData = $request->validate([

            'banner_category_id' => $categoryIdRule,

        ]);



        $category = $this->resolveCategory($tempData['banner_category_id'] ?? $existingBanner?->banner_category_id);



        if (! $category) {

            abort(422, 'Banner category is required.');

        }



        abort_if($request->is('api/*') && $category->status !== 'Active', 422, 'This banner category is hidden.');

        $slug = $category->slug;
        if ($request->is('api/*')) {
            $names = app(BannerOptionNameService::class);
            if ($request->has('selected_system')) {
                $allowedSystems = $slug === 'consistency' ? ['150pv', '300pv'] : ($slug === 'income' ? ['LTD System', 'ST System'] : []);
                $request->merge(['selected_system' => $names->canonicalValue($slug.($slug === 'consistency' ? '.pv' : '.system'), $request->input('selected_system'), $allowedSystems)]);
            }
            if ($request->has('template_name')) {
                $allowedTemplates = $this->templateValues($category->id);
                if ($slug === 'income' && in_array($request->input('selected_system'), ['LTD System', 'ST System'], true)) {
                    // Income options are not limited to Role records.  In
                    // particular TM (8%) is an administered template, and a
                    // mobile client can submit its renamed display label.
                    $allowedTemplates = $this->incomeTemplateOptions();
                    if ($request->input('selected_system') === 'LTD System') $allowedTemplates = array_map(fn ($name) => 'DM '.$name, $allowedTemplates);
                }
                $request->merge(['template_name' => $names->canonicalValue($slug.'.template', $request->input('template_name'), $allowedTemplates)]);
            }
        }


        if (in_array($slug, ['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {

            if ($slug === 'expert_certificate_4_7_days') $request->merge(['template_name' => $category->name]);
            if ($slug === 'trophy_achievement') {
                $trophy = $request->input('template_name', $existingBanner?->template_name);
                if (!$trophy || $trophy === $category->name) $trophy = AdditionalBannerTemplateService::TROPHIES[0];
                $request->merge(['template_name' => app(BannerOptionNameService::class)->canonicalValue(
                    'trophy_achievement.template', $trophy, AdditionalBannerTemplateService::TROPHIES
                )]);
            }

            if ($slug === 'expert_certificate_4_7_days') $rules['source_photo_2'] = ['prohibited'];

            $rules['user_name'] = ['required', 'string', 'max:191'];

            $rules['template_name'] = in_array($slug, ['trophy_achievement', 'expert_certificate_4_7_days']) ? ['required', 'string'] : ['required', \Illuminate\Validation\Rule::in(\App\Models\SkillLevel::pluck('name')->all())];
            if ($slug === 'trophy_achievement') $rules['template_name'] = ['required', \Illuminate\Validation\Rule::in(AdditionalBannerTemplateService::TROPHIES)];

            $rules['source_photo'] = $existingBanner || $slug === 'happy_delivery' ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

            if (!in_array($slug, ['trophy_achievement', 'expert_certificate_4_7_days'])) $rules['source_photo_2'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
            if ($slug === 'happy_delivery' && !$existingBanner?->source_photo_2) $rules['source_photo_2'][0] = 'required';

        }



        if ($slug === BannerCategory::SLUG_WELCOME) {

            $rules['new_joiner_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['team_leader_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['source_photo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        } elseif ($slug === BannerCategory::SLUG_CONSISTENCY) {

            $rules['user_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['template_name'] = $existingBanner ? ['sometimes', 'string', 'in:Learning Mode,Teaching Mode,Duplication Mode,SM'] : ['required', 'string', 'in:Learning Mode,Teaching Mode,Duplication Mode,SM'];

            $rules['selected_system'] = $existingBanner ? ['sometimes', 'string', 'in:150pv,300pv'] : ['required', 'string', 'in:150pv,300pv'];

            $rules['source_photo'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

            $rules['source_photo_2'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        } elseif ($slug === BannerCategory::SLUG_INCOME) {

            $rules['user_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['monthly_income'] = $existingBanner ? ['sometimes', 'numeric', 'min:0'] : ['required', 'numeric', 'min:0'];

            $rules['selected_system'] = $existingBanner ? ['sometimes', 'string', 'in:LTD System,ST System'] : ['required', 'string', 'in:LTD System,ST System'];

            $rules['template_name'] = $existingBanner ? ['sometimes', 'string'] : ['required', 'string'];

            $rules['source_photo'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

            $rules['source_photo_2'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        } elseif ($slug === BannerCategory::SLUG_MODE_ACHIEVEMENT) {

            $rules['user_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['dm_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['template_name'] = $existingBanner ? ['sometimes', 'string', 'in:FAST START TM (TM),DUPLICATION MODE (DM)'] : ['required', 'string', 'in:FAST START TM (TM),DUPLICATION MODE (DM)'];

            $rules['source_photo'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

            $rules['source_photo_2'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        } elseif ($slug === BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

            $rules['user_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['dm_name'] = $existingBanner ? ['sometimes', 'string', 'max:191'] : ['required', 'string', 'max:191'];

            $rules['template_name'] = $existingBanner ? ['sometimes', 'string', 'in:12% ABD Achiever,Bronze Director,Silver Director,Gold Director,Star Director,Diamond Director,Crown Director'] : ['required', 'string', 'in:12% ABD Achiever,Bronze Director,Silver Director,Gold Director,Star Director,Diamond Director,Crown Director'];

            $rules['source_photo'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

            $rules['source_photo_2'] = $existingBanner ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'] : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];

        }



        $payload = $request->validate($rules);

        $payload['banner_category'] = $category;

        $payload['category'] = $category->name;



        return $payload;

    }



    public function resolvePostedLabel(?string $achievementMonth = null): string

    {

        if ($achievementMonth) {

            return date('F Y', strtotime($achievementMonth . '-01'));

        }



        return now()->format('F Y');

    }



    public function transformCategory($category): array

    {

        return [

            'id' => $category->id,

            'name' => $category->display_name,
            'label' => $category->display_name,

            'slug' => $category->slug,

            'status' => $category->status,

            'requires_monthly_income' => $category->requires_monthly_income,

            'requires_achievement_month' => $category->requires_achievement_month,

        ];

    }



    private function categoryTemplateOptions(?BannerCategory $category): array

    {

        return match ($category?->slug) {

            BannerCategory::SLUG_CONSISTENCY => [

                'Learning Mode',

                'Teaching Mode',

                'Duplication Mode',

                'SM',

            ],

            BannerCategory::SLUG_INCOME => array_merge(
                $this->incomeTemplateOptions(),
                array_map(fn($t) => 'DM ' . $t, $this->incomeTemplateOptions())
            ),

            BannerCategory::SLUG_MODE_ACHIEVEMENT => [

                'FAST START TM (TM)',

                'DUPLICATION MODE (DM)',

            ],

            BannerCategory::SLUG_LEVEL_ACHIEVEMENT => [

                '12% ABD Achiever',

                'Bronze Director',

                'Silver Director',

                'Gold Director',

                'Star Director',

                'Diamond Director',

                'Crown Director',

            ],

            'mci_achievement', 'happy_delivery' => \App\Models\SkillLevel::orderBy('id')->pluck('name')->all(),

            'trophy_achievement' => AdditionalBannerTemplateService::TROPHIES,

            'expert_certificate_4_7_days' => ['4–7 Days Expert Certificate'],

            default => [],

        };

    }



    private function resolveCategory(?int $categoryId): ?BannerCategory

    {

        if (! $categoryId) {

            return null;

        }



        return BannerCategory::query()->find($categoryId);

    }

}
