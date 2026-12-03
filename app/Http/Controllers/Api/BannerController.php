<?php



namespace App\Http\Controllers\Api;



use App\Http\Controllers\Controller;

use App\Models\Banner;

use App\Models\BannerLike;

use App\Services\BannerGeneratorService;

use App\Services\BannerOptionService;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\File;

use Illuminate\Support\Str;



class BannerController extends Controller

{

    public function __construct(

        private readonly BannerGeneratorService $bannerGenerator,

        private readonly BannerOptionService $bannerOptions,

    )

    {

    }



    public function categories()

    {

        $categories = $this->bannerOptions->categories();



        return response()->json([

            'status' => true,

            'message' => 'Banner categories fetched successfully',

            'total' => $categories->count(),

            'data' => $categories->map(fn ($category) => $this->bannerOptions->transformCategory($category)),

        ]);

    }



    public function templates(Request $request)

    {

        $categoryId = $request->query('banner_category_id');

        $system = $request->query('selected_system') ?? $request->query('system');



        $category = null;

        if ($categoryId) {

            $category = \App\Models\BannerCategory::active()->findOrFail($categoryId);

        }



        if ($category && $category->slug === \App\Models\BannerCategory::SLUG_INCOME) {
            $system = app(\App\Services\BannerOptionNameService::class)->canonicalValue('income.system', $system, ['LTD System', 'ST System']);

            $baseTemplates = $this->bannerOptions->incomeTemplateOptions();

            if ($system === 'LTD System') {

                $templateValues = array_map(fn($t) => 'DM ' . $t, $baseTemplates);

            } elseif ($system === 'ST System') {

                $templateValues = $baseTemplates;

            } else {

                $templateValues = $this->bannerOptions->templateValues($categoryId);

            }

        } else {

            $templateValues = $this->bannerOptions->templateValues($categoryId);

        }



        $templates = collect($templateValues)

            ->values()

            ->map(fn ($template, $index) => [

                'id' => $index + 1,

                'name' => $category?->slug === 'expert_certificate_4_7_days' ? app(\App\Services\BannerOptionNameService::class)->label('expert_certificate_4_7_days.template', $template) : $template,

                'value' => $template,

                'label' => app(\App\Services\BannerOptionNameService::class)->label(($category?->slug ?? 'income').'.template', $template),

            ]);



        return response()->json([

            'status' => true,

            'message' => 'Banner templates fetched successfully',

            'total' => $templates->count(),

            'data' => $templates,

        ]);

    }



    public function consistencyModes()

    {

        $data = ['Learning Mode', 'Teaching Mode', 'Duplication Mode', 'SM'];

        return response()->json([

            'status' => true,

            'message' => 'Consistency modes fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('consistency.template', $value), $data),

        ]);

    }



    public function pvOptions()

    {

        $data = ['150pv', '300pv'];

        return response()->json([

            'status' => true,

            'message' => 'PV options fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('consistency.pv', $value), $data),

        ]);

    }



    public function incomeSystems()

    {

        $data = ['LTD System', 'ST System'];

        return response()->json([

            'status' => true,

            'message' => 'Income systems fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('income.system', $value), $data),

        ]);

    }



    public function incomeTemplates(Request $request)

    {

        $system = $request->query('system', 'LTD System');
        $system = app(\App\Services\BannerOptionNameService::class)->canonicalValue('income.system', $system, ['LTD System', 'ST System']);

        $baseTemplates = $this->bannerOptions->incomeTemplateOptions();

        

        $data = ($system === 'LTD System')

            ? array_map(fn($t) => 'DM ' . $t, $baseTemplates)

            : $baseTemplates;



        return response()->json([

            'status' => true,

            'message' => 'Income templates fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('income.template', $value), array_values($data)),

        ]);

    }



    public function modeAchievements()

    {

        $data = ['FAST START TM (TM)', 'DUPLICATION MODE (DM)'];

        return response()->json([

            'status' => true,

            'message' => 'Mode achievements fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('mode_achievement.template', $value), $data),

        ]);

    }



    public function levelAchievements()

    {

        $data = [

            '12% ABD Achiever',

            'Bronze Director',

            'Silver Director',

            'Gold Director',

            'Star Director',

            'Diamond Director',

            'Crown Director'

        ];

        return response()->json([

            'status' => true,

            'message' => 'Level achievements fetched successfully',

            'data' => array_map(fn ($value) => app(\App\Services\BannerOptionNameService::class)->label('level_achievement.template', $value), $data),

        ]);

    }



    public function formSchema()

    {

        $baseTemplates = $this->bannerOptions->templateOptions();

        $stRoles = array_map(fn($t) => ['value' => $t, 'label' => $t], $baseTemplates);

        $ltdRoles = array_map(fn($t) => ['value' => 'DM ' . $t, 'label' => 'DM ' . $t], $baseTemplates);



        $distributorField = [

            'name' => 'user_id',

            'label' => 'Select Distributor (Optional)',

            'type' => 'select_search',

            'required' => false,

            'search_url' => '/api/banner/distributors',

        ];



        $achievementMonthField = [

            'name' => 'achievement_month',

            'label' => 'Achievement Month (Optional)',

            'type' => 'month',

            'required' => false,

        ];



        $schema = [

            'welcome' => [

                'display_name' => 'Welcome Banner',

                'fields' => [

                    $distributorField,

                    [

                        'name' => 'new_joiner_name',

                        'label' => 'Enter New Joiner Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'team_leader_name',

                        'label' => 'Enter Team Leader Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    $achievementMonthField,

                    [

                        'name' => 'source_photo',

                        'label' => 'Upload Photo',

                        'type' => 'file',

                        'required' => false,

                    ],

                ]

            ],

            'consistency' => [

                'display_name' => 'Consistency Banner',

                'fields' => [

                    $distributorField,

                    [

                        'name' => 'user_name',

                        'label' => 'Enter Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'template_name',

                        'label' => 'Choose Mode',

                        'type' => 'select',

                        'required' => true,

                        'options' => [

                            ['value' => 'Learning Mode', 'label' => 'Learning Mode'],

                            ['value' => 'Teaching Mode', 'label' => 'Teaching Mode'],

                            ['value' => 'Duplication Mode', 'label' => 'Duplication Mode'],

                            ['value' => 'SM', 'label' => 'SM'],

                        ]

                    ],

                    [

                        'name' => 'selected_system',

                        'label' => 'Choose PV',

                        'type' => 'select',

                        'required' => true,

                        'options' => [

                            ['value' => '150pv', 'label' => '150pv'],

                            ['value' => '300pv', 'label' => '300pv'],

                        ]

                    ],

                    $achievementMonthField,

                    [

                        'name' => 'source_photo',

                        'label' => 'Choose Picture 1',

                        'type' => 'file',

                        'required' => true,

                    ],

                    [

                        'name' => 'source_photo_2',

                        'label' => 'Choose Picture 2',

                        'type' => 'file',

                        'required' => true,

                    ],

                ]

            ],



            'income' => [

                'display_name' => 'Income Banner',

                'fields' => [

                    $distributorField,

                    [

                        'name' => 'user_name',

                        'label' => 'Enter Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'monthly_income',

                        'label' => 'Enter Income (Ã¢â€šÂ¹)',

                        'type' => 'number',

                        'required' => true,

                    ],

                    [

                        'name' => 'selected_system',

                        'label' => 'Choose System',

                        'type' => 'select',

                        'required' => true,

                        'options' => [

                            ['value' => 'LTD System', 'label' => 'LTD System'],

                            ['value' => 'ST System', 'label' => 'ST System'],

                        ]

                    ],

                    [

                        'name' => 'template_name',

                        'label' => 'Choose Template',

                        'type' => 'select',

                        'required' => true,

                        'depends_on' => 'selected_system',

                        'options' => [

                            'LTD System' => array_values($ltdRoles),

                            'ST System' => array_values($stRoles)

                        ]

                    ],

                    $achievementMonthField,

                    [

                        'name' => 'source_photo',

                        'label' => 'Choose Picture 1',

                        'type' => 'file',

                        'required' => true,

                    ],

                    [

                        'name' => 'source_photo_2',

                        'label' => 'Choose Picture 2',

                        'type' => 'file',

                        'required' => true,

                    ],

                ]

            ],

            'mode_achievement' => [

                'display_name' => 'Mode Achievement Banner',

                'fields' => [

                    $distributorField,

                    [

                        'name' => 'user_name',

                        'label' => 'Enter Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'dm_name',

                        'label' => 'Enter DM Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'template_name',

                        'label' => 'Choose Mode',

                        'type' => 'select',

                        'required' => true,

                        'options' => [

                            ['value' => 'FAST START TM (TM)', 'label' => 'Fast start TM'],

                            ['value' => 'DUPLICATION MODE (DM)', 'label' => 'Duplication mode (DM)']

                        ]

                    ],

                    $achievementMonthField,

                    [

                        'name' => 'source_photo',

                        'label' => 'Choose Picture 1',

                        'type' => 'file',

                        'required' => true,

                    ],

                    [

                        'name' => 'source_photo_2',

                        'label' => 'Choose Picture 2',

                        'type' => 'file',

                        'required' => true,

                    ],

                ]

            ],

            'level_achievement' => [

                'display_name' => 'Level Achievement Banner',

                'fields' => [

                    $distributorField,

                    [

                        'name' => 'user_name',

                        'label' => 'Enter Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'dm_name',

                        'label' => 'Enter DM Name',

                        'type' => 'text',

                        'required' => true,

                    ],

                    [

                        'name' => 'template_name',

                        'label' => 'Choose Level',

                        'type' => 'select',

                        'required' => true,

                        'options' => [

                            ['value' => '12% ABD Achiever', 'label' => '12% ABD Achiever'],

                            ['value' => 'Bronze Director', 'label' => 'Bronze Director'],

                            ['value' => 'Silver Director', 'label' => 'Silver Director'],

                            ['value' => 'Gold Director', 'label' => 'Gold Director'],

                            ['value' => 'Star Director', 'label' => 'Star Director'],

                            ['value' => 'Diamond Director', 'label' => 'Diamond Director'],

                            ['value' => 'Crown Director', 'label' => 'Crown Director']

                        ]

                    ],

                    $achievementMonthField,

                    [

                        'name' => 'source_photo',

                        'label' => 'Choose Picture 1',

                        'type' => 'file',

                        'required' => true,

                    ],

                    [

                        'name' => 'source_photo_2',

                        'label' => 'Choose Picture 2',

                        'type' => 'file',

                        'required' => true,

                    ],

                ]

            ]

        ];





        foreach (['mci_achievement' => 'MCI Achievement', 'happy_delivery' => 'Happy Delivery', 'trophy_achievement' => 'Trophy Achievement', 'expert_certificate_4_7_days' => '4–7 Days Expert Certificate'] as $slug => $name) {

            $fields = [['name' => 'user_name', 'label' => 'Enter Name', 'type' => 'text', 'required' => true]];
            if ($slug === 'trophy_achievement') {
                $fields[] = ['name' => 'template_name', 'label' => 'Choose Trophy', 'type' => 'select', 'required' => true,
                    'options' => app(\App\Services\BannerOptionNameService::class)->options('trophy_achievement.template', \App\Services\AdditionalBannerTemplateService::TROPHIES)];
            }

            if (!in_array($slug, ['trophy_achievement', 'expert_certificate_4_7_days'])) $fields[] = ['name' => 'template_name', 'label' => 'Choose Mode', 'type' => 'select', 'required' => true,

                'options' => \App\Models\SkillLevel::orderBy('id')->get()->map(fn ($skill) => ['value' => $skill->name, 'label' => $skill->name, 'skill_level_id' => $skill->id])->all()];

            if ($slug !== 'happy_delivery') $fields[] = ['name' => 'source_photo', 'label' => $slug === 'expert_certificate_4_7_days' ? 'Choose Image (Your Image)' : ($slug === 'trophy_achievement' ? 'Your Image with Trophy' : 'Your Image'), 'type' => 'file', 'required' => true];

            if (!in_array($slug, ['trophy_achievement', 'expert_certificate_4_7_days'])) $fields[] = ['name' => 'source_photo_2', 'label' => $slug === 'mci_achievement' ? 'MCI Payout Image' : 'Products Image', 'type' => 'file', 'required' => true];

            $schema[$slug] = ['display_name' => $slug === 'expert_certificate_4_7_days' ? app(\App\Services\BannerOptionNameService::class)->label('category.display', $name) : $name, 'fields' => $fields];

        }

        $visibleSlugs = $this->bannerOptions->categories()->pluck('slug')->all();

        $schema = array_intersect_key($schema, array_flip($visibleSlugs));



        return response()->json([

            'status' => true,

            'message' => 'Form schema fetched successfully',

            'data' => app(\App\Services\BannerOptionNameService::class)->schema($schema)

        ]);

    }



    public function distributors(Request $request)

    {

        $query = \App\Models\User::query()

            ->select(['id', 'name', 'distributor_id', 'phone'])

            ->orderBy('name');



        if ($request->filled('search')) {

            $search = $request->query('search');

            $query->where(function ($q) use ($search) {

                $q->where('name', 'like', '%' . $search . '%')

                  ->orWhere('distributor_id', 'like', '%' . $search . '%')

                  ->orWhere('phone', 'like', '%' . $search . '%');

            });

        }



        $users = $query->limit(100)->get();



        return response()->json([

            'status' => true,

            'message' => 'Distributors fetched successfully',

            'data' => $users

        ]);

    }



    public function index(Request $request)

    {

        $user = $request->user();

        $status = $request->filled('status')

            ? strtolower((string) $request->status)

            : 'active';



        $query = Banner::withCount('likes')->whereHas('bannerCategory', fn ($q) => $q->active())

            ->where('status', 'approved')

            ->latest('id');



        $scope = $request->query('scope', 'all');

        if ($scope === 'mine') {

            $query->where('user_id', $user->id);

        } elseif ($scope === 'team') {

            $query->where(function ($q) use ($user) {

                $q->where('user_id', $user->id)

                  ->orWhereHas('user', function ($uq) use ($user) {

                      $uq->where('upline_id', $user->id)

                         ->orWhere('director_id', $user->id)

                         ->orWhere('star_level_id', $user->id);

                  });

            });

        }



        if ($request->filled('search')) {

            $query->where(function ($builder) use ($request) {

                $builder

                    ->where('user_name', 'like', '%' . $request->search . '%')

                    ->orWhere('distributor_id', 'like', '%' . $request->search . '%')

                    ->orWhere('template_name', 'like', '%' . $request->search . '%')

                    ->orWhere('category', 'like', '%' . $request->search . '%');

            });

        }



        $banners = $query->get();



        return response()->json([

            'status' => true,

            'message' => 'Banner list fetched successfully',

            'total' => $banners->count(),

            'template_options' => collect($this->bannerOptions->templateOptions())->values(),

            'category_options' => $this->bannerOptions->categories()->map(fn ($category) => $this->bannerOptions->transformCategory($category)),

            'data' => $banners->map(fn (Banner $banner) => $this->transformBanner($banner, $user)),

        ]);

    }



    public function store(Request $request)

    {

        $payload = $this->bannerOptions->validatePayload($request);



        $categorySlug = $payload['banner_category']->slug;

        $categoryName = $payload['category'];



        $userName = ($categorySlug === \App\Models\BannerCategory::SLUG_WELCOME)

            ? $payload['new_joiner_name']

            : $payload['user_name'];



        $distributorUser = null;

        if (!empty($payload['user_id'])) {

            $distributorUser = \App\Models\User::find($payload['user_id']);

        }

        $targetUser = $distributorUser ?? $request->user();



        $sourcePhotoRelativePath = null;

        if ($request->hasFile('source_photo')) {

            $sourcePhotoRelativePath = $this->storeSourcePhoto($request->file('source_photo'));

        }

        

        $sourcePhoto2RelativePath = null;

        if ($request->hasFile('source_photo_2')) {

            $sourcePhoto2RelativePath = $this->storeSourcePhoto($request->file('source_photo_2'));

        }



        // Query template settings to resolve configuration

        $settingQuery = \App\Models\BannerTemplateSetting::where('category', $categoryName);



        if ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

            $settingQuery->where('selected_template', $payload['template_name'])

                         ->where('selected_system', $payload['selected_system']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

            $settingQuery->where('selected_system', $payload['selected_system'])

                         ->where('selected_template', $payload['template_name']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_MODE_ACHIEVEMENT) {

            $settingQuery->where('selected_mode', $payload['template_name']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

            $settingQuery->where('selected_level', $payload['template_name']);

        }



        $templateSetting = in_array($categorySlug, \App\Services\AdditionalBannerTemplateService::SLUGS, true)

            ? app(\App\Services\AdditionalBannerTemplateService::class)->resolve($categorySlug, $categoryName, $payload['template_name'] ?? null)

            : $settingQuery->first();

        $templatePath = null;



        if ($templateSetting && $templateSetting->template_file && is_file(public_path($templateSetting->template_file))) {

            $templatePath = public_path($templateSetting->template_file);

        } else {

            if (app()->environment('testing')) {

                $templatePath = public_path('Banner_1778580803255.png');

            } else {

                if ($sourcePhotoRelativePath) {

                    $this->deleteFileIfExists($sourcePhotoRelativePath);

                }

                if ($sourcePhoto2RelativePath) {

                    $this->deleteFileIfExists($sourcePhoto2RelativePath);

                }

                return response()->json([

                    'status' => false,

                    'message' => 'No active template file found in settings for the selected options.',

                    'errors' => [

                        'banner_category_id' => ['No active template file found in settings for the selected options.']

                    ]

                ], 422);

            }

        }



        $genPayload = [

            'template_path' => $templatePath,

            'photo_path' => $sourcePhotoRelativePath ? public_path($sourcePhotoRelativePath) : null,

            'photo_path_2' => $sourcePhoto2RelativePath ? public_path($sourcePhoto2RelativePath) : null,

            'user_name' => $userName,

            'monthly_income' => $payload['monthly_income'] ?? null,

            'posted_label' => $this->bannerOptions->resolvePostedLabel($payload['achievement_month'] ?? null),

            'category_slug' => $categorySlug,

            'team_leader_name' => $payload['team_leader_name'] ?? null,

        ];



        if (in_array($categorySlug, ['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = $categoryName;

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_WELCOME) {

            $genPayload['template_name'] = 'WELCOME';

            $genPayload['category'] = 'LEADER: ' . $payload['team_leader_name'];

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'CONSISTENCY';

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = $payload['selected_system'];

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_MODE_ACHIEVEMENT) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'DM: ' . ($payload['dm_name'] ?? '');

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'DM: ' . ($payload['dm_name'] ?? '');

        }



        try {

            $generatedBannerRelativePath = $this->bannerGenerator->generate($genPayload);

        } catch (\Throwable $exception) {

            if ($sourcePhotoRelativePath) {

                $this->deleteFileIfExists($sourcePhotoRelativePath);

            }

            if ($sourcePhoto2RelativePath) {

                $this->deleteFileIfExists($sourcePhoto2RelativePath);

            }



            throw $exception;

        }



        $banner = Banner::create([

            'user_id' => $targetUser?->id,

            'banner_category_id' => $payload['banner_category']->id,

            'user_name' => $userName,

            'team_leader_name' => $payload['team_leader_name'] ?? null,

            'dm_name' => $payload['dm_name'] ?? null,

            'user_phone' => $targetUser?->phone,

            'distributor_id' => $targetUser?->distributor_id,

            'category' => $payload['category'],

            'selected_system' => $payload['selected_system'] ?? null,

            'template_name' => $payload['template_name'] ?? 'Welcome',

            'monthly_income' => $payload['monthly_income'] ?? null,

            'achievement_month' => $payload['achievement_month'] ?? null,

            'source_photo' => $sourcePhotoRelativePath,

            'source_photo_2' => $sourcePhoto2RelativePath,

            'generated_banner' => $generatedBannerRelativePath,

            'status' => $payload['status'] ?? 'approved',

            'posted_at' => now(),

        ]);



        return response()->json([

            'status' => true,

            'message' => 'Banner created successfully',

            'data' => $this->transformBanner($banner, $request->user()),

        ], 201);

    }



    public function preview(Request $request)

    {

        $payload = $this->bannerOptions->validatePayload($request);

        $categorySlug = $payload['banner_category']->slug;

        $categoryName = $payload['category'];

        $userName = $categorySlug === \App\Models\BannerCategory::SLUG_WELCOME

            ? $payload['new_joiner_name']

            : $payload['user_name'];



        $sourcePhotoRelativePath = $request->hasFile('source_photo')

            ? $this->storeSourcePhoto($request->file('source_photo'))

            : null;

        $sourcePhoto2RelativePath = $request->hasFile('source_photo_2')

            ? $this->storeSourcePhoto($request->file('source_photo_2'))

            : null;

        $generatedBannerRelativePath = null;



        try {

            $settingQuery = \App\Models\BannerTemplateSetting::where('category', $categoryName);



            if ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

                $settingQuery->where('selected_template', $payload['template_name'])

                    ->where('selected_system', $payload['selected_system']);

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

                $settingQuery->where('selected_system', $payload['selected_system'])

                    ->where('selected_template', $payload['template_name']);

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_MODE_ACHIEVEMENT) {

                $settingQuery->where('selected_mode', $payload['template_name']);

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

                $settingQuery->where('selected_level', $payload['template_name']);

            }



            $templateSetting = in_array($categorySlug, \App\Services\AdditionalBannerTemplateService::SLUGS, true)

            ? app(\App\Services\AdditionalBannerTemplateService::class)->resolve($categorySlug, $categoryName, $payload['template_name'] ?? null)

            : $settingQuery->first();

            $templatePath = $templateSetting?->template_file && is_file(public_path($templateSetting->template_file))

                ? public_path($templateSetting->template_file)

                : null;



            if (!$templatePath) {

                return response()->json([

                    'status' => false,

                    'message' => 'No active template file found in settings for the selected options.',

                ], 422);

            }



            $generatorPayload = [

                'template_path' => $templatePath,

                'photo_path' => $sourcePhotoRelativePath ? public_path($sourcePhotoRelativePath) : null,

                'photo_path_2' => $sourcePhoto2RelativePath ? public_path($sourcePhoto2RelativePath) : null,

                'user_name' => $userName,

                'monthly_income' => $payload['monthly_income'] ?? null,

                'posted_label' => $this->bannerOptions->resolvePostedLabel($payload['achievement_month'] ?? null),

                'category_slug' => $categorySlug,

                'team_leader_name' => $payload['team_leader_name'] ?? null,

                'output_directory' => 'uploads/banner_previews',

            ];



            if (in_array($categorySlug, ['mci_achievement','happy_delivery','trophy_achievement','expert_certificate_4_7_days'])) {

                $generatorPayload['template_name'] = $payload['template_name'];

                $generatorPayload['category'] = $categoryName;

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_WELCOME) {

                $generatorPayload['template_name'] = 'WELCOME';

                $generatorPayload['category'] = 'LEADER: ' . $payload['team_leader_name'];

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

                $generatorPayload['template_name'] = $payload['template_name'];

                $generatorPayload['category'] = 'CONSISTENCY';

            } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

                $generatorPayload['template_name'] = $payload['template_name'];

                $generatorPayload['category'] = $payload['selected_system'];

            } else {

                $generatorPayload['template_name'] = $payload['template_name'];

                $generatorPayload['category'] = 'DM: ' . ($payload['dm_name'] ?? '');

            }



            $generatedBannerRelativePath = $this->bannerGenerator->generate($generatorPayload);

            $image = file_get_contents(public_path($generatedBannerRelativePath));



            if ($image === false) {

                throw new \RuntimeException('Unable to read generated banner preview.');

            }



            return response($image, 200, [

                'Content-Type' => 'image/webp',

                'Content-Disposition' => 'inline; filename="banner-preview.webp"',

                'Cache-Control' => 'no-store, private',

            ]);

        } finally {

            $this->deleteFileIfExists($sourcePhotoRelativePath);

            $this->deleteFileIfExists($sourcePhoto2RelativePath);

            $this->deleteFileIfExists($generatedBannerRelativePath);

        }

    }



    public function show(Request $request, $id)

    {

        $banner = $this->findUserBanner($request, $id);



        if (! $banner) {

            return response()->json([

                'status' => false,

                'message' => 'Banner not found',

            ], 404);

        }



        return response()->json([

            'status' => true,

            'message' => 'Banner fetched successfully',

            'data' => $this->transformBanner($banner, $request->user()),

        ]);

    }



    public function update(Request $request, $id)

    {

        $banner = $this->findUserBanner($request, $id);



        if (! $banner) {

            return response()->json([

                'status' => false,

                'message' => 'Banner not found',

            ], 404);

        }



        $payload = $this->bannerOptions->validatePayload($request, $banner);



        $categorySlug = $payload['banner_category']->slug;

        $categoryName = $payload['category'];



        $userName = ($categorySlug === \App\Models\BannerCategory::SLUG_WELCOME)

            ? $payload['new_joiner_name']

            : $payload['user_name'];



        $distributorUser = null;

        if (!empty($payload['user_id'])) {

            $distributorUser = \App\Models\User::find($payload['user_id']);

        }

        $targetUser = $distributorUser ?? $request->user();



        $sourcePhotoRelativePath = $banner->source_photo;

        if ($request->hasFile('source_photo')) {

            $sourcePhotoRelativePath = $this->storeSourcePhoto($request->file('source_photo'));

        }



        $sourcePhoto2RelativePath = $banner->source_photo_2;

        if ($request->hasFile('source_photo_2')) {

            $sourcePhoto2RelativePath = $this->storeSourcePhoto($request->file('source_photo_2'));

        }



        // Query template settings to resolve configuration

        $settingQuery = \App\Models\BannerTemplateSetting::where('category', $categoryName);



        if ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

            $settingQuery->where('selected_template', $payload['template_name'])

                         ->where('selected_system', $payload['selected_system']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

            $settingQuery->where('selected_system', $payload['selected_system'])

                         ->where('selected_template', $payload['template_name']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_MODE_ACHIEVEMENT) {

            $settingQuery->where('selected_mode', $payload['template_name']);

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

            $settingQuery->where('selected_level', $payload['template_name']);

        }



        $templateSetting = in_array($categorySlug, \App\Services\AdditionalBannerTemplateService::SLUGS, true)

            ? app(\App\Services\AdditionalBannerTemplateService::class)->resolve($categorySlug, $categoryName, $payload['template_name'] ?? null)

            : $settingQuery->first();

        $templatePath = null;



        if ($templateSetting && $templateSetting->template_file && is_file(public_path($templateSetting->template_file))) {

            $templatePath = public_path($templateSetting->template_file);

        } else {

            if (app()->environment('testing')) {

                $templatePath = public_path('Banner_1778580803255.png');

            } else {

                if ($request->hasFile('source_photo')) {

                    $this->deleteFileIfExists($sourcePhotoRelativePath);

                }

                if ($request->hasFile('source_photo_2')) {

                    $this->deleteFileIfExists($sourcePhoto2RelativePath);

                }

                return response()->json([

                    'status' => false,

                    'message' => 'No active template file found in settings for the selected options.',

                    'errors' => [

                        'banner_category_id' => ['No active template file found in settings for the selected options.']

                    ]

                ], 422);

            }

        }



        $genPayload = [

            'template_path' => $templatePath,

            'photo_path' => $sourcePhotoRelativePath ? public_path($sourcePhotoRelativePath) : null,

            'photo_path_2' => $sourcePhoto2RelativePath ? public_path($sourcePhoto2RelativePath) : null,

            'user_name' => $userName,

            'monthly_income' => $payload['monthly_income'] ?? null,

            'posted_label' => $this->bannerOptions->resolvePostedLabel($payload['achievement_month'] ?? null),

            'category_slug' => $categorySlug,

            'team_leader_name' => $payload['team_leader_name'] ?? null,

        ];



        if (in_array($categorySlug, ['mci_achievement', 'happy_delivery', 'trophy_achievement', 'expert_certificate_4_7_days'])) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = $categoryName;

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_WELCOME) {

            $genPayload['template_name'] = 'WELCOME';

            $genPayload['category'] = 'LEADER: ' . $payload['team_leader_name'];

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_CONSISTENCY) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'CONSISTENCY';

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_INCOME) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = $payload['selected_system'];

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_MODE_ACHIEVEMENT) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'DM: ' . ($payload['dm_name'] ?? '');

        } elseif ($categorySlug === \App\Models\BannerCategory::SLUG_LEVEL_ACHIEVEMENT) {

            $genPayload['template_name'] = $payload['template_name'];

            $genPayload['category'] = 'DM: ' . ($payload['dm_name'] ?? '');

        }



        try {

            $generatedBannerRelativePath = $this->bannerGenerator->generate($genPayload);

        } catch (\Throwable $exception) {

            if ($request->hasFile('source_photo')) {

                $this->deleteFileIfExists($sourcePhotoRelativePath);

            }

            if ($request->hasFile('source_photo_2')) {

                $this->deleteFileIfExists($sourcePhoto2RelativePath);

            }



            throw $exception;

        }



        if ($request->hasFile('source_photo') && $banner->source_photo) {

            $this->deleteFileIfExists($banner->source_photo);

        }

        if ($request->hasFile('source_photo_2') && $banner->source_photo_2) {

            $this->deleteFileIfExists($banner->source_photo_2);

        }

        $this->deleteFileIfExists($banner->generated_banner);



        $banner->update([

            'user_id' => $targetUser?->id,

            'banner_category_id' => $payload['banner_category']->id,

            'user_name' => $userName,

            'team_leader_name' => $payload['team_leader_name'] ?? null,

            'dm_name' => $payload['dm_name'] ?? null,

            'user_phone' => $targetUser?->phone,

            'distributor_id' => $targetUser?->distributor_id,

            'category' => $payload['category'],

            'selected_system' => $payload['selected_system'] ?? null,

            'template_name' => $payload['template_name'] ?? 'Welcome',

            'monthly_income' => $payload['monthly_income'] ?? null,

            'achievement_month' => $payload['achievement_month'] ?? null,

            'source_photo' => $sourcePhotoRelativePath,

            'source_photo_2' => $sourcePhoto2RelativePath,

            'generated_banner' => $generatedBannerRelativePath,

            'status' => $payload['status'] ?? $banner->status,

            'posted_at' => now(),

        ]);



        return response()->json([

            'status' => true,

            'message' => 'Banner updated successfully',

            'data' => $this->transformBanner($banner->fresh(), $request->user()),

        ]);

    }



    public function destroy(Request $request, $id)

    {

        $banner = $this->findUserBanner($request, $id);



        if (! $banner) {

            return response()->json([

                'status' => false,

                'message' => 'Banner not found',

            ], 404);

        }



        $this->deleteFileIfExists($banner->source_photo);

        $this->deleteFileIfExists($banner->source_photo_2);

        $this->deleteFileIfExists($banner->generated_banner);

        Banner::query()->whereKey($banner->id)->delete();



        return response()->json([

            'status' => true,

            'message' => 'Banner deleted successfully',

        ]);

    }



    private function findUserBanner(Request $request, int|string $id): ?Banner

    {

        $userId = $request->user()->id;



        return Banner::withCount('likes')->whereHas('bannerCategory', fn ($q) => $q->active())

            ->where('id', $id)

            ->where(function ($query) use ($userId) {

                $query->where('user_id', $userId)

                      ->orWhereHas('user', function ($q) use ($userId) {

                          $q->where('upline_id', $userId)

                            ->orWhere('director_id', $userId)

                            ->orWhere('star_level_id', $userId);

                      });

            })

            ->first();

    }



    private function storeSourcePhoto($file): string

    {

        $directory = public_path('uploads/banner_source_photos');

        File::ensureDirectoryExists($directory);



        $filename = now()->format('YmdHis') . '_' . Str::lower((string) Str::uuid()) . '.' . $file->getClientOriginalExtension();

        $filename = app(\App\Services\BannerImageService::class)->store($file, $directory, $filename);



        return 'uploads/banner_source_photos/' . $filename;

    }



    private function deleteFileIfExists(?string $relativePath): void

    {

        if ($relativePath && is_file(public_path($relativePath))) {

            unlink(public_path($relativePath));

        }

    }



    public function like(Request $request, $id)

    {

        $banner = Banner::whereHas('bannerCategory', fn ($q) => $q->active())->findOrFail($id);



        BannerLike::firstOrCreate([

            'user_id' => $request->user()->id,

            'banner_id' => $banner->id,

        ]);



        return response()->json([

            'status' => true,

            'message' => 'Banner liked successfully',

        ]);

    }



    private function transformBanner(Banner $banner, ?\App\Models\User $authUser = null): array

    {

        return [

            'id' => $banner->id,

            'user_id' => $banner->user_id,

            'banner_category_id' => $banner->banner_category_id,

            'banner_category_slug' => $banner->bannerCategory?->slug,

            'user_name' => $banner->user_name,

            'team_leader_name' => $banner->team_leader_name,

            'dm_name' => $banner->dm_name,

            'user_phone' => $banner->user_phone,

            'distributor_id' => $banner->distributor_id,

            'category' => $banner->category,
            'category_label' => $banner->bannerCategory?->display_name ?? $banner->category,

            'selected_system' => $banner->selected_system,

            'template_name' => $banner->template_name,

            'template_label' => app(\App\Services\BannerOptionNameService::class)->label(($banner->bannerCategory?->slug ?? 'income').'.template', $banner->template_name),

            'selected_system_label' => app(\App\Services\BannerOptionNameService::class)->label(($banner->bannerCategory?->slug ?? 'income').($banner->bannerCategory?->slug === 'consistency' ? '.pv' : '.system'), $banner->selected_system),

            'monthly_income' => (float) $banner->monthly_income,

            'achievement_month' => $banner->achievement_month,

            'achievement_month_label' => $banner->achievement_month ? $this->bannerOptions->resolvePostedLabel($banner->achievement_month) : null,

            'status' => $banner->status,

            'source_photo' => $banner->source_photo ? asset($banner->source_photo) : null,

            'source_photo_2' => $banner->source_photo_2 ? asset($banner->source_photo_2) : null,

            'generated_banner' => $banner->generated_banner ? asset($banner->generated_banner) : null,

            'download_url' => $banner->generated_banner ? asset($banner->generated_banner) : null,

            'likes_count' => (int) ($banner->likes_count ?? $banner->likes()->count()),

            'is_liked' => $authUser ? $banner->likes()->where('user_id', $authUser->id)->exists() : false,

            'posted_at' => $banner->posted_at?->format('d-m-Y h:i A'),

            'created_at' => $banner->created_at?->format('d-m-Y h:i A'),

            'updated_at' => $banner->updated_at?->format('d-m-Y h:i A'),

        ];

    }

}

