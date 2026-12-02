<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Section;
use App\Services\CategorySecondarySectionService;
use App\Services\DisplayOrderService;
use App\Services\PlanVisibilityService;
use App\Services\SubscriptionService;
use App\Support\TenantScope;
use App\Services\UploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function __construct(
        private UploadService $uploads,
        private SubscriptionService $subscriptions,
        private CategorySecondarySectionService $secondarySections,
        private PlanVisibilityService $planVisibility,
        private DisplayOrderService $displayOrders,
    ) {}

    public function index(Request $request)
    {
        $restaurantId = (int) $request->attributes->get('restaurant_id');

        $categories = Category::query()
            ->where('restaurant_id', $restaurantId)
            ->with('section')
            ->withCount('menuItems')
            ->orderBy(Section::select('sections.display_order')->whereColumn('sections.id', 'categories.section_id'))
            ->orderBy('section_id')
            ->orderBy('display_order')
            ->orderBy('id')
            ->get();

        $editCategory = null;
        $secondarySectionIds = [];
        if ($request->filled('edit')) {
            $editCategory = Category::query()
                ->where('restaurant_id', $restaurantId)
                ->where('id', $request->integer('edit'))
                ->first();
            if ($editCategory) {
                $secondarySectionIds = $this->secondarySections->sectionIdsForCategory($editCategory->id);
            }
        }

        // Include inactive sections so newly created / temporarily inactive sections can still be linked.
        $sections = Section::query()
            ->where('restaurant_id', $restaurantId)
            ->orderBy('display_order')
            ->orderBy('name')
            ->get();

        return view('manager.categories.index', [
            'categories' => $categories,
            'sections' => $sections,
            'restaurant' => Restaurant::findOrFail($restaurantId),
            'uploadUrl' => rtrim(config('resmenu.canonical_upload_url') ?: config('resmenu.upload_url'), '/'),
            'editCategory' => $editCategory,
            'secondarySectionIds' => $secondarySectionIds,
            'openCreateModal' => $request->query('open') === 'create',
            'nextDisplayOrder' => $this->displayOrders->nextCategoryOrder($restaurantId),
            'nextDisplayOrderBySection' => $this->displayOrders->nextCategoryOrderPerSection($restaurantId),
            'planVisibility' => $this->planVisibility->resolve($restaurantId),
            'subscription' => $this->subscriptions->getRestaurantSubscription($restaurantId),
        ]);
    }

    public function create(Request $request)
    {
        return redirect()->route('manager.categories.index', ['open' => 'create']);
    }

    public function store(Request $request)
    {
        $restaurantId = (int) $request->attributes->get('restaurant_id');

        if (! $this->subscriptions->canAddCategory($restaurantId)) {
            return back()
                ->withErrors(['limit' => 'Category limit reached for your plan. Please upgrade.'])
                ->withInput();
        }

        $data = $this->validated($request, $restaurantId);

        if ($request->hasFile('image')) {
            $upload = $this->uploads->storeImage($request->file('image'), 'categories');
            if (! $upload['success']) {
                return back()->withErrors(['image' => $upload['message']])->withInput();
            }
            $data['image'] = $upload['filename'];
        }

        DB::transaction(function () use ($data, $request) {
            $category = Category::create($data);
            $this->syncSecondarySections($request, $category->id, (int) $data['section_id']);
            $this->displayOrders->placeCategory($category, $this->displayOrders->requestedPosition($request->input('display_order')), true);
        });

        $this->planVisibility->forgetCache($restaurantId);

        return redirect()->route('manager.categories.index')->with('success', 'Category created.');
    }

    public function edit(Request $request, Category $category)
    {
        $this->authorizeRestaurant($request, $category);

        return redirect()->route('manager.categories.index', ['edit' => $category->id]);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorizeRestaurant($request, $category);
        $restaurantId = (int) $request->attributes->get('restaurant_id');
        $data = $this->validated($request, $restaurantId, $category);

        if ($request->hasFile('image')) {
            $upload = $this->uploads->storeImage($request->file('image'), 'categories');
            if (! $upload['success']) {
                return back()->withErrors(['image' => $upload['message']])->withInput();
            }
            $this->uploads->delete('categories', $category->image);
            $data['image'] = $upload['filename'];
        }

        DB::transaction(function () use ($category, $data, $request, $restaurantId) {
            $previousSectionId = (int) $category->section_id;
            $previousOrder = $category->display_order === null ? null : (int) $category->display_order;
            $category->update($data);
            $this->syncSecondarySections($request, $category->id, (int) $data['section_id']);

            $moved = $previousSectionId !== (int) $category->section_id;
            $this->displayOrders->placeCategory($category, $this->displayOrders->positionForUpdate($request->input('display_order'), $previousOrder, $moved), $moved);
            if ($moved) {
                $this->displayOrders->resequenceCategories($restaurantId, $previousSectionId);
            }
        });

        $this->planVisibility->forgetCache($restaurantId);

        return redirect()
            ->route('manager.categories.index')
            ->with('success', 'Category updated.');
    }

    public function destroy(Request $request, Category $category)
    {
        $this->authorizeRestaurant($request, $category);
        $restaurantId = (int) $category->restaurant_id;
        $this->uploads->delete('categories', $category->image);
        $sectionId = (int) $category->section_id;
        $category->menuItems()->delete();
        $category->delete();
        $this->displayOrders->resequenceCategories($restaurantId, $sectionId);

        $this->planVisibility->forgetCache($restaurantId);

        return redirect()->route('manager.categories.index')->with('success', 'Category deleted.');
    }

    private function syncSecondarySections(Request $request, int $categoryId, int $primarySectionId): void
    {
        $this->secondarySections->sync(
            $categoryId,
            $primarySectionId,
            $this->secondarySections->normalizeIds($request->input('secondary_section_ids', [])),
            (int) $request->attributes->get('restaurant_id'),
        );
    }

    private function validated(Request $request, int $restaurantId, ?Category $existing = null): array
    {
        $ignoreId = $existing?->id;

        $request->merge([
            'secondary_section_ids' => $this->secondarySections->normalizeIds($request->input('secondary_section_ids', [])),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'section_id' => ['required', 'integer'],
            'description' => ['nullable', 'string'],
            'display_order' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:5120'],
            'secondary_section_ids' => ['nullable', 'array'],
            'secondary_section_ids.*' => ['integer'],
        ]);

        $slug = Str::slug($data['name']);
        $exists = Category::query()
            ->where('restaurant_id', $restaurantId)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists();
        if ($exists) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        TenantScope::assertSectionBelongsToRestaurant((int) $data['section_id'], $restaurantId);
        TenantScope::assertSectionsBelongToRestaurant(
            $this->secondarySections->normalizeIds($request->input('secondary_section_ids', [])),
            $restaurantId,
        );

        $order = $request->input('display_order');
        if ($order === null || $order === '') {
            $order = $existing
                ? (int) $existing->display_order
                : $this->displayOrders->nextCategoryOrder($restaurantId, (int) $data['section_id']);
        }

        return [
            'restaurant_id' => $restaurantId,
            'section_id' => (int) $data['section_id'],
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'display_order' => (int) $order,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function authorizeRestaurant(Request $request, Category $category): void
    {
        if ((int) $category->restaurant_id !== (int) $request->attributes->get('restaurant_id')) {
            abort(403);
        }
    }
}
