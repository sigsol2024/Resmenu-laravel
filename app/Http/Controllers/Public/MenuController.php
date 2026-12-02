<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\CustomizationService;
use App\Services\ManagerFeatureAccess;
use App\Services\MenuService;
use App\Services\MenuTemplateRenderService;
use App\Services\QrAnalyticsService;
use App\Services\ReservationSlotService;
use App\Services\SubscriptionService;
use App\Services\UploadService;
use App\Support\LegacyMenuViewData;
use App\Support\MenuTemplateResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class MenuController extends Controller
{
    private const TEMPLATE_SIX_ID = 6;

    private const TEMPLATE_SEVEN_ID = 7;

    public function __construct(
        private MenuService $menu,
        private SubscriptionService $subscriptions,
        private CustomizationService $customization,
        private UploadService $uploads,
        private MenuTemplateResolver $templates,
        private MenuTemplateRenderService $templateRenderer,
        private ReservationSlotService $reservationSlots,
        private ManagerFeatureAccess $features,
        private QrAnalyticsService $qrAnalytics,
    ) {}

    public function show(Request $request, string $slug, ?string $section = null, ?string $category = null): Response|RedirectResponse
    {
        $slug = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));

        if (in_array($section, ['checkout', 'reservation'], true)) {
            abort(404);
        }

        $restaurant = $this->menu->findActiveRestaurantBySlug($slug);

        if (! $restaurant) {
            abort(404, 'Restaurant not found.');
        }

        // QR scan logging when landing from /qr/{slug} → ?src=qr (short dedupe window).
        if ($request->query('src') === 'qr') {
            $dedupeKey = 'qr_scan_recorded_'.(int) $restaurant->id;
            $lastAt = (int) $request->session()->get($dedupeKey, 0);
            if ($lastAt === 0 || (time() - $lastAt) > 90) {
                $this->qrAnalytics->trackScan((int) $restaurant->id, $request);
                $request->session()->put($dedupeKey, time());
            }

            return redirect()->to($request->url());
        }

        $access = $this->subscriptions->checkAccess((int) $restaurant->id);
        if (! $access['valid']) {
            return response()->view('public.subscription-blocked', [
                'restaurant' => $restaurant,
                'access' => $access,
                'uploads' => $this->uploads,
            ]);
        }

        $templateId = (int) ($restaurant->template_id ?? 4);
        if (! $this->templates->supportsTemplate($templateId)) {
            abort(500, 'Menu template not available.');
        }

        $categorySlug = $category !== null ? preg_replace('/[^a-z0-9-]/', '', strtolower($category)) : null;
        $hasCategorySlug = $categorySlug !== null && $categorySlug !== '';

        if ($hasCategorySlug && $templateId !== self::TEMPLATE_SIX_ID) {
            abort(404);
        }

        $sectionSlug = $section !== null ? preg_replace('/[^a-z0-9-]/', '', strtolower($section)) : null;
        $singleSection = $sectionSlug !== null && $sectionSlug !== '';

        if ($templateId === self::TEMPLATE_SIX_ID) {
            return $this->renderTemplateSix(
                $request,
                $restaurant,
                $slug,
                $sectionSlug,
                $categorySlug,
                $templateId,
                $section,
                $category,
            );
        }

        if ($templateId === self::TEMPLATE_SEVEN_ID) {
            return $this->renderTemplateSeven($request, $restaurant, $slug, $sectionSlug, $templateId);
        }

        if ($hasCategorySlug) {
            abort(404);
        }

        if ($singleSection) {
            $sectionRow = $this->menu->sectionWithMenuBySlug($restaurant, $sectionSlug);
            if ($sectionRow === null) {
                abort(404, 'Section not found.');
            }
            $sections = [$sectionRow];
            $sectionsForNav = $this->menu->sectionsForNav((int) $restaurant->id);
        } else {
            $sections = $this->menu->sectionsWithMenu($restaurant);
            $sectionsForNav = $sections;
        }

        $sections = LegacyMenuViewData::normalizeSections($sections);
        $categories = LegacyMenuViewData::flattenCategoriesFromSections($sections);

        $viewData = $this->baseViewData($restaurant, $slug, $templateId, $sections, $categories, $sectionsForNav, [
            'singleSectionView' => $singleSection,
            'menuViewLevel' => $singleSection ? 'section' : 'home',
            'activeSection' => $singleSection ? ($sections[0] ?? null) : null,
            'activeCategory' => null,
        ]);

        return $this->renderMenu($templateId, $viewData);
    }

    private function renderTemplateSeven(
        Request $request,
        $restaurant,
        string $slug,
        ?string $sectionSlug,
        int $templateId,
    ): Response|RedirectResponse {
        unset($request);
        $baseUrl = url('/restaurant/'.$slug);
        $sectionsForNav = $this->menu->sectionsForNav((int) $restaurant->id);

        if ($sectionSlug !== null && $sectionSlug !== '') {
            $sectionRow = $this->menu->sectionWithMenuBySlug($restaurant, $sectionSlug);
            if ($sectionRow === null) {
                abort(404, 'Section not found.');
            }
            $sections = LegacyMenuViewData::normalizeSections([$sectionRow]);
            $categories = LegacyMenuViewData::flattenCategoriesFromSections($sections);
            $activeSection = $sections[0] ?? null;
            $sectionMenuUrl = ($activeSection && ! empty($activeSection['slug']))
                ? $baseUrl.'/'.$activeSection['slug']
                : null;

            return $this->renderMenu($templateId, $this->baseViewData($restaurant, $slug, $templateId, $sections, $categories, $sectionsForNav, array_merge([
                'singleSectionView' => true,
                'menuViewLevel' => 'section',
                'activeSection' => $activeSection,
                'activeCategory' => null,
                'sectionMenuUrl' => $sectionMenuUrl,
                'categoryMenuUrl' => null,
            ], $this->reservationFormPayload($restaurant, $slug))));
        }

        $sections = LegacyMenuViewData::normalizeSections($this->menu->sectionsForHome($restaurant));

        // Template 7 directory must match the sidebar: every nav section gets a landing card.
        $sections = $this->mergeMissingNavSectionsOntoHome($restaurant, $sections, $sectionsForNav);

        $categories = LegacyMenuViewData::flattenCategoriesFromSections($sections);

        return $this->renderMenu($templateId, $this->baseViewData($restaurant, $slug, $templateId, $sections, $categories, $sectionsForNav, array_merge([
            'singleSectionView' => false,
            'menuViewLevel' => 'home',
            'activeSection' => null,
            'activeCategory' => null,
            'sectionMenuUrl' => null,
            'categoryMenuUrl' => null,
            'menuSearchIndex' => $this->menu->menuSearchIndex($restaurant),
        ], $this->reservationFormPayload($restaurant, $slug))));
    }

    /**
     * Ensure every sidebar section also has a landing card (primary or secondary content).
     *
     * @param  list<array<string, mixed>>  $homeSections
     * @param  list<array{id?:int,name?:string,slug?:string}>  $sectionsForNav
     * @return list<array<string, mixed>>
     */
    private function mergeMissingNavSectionsOntoHome($restaurant, array $homeSections, array $sectionsForNav): array
    {
        $bySlug = [];
        foreach ($homeSections as $section) {
            $slug = strtolower(trim((string) ($section['slug'] ?? '')));
            if ($slug !== '') {
                $bySlug[$slug] = $section;
            }
        }

        foreach ($sectionsForNav as $nav) {
            $slug = strtolower(trim((string) ($nav['slug'] ?? '')));
            if ($slug === '' || isset($bySlug[$slug])) {
                continue;
            }

            $full = $this->menu->sectionWithMenuBySlug($restaurant, $slug);
            if ($full === null) {
                continue;
            }

            $itemCount = 0;
            $withItems = [];
            foreach ($full['categories'] ?? [] as $cat) {
                if (! is_array($cat) || empty($cat['is_active'])) {
                    continue;
                }
                $items = $cat['menu_items'] ?? [];
                $count = is_countable($items) ? count($items) : 0;
                if ($count < 1) {
                    continue;
                }
                $itemCount += $count;
                $withItems[] = $cat;
            }

            // Only add directory cards that would show content on the section page.
            if ($withItems === []) {
                continue;
            }

            $full['item_count'] = $itemCount;
            $full['categories'] = $this->menu->stripMenuItemsFromCategories($withItems);
            $bySlug[$slug] = $full;
        }

        $merged = array_values($bySlug);
        usort($merged, static function (array $a, array $b): int {
            return ((int) ($a['display_order'] ?? 0)) <=> ((int) ($b['display_order'] ?? 0));
        });

        return LegacyMenuViewData::normalizeSections($merged);
    }

    private function renderTemplateSix(
        Request $request,
        $restaurant,
        string $slug,
        ?string $sectionSlug,
        ?string $categorySlug,
        int $templateId,
        ?string $requestedSection = null,
        ?string $requestedCategory = null,
    ): Response|RedirectResponse {
        $baseUrl = url('/restaurant/'.$slug);
        $menuViewLevel = 'home';
        $sections = [];
        $sectionsForNav = $this->menu->sectionsForNav((int) $restaurant->id);
        $activeSection = null;
        $activeCategory = null;
        $singleSectionView = false;
        $popularItems = [];

        if ($categorySlug !== null && $categorySlug !== '' && $sectionSlug !== null && $sectionSlug !== '') {
            $result = $this->menu->resolveCategoryAliasInSection($restaurant, $sectionSlug, $categorySlug);
            if ($result === null) {
                // Soft-land on the section page instead of a hard 404 for dead category links.
                $sectionRow = $this->menu->sectionWithCategoriesOnlyBySlug($restaurant, $sectionSlug);
                if ($sectionRow !== null && ! empty($sectionRow['slug'])) {
                    return redirect()->to($baseUrl.'/'.$sectionRow['slug'], 302);
                }
                abort(404, 'Category not found.');
            }

            $canonicalSectionSlug = (string) ($result['section']['slug'] ?? '');
            $canonicalCategorySlug = (string) ($result['category']['slug'] ?? '');
            $rawSection = (string) ($requestedSection ?? $sectionSlug);
            $rawCategory = (string) ($requestedCategory ?? $categorySlug);
            if ($canonicalSectionSlug !== '' && $canonicalCategorySlug !== ''
                && ($rawSection !== $canonicalSectionSlug || $rawCategory !== $canonicalCategorySlug)) {
                return redirect()->to($baseUrl.'/'.$canonicalSectionSlug.'/'.$canonicalCategorySlug, 301);
            }

            $activeSection = LegacyMenuViewData::normalizeSections([$result['section']])[0];
            $activeCategory = LegacyMenuViewData::normalizeCategories([$result['category']])[0];
            $sections = [$activeSection];
            $menuViewLevel = 'category';
            $singleSectionView = true;
        } elseif ($sectionSlug !== null && $sectionSlug !== '') {
            $sectionRow = $this->menu->sectionWithCategoriesOnlyBySlug($restaurant, $sectionSlug);
            if ($sectionRow === null) {
                abort(404, 'Section not found.');
            }
            $canonicalSectionSlug = (string) ($sectionRow['slug'] ?? '');
            $rawSection = (string) ($requestedSection ?? $sectionSlug);
            if ($canonicalSectionSlug !== '' && $rawSection !== $canonicalSectionSlug) {
                return redirect()->to($baseUrl.'/'.$canonicalSectionSlug, 301);
            }
            $activeSection = LegacyMenuViewData::normalizeSections([$sectionRow])[0];
            $sections = [$activeSection];
            $menuViewLevel = 'section';
            $singleSectionView = true;
        } else {
            $sections = LegacyMenuViewData::normalizeSections($this->menu->sectionsForHome($restaurant));
            $popularItems = LegacyMenuViewData::normalizeMenuItems($this->menu->popularMenuItems($restaurant, 3));
            // Always stay on the restaurant landing — do not auto-skip to a sole section.
            $menuViewLevel = 'home';
        }

        $extraPopular = ($menuViewLevel === 'home') ? ['popularItems' => $popularItems ?? []] : [];

        $categories = LegacyMenuViewData::flattenCategoriesFromSections($sections);

        $sectionMenuUrl = ($activeSection && ! empty($activeSection['slug']))
            ? $baseUrl.'/'.$activeSection['slug']
            : null;
        $categoryMenuUrl = ($sectionMenuUrl && $activeCategory && ! empty($activeCategory['slug']))
            ? $sectionMenuUrl.'/'.$activeCategory['slug']
            : null;

        return $this->templateRenderer->render($templateId, $this->baseViewData($restaurant, $slug, $templateId, $sections, $categories, $sectionsForNav, array_merge([
            'singleSectionView' => $singleSectionView,
            'menuViewLevel' => $menuViewLevel,
            'activeSection' => $activeSection,
            'activeCategory' => $activeCategory,
            'sectionMenuUrl' => $sectionMenuUrl,
            'categoryMenuUrl' => $categoryMenuUrl,
        ], $extraPopular, (in_array($menuViewLevel, ['home', 'section'], true) ? $this->reservationFormPayload($restaurant, $slug) : []))));
    }

    /** @return array<string, mixed> */
    private function reservationFormPayload($restaurant, string $slug): array
    {
        if (! $this->features->tableReservationsUsable((int) $restaurant->id)) {
            return [];
        }

        $selectedDate = date('Y-m-d');
        $slotPayload = $this->reservationSlots->slotsForDate((int) $restaurant->id, $selectedDate);
        $depositAmount = (float) (DB::table('restaurant_reservation_settings')
            ->where('restaurant_id', $restaurant->id)
            ->value('deposit_amount') ?? 0);

        return [
            'reservationFormData' => [
                'csrfToken' => csrf_token(),
                'actionUrl' => url('/restaurant/'.$slug.'/reservation'),
                'slug' => $slug,
                'depositAmount' => $depositAmount,
                'selectedDate' => $selectedDate,
                'minDate' => date('Y-m-d'),
                'timeSlots' => $slotPayload['slots'] ?? [],
                'primaryColor' => '#f0be78',
                'siteBase' => rtrim(url('/'), '/'),
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @param  list<array<string, mixed>>  $categories
     * @param  list<array<string, mixed>>  $sectionsForNav
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function baseViewData(
        $restaurant,
        string $slug,
        int $templateId,
        array $sections,
        array $categories,
        array $sectionsForNav,
        array $extra = [],
    ): array {
        return array_merge([
            'restaurant' => LegacyMenuViewData::normalizeRestaurant(
                $restaurant->toArray(),
                rtrim(config('resmenu.canonical_upload_url') ?: config('resmenu.upload_url'), '/')
            ),
            'sections' => $sections,
            'categories' => $categories,
            'customization' => $this->customization->forRestaurant($restaurant),
            'brandColors' => $this->customization->brandOverrides($restaurant),
            'headerMenuItems' => $restaurant->header_menu_items ?? [],
            'fullMenuUrl' => url('/restaurant/'.$slug),
            'sectionsForNav' => $sectionsForNav,
            'uploadBaseUrl' => rtrim(config('resmenu.canonical_upload_url') ?: config('resmenu.upload_url'), '/'),
            'templateAssetBaseUrl' => url('/templates/template'.$templateId),
            'template4BaseUrl' => url('/templates/template4'),
            'supportsOrdering' => $this->features->foodOrderingUsable((int) $restaurant->id),
            'supportsReservations' => $this->features->tableReservationsUsable((int) $restaurant->id),
            'reservationUrl' => url('/restaurant/'.$slug.'/reservation'),
            'menuViewLevel' => 'home',
            'activeSection' => null,
            'activeCategory' => null,
            'sectionMenuUrl' => null,
            'categoryMenuUrl' => null,
            'singleSectionView' => false,
            'popularItems' => [],
        ], $extra);
    }

    /** @param  array<string, mixed>  $viewData */
    private function renderMenu(int $templateId, array $viewData): Response
    {
        if ($this->templates->hasBladeView($templateId)) {
            return response()->view($this->templates->bladeViewFor($templateId), $viewData);
        }

        return $this->templateRenderer->render($templateId, $viewData);
    }
}
