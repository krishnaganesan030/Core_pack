<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Category;
use App\Models\User;
use App\Services\Dashboard\CategoryHierarchyService;
use App\Services\Dashboard\DashboardChartService;
use App\Services\Dashboard\DashboardFilterService;
use App\Services\Dashboard\DashboardStatisticsService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CommerceDashboard extends Widget
{
    protected string $view = 'filament.widgets.commerce-dashboard';

    protected int|string|array $columnSpan = 'full';

    protected static ?bool $isLazyLoaded = false;

    protected static ?int $sort = -100;

    // Global Date State
    public string $period = '30d';

    public string $customFrom = '';

    public string $customTo = '';

    public ?string $dateError = null;

    // Drawer Global Date Draft State
    public string $draftPeriod = '30d';

    public string $draftCustomFrom = '';

    public string $draftCustomTo = '';

    public ?string $drawerDateError = null;

    // Interactive Widget State
    public string $chartType = 'revenue_trend';

    public ?int $selectedTrendPointIndex = null;

    public string $productDistMode = 'category';

    public string $selectedProductDistKey = '';

    public string $analyticsTab = 'revenue';

    public string $chartMetric = 'revenue';

    public string $categoryDropdown = '';

    public string $selectedOrderStatusSlice = '';

    public ?int $chartSelectedParentCategory = null;

    public ?int $chartSelectedChildCategory = null;

    public string $selectedProductStockTile = '';

    public string $selectedContactTile = '';

    public string $selectedNewsletterTile = '';

    public bool $filterDrawerOpen = false;

    // Widget-Based Smart Filter Drawer State
    public string $selectedFilterWidget = 'product';

    /** @var array<string, mixed> */
    public array $activeWidgetDraft = [];

    /** @var array<string, array<string, mixed>> */
    public array $savedWidgetFilters = [];

    public ?string $drawerStatusMessage = null;

    /** @var array<string, array<string, mixed>> */
    public array $filters = [];

    public static function canView(): bool
    {
        $user = Auth::user();

        return (bool) ($user && ($user->isAdmin() || method_exists($user, 'canAccessPanel')));
    }

    public function mount(): void
    {
        $now = CarbonImmutable::now();
        $this->customFrom = $now->subDays(29)->format('Y-m-d');
        $this->customTo = $now->format('Y-m-d');
        $this->filters = DashboardFilterService::defaultSectionFilters();

        $this->restorePersistedFilterState();

        $this->draftPeriod = $this->period;
        $this->draftCustomFrom = $this->customFrom;
        $this->draftCustomTo = $this->customTo;
        $this->loadActiveWidgetDraft();
    }

    public function setPeriod(string $period): void
    {
        $this->dateError = null;
        $valid = ['7d', '15d', '30d', '3m', '6m', 'year', 'custom'];
        $this->period = in_array($period, $valid, true) ? $period : '30d';
        $this->draftPeriod = $this->period;
        $this->selectedTrendPointIndex = null;
        $this->persistFilterState();
    }

    public function applyCustomRange(): void
    {
        $validation = $this->validateDateRange($this->customFrom, $this->customTo);
        if ($validation !== null) {
            $this->dateError = $validation;

            return;
        }

        $this->dateError = null;
        $this->period = 'custom';
        $this->draftPeriod = 'custom';
        $this->draftCustomFrom = $this->customFrom;
        $this->draftCustomTo = $this->customTo;
        $this->selectedTrendPointIndex = null;
        $this->persistFilterState();
    }

    public function resetCustomRange(): void
    {
        $now = CarbonImmutable::now();
        $this->customFrom = $now->subDays(29)->format('Y-m-d');
        $this->customTo = $now->format('Y-m-d');
        $this->dateError = null;
        $this->period = '30d';
        $this->draftPeriod = '30d';
        $this->draftCustomFrom = $this->customFrom;
        $this->draftCustomTo = $this->customTo;
        $this->persistFilterState();
    }

    public function updatedDraftPeriod(mixed $value = null): void
    {
        $this->drawerDateError = null;
        if ((string) $value !== 'custom' && ($this->draftCustomFrom === '' || $this->draftCustomTo === '')) {
            $now = CarbonImmutable::now();
            $this->draftCustomFrom = $now->subDays(29)->format('Y-m-d');
            $this->draftCustomTo = $now->format('Y-m-d');
        }
    }

    public function setChartType(string $type): void
    {
        $valid = ['revenue_trend', 'orders_trend', 'order_status', 'order_status_pie', 'category_distribution'];
        $clean = $type === 'product_distribution' ? 'category_distribution' : (in_array($type, $valid, true) ? $type : 'revenue_trend');
        $this->chartType = $clean;
        $this->selectedTrendPointIndex = null;

        match ($clean) {
            'revenue_trend' => $this->setAnalyticsState('revenue', 'revenue'),
            'orders_trend' => $this->setAnalyticsState('orders', 'orders'),
            'category_distribution' => $this->analyticsTab = 'categories',
            default => null,
        };
    }

    public function updatedChartType(mixed $value = null): void
    {
        $this->setChartType((string) ($value ?? $this->chartType));
    }

    public function selectTrendPoint(int $index): void
    {
        $this->selectedTrendPointIndex = $this->selectedTrendPointIndex === $index ? null : $index;
    }

    public function clearTrendPoint(): void
    {
        $this->selectedTrendPointIndex = null;
    }

    public function clearOrderStatusSelection(): void
    {
        $this->selectedOrderStatusSlice = '';
    }

    public function setProductDistMode(string $mode): void
    {
        $clean = in_array($mode, ['category', 'status'], true) ? $mode : 'category';
        if ($this->productDistMode !== $clean) {
            $this->productDistMode = $clean;
            $this->clearProductDistSelection();
        }
    }

    public function selectProductDistSlice(string $key): void
    {
        $clean = trim($key);
        if ($clean === '' || $this->selectedProductDistKey === $clean) {
            $this->clearProductDistSelection();

            return;
        }

        $this->selectedProductDistKey = $clean;
    }

    public function clearProductDistSelection(): void
    {
        $this->selectedProductDistKey = '';
    }

    public function setAnalyticsTab(string $tab): void
    {
        $valid = ['revenue', 'orders', 'categories'];
        $clean = in_array($tab, $valid, true) ? $tab : 'revenue';
        $this->analyticsTab = $clean;

        if ($clean === 'revenue' || $clean === 'orders') {
            $this->chartMetric = $clean;
            $this->chartType = $clean === 'revenue' ? 'revenue_trend' : 'orders_trend';
        } elseif ($clean === 'categories') {
            $this->chartType = 'category_distribution';
        }
    }

    public function setChartMetric(string $metric): void
    {
        $clean = in_array($metric, ['revenue', 'orders'], true) ? $metric : 'revenue';
        $this->chartMetric = $clean;
        $this->analyticsTab = $clean;
        $this->chartType = $clean === 'revenue' ? 'revenue_trend' : 'orders_trend';
    }

    private function setAnalyticsState(string $tab, string $metric): void
    {
        $this->analyticsTab = $tab;
        $this->chartMetric = $metric;
    }

    public function updatedCategoryDropdown(mixed $value = null): void
    {
        $clean = trim((string) ($value ?? $this->categoryDropdown));

        if ($clean === '') {
            $this->clearCategorySelection();

            return;
        }

        if (str_starts_with($clean, 'p:')) {
            $id = (int) substr($clean, 2);
            if ($id > 0) {
                $this->chartSelectedParentCategory = $id;
                $this->chartSelectedChildCategory = null;
                $this->syncCategoryFiltersFromChart();
            }

            return;
        }

        if (str_starts_with($clean, 'c:')) {
            $childId = (int) substr($clean, 2);
            if ($childId > 0) {
                $parentId = Category::query()->whereKey($childId)->value('parent_id');
                $this->chartSelectedParentCategory = $parentId ? (int) $parentId : $this->chartSelectedParentCategory;
                $this->chartSelectedChildCategory = $childId;
                $this->syncCategoryFiltersFromChart();
            }
        }
    }

    public function toggleOrderStatusSlice(string $status): void
    {
        $clean = trim($status);
        $this->selectedOrderStatusSlice = $this->selectedOrderStatusSlice === $clean ? '' : $clean;
    }

    public function selectParentCategory(?int $parentId): void
    {
        if ($parentId === null || ($this->chartSelectedParentCategory === $parentId && $this->chartSelectedChildCategory === null)) {
            $this->clearCategorySelection();

            return;
        }

        $this->chartSelectedParentCategory = $parentId;
        $this->chartSelectedChildCategory = null;
        $this->syncCategoryFiltersFromChart();
    }

    public function selectChildCategory(int $childId, ?int $parentId = null): void
    {
        if ($this->chartSelectedChildCategory === $childId) {
            $this->chartSelectedChildCategory = null;
            if ($parentId !== null) {
                $this->chartSelectedParentCategory = $parentId;
            }
            $this->syncCategoryFiltersFromChart();

            return;
        }

        if ($parentId === null) {
            $parentId = Category::query()->whereKey($childId)->value('parent_id');
        }

        $this->chartSelectedParentCategory = $parentId ? (int) $parentId : $this->chartSelectedParentCategory;
        $this->chartSelectedChildCategory = $childId;
        $this->syncCategoryFiltersFromChart();
    }

    public function clearCategorySelection(): void
    {
        $this->chartSelectedParentCategory = null;
        $this->chartSelectedChildCategory = null;
        $this->syncDropdownFromCategorySelection();
    }

    public function toggleProductStockTile(string $key): void
    {
        if ($key === 'all') {
            $this->selectedProductStockTile = $this->selectedProductStockTile === 'all' ? '' : 'all';

            return;
        }
        $this->selectedProductStockTile = $this->selectedProductStockTile === $key ? '' : $key;
    }

    public function toggleContactTile(string $key): void
    {
        $this->selectedContactTile = $this->selectedContactTile === $key ? '' : $key;
    }

    public function toggleNewsletterTile(string $key): void
    {
        $this->selectedNewsletterTile = $this->selectedNewsletterTile === $key ? '' : $key;
    }

    public function openFilterDrawer(): void
    {
        $this->draftPeriod = $this->period;
        $this->draftCustomFrom = $this->customFrom;
        $this->draftCustomTo = $this->customTo;
        $this->drawerDateError = null;
        $this->drawerStatusMessage = null;
        $this->loadActiveWidgetDraft();
        $this->filterDrawerOpen = true;
    }

    public function closeFilterDrawer(): void
    {
        $this->filterDrawerOpen = false;
        $this->drawerDateError = null;
    }

    public function openSectionFilter(string $widgetKey): void
    {
        if (array_key_exists($widgetKey, self::widgetCatalog())) {
            $this->selectedFilterWidget = $widgetKey;
        }
        $this->openFilterDrawer();
    }

    public function updatedSelectedFilterWidget(mixed $value = null): void
    {
        $widgets = self::widgetCatalog();
        $clean = (string) ($value ?? $this->selectedFilterWidget);
        $this->selectedFilterWidget = array_key_exists($clean, $widgets) ? $clean : 'product';
        $this->drawerStatusMessage = null;
        $this->loadActiveWidgetDraft();
    }

    public function updatedActiveWidgetDraft(mixed $value, ?string $key = null): void
    {
        $this->drawerStatusMessage = null;

        if ($key !== null && $this->selectedFilterWidget === 'product') {
            if ($key === 'parent_category_id') {
                $newParent = (int) ($value ?: 0);
                $curChild = (int) ($this->activeWidgetDraft['child_category_id'] ?? 0);
                if ($curChild > 0) {
                    $childParentId = (int) Category::query()->whereKey($curChild)->value('parent_id');
                    if ($newParent === 0 || $childParentId !== $newParent) {
                        $this->activeWidgetDraft['child_category_id'] = '';
                    }
                }
            } elseif ($key === 'child_category_id' && ! empty($value)) {
                $parentId = Category::query()->whereKey((int) $value)->value('parent_id');
                if ($parentId) {
                    $this->activeWidgetDraft['parent_category_id'] = (string) $parentId;
                }
            }
        }

        // When editing an existing saved section filter, update it in-place immediately
        $widget = $this->selectedFilterWidget;
        if (isset($this->savedWidgetFilters[$widget])) {
            $sanitized = $this->sanitizeWidgetDraft($widget, $this->activeWidgetDraft);
            if ($sanitized === []) {
                unset($this->savedWidgetFilters[$widget]);
            } else {
                $this->savedWidgetFilters[$widget] = $sanitized;
            }
            $this->persistFilterState();
        }
    }

    public function saveWidgetFilter(): void
    {
        $widget = $this->selectedFilterWidget;
        $wasSaved = isset($this->savedWidgetFilters[$widget]);
        $sanitized = $this->sanitizeWidgetDraft($widget, $this->activeWidgetDraft);

        if ($sanitized === []) {
            unset($this->savedWidgetFilters[$widget]);
            $label = self::widgetCatalog()[$widget]['label'] ?? Str::headline($widget);
            $this->drawerStatusMessage = "Cleared empty filter for {$label}.";
        } else {
            $this->savedWidgetFilters[$widget] = $sanitized;
            $label = self::widgetCatalog()[$widget]['label'] ?? Str::headline($widget);
            $this->drawerStatusMessage = $wasSaved
                ? "Updated {$label} filter."
                : "Added {$label} filter.";
        }

        $this->loadActiveWidgetDraft();
        $this->syncDropdownFromCategorySelection();
        $this->persistFilterState();
    }

    public function editSavedWidgetFilter(string $widgetKey): void
    {
        if (! array_key_exists($widgetKey, self::widgetCatalog())) {
            return;
        }

        $this->selectedFilterWidget = $widgetKey;
        $this->drawerStatusMessage = null;
        $this->loadActiveWidgetDraft();
    }

    public function removeSavedWidgetFilter(string $widgetKey): void
    {
        unset($this->savedWidgetFilters[$widgetKey]);
        $defaults = DashboardFilterService::defaultSectionFilters();

        if (isset($defaults[$widgetKey])) {
            $this->filters[$widgetKey] = $defaults[$widgetKey];
        }

        if ($widgetKey === 'revenue') {
            $this->chartMetric = 'revenue';
        } elseif ($widgetKey === 'category_chart') {
            $this->chartSelectedParentCategory = null;
            $this->chartSelectedChildCategory = null;
        } elseif ($widgetKey === 'order_distribution') {
            $this->selectedOrderStatusSlice = '';
        }

        if ($this->selectedFilterWidget === $widgetKey) {
            $this->loadActiveWidgetDraft();
        }

        $label = self::widgetCatalog()[$widgetKey]['label'] ?? Str::headline($widgetKey);
        $this->drawerStatusMessage = "Removed {$label} filter.";
        $this->persistFilterState();
    }

    public function resetCurrentWidgetDraft(): void
    {
        $this->activeWidgetDraft = $this->defaultWidgetDraft($this->selectedFilterWidget);
        $label = self::widgetCatalog()[$this->selectedFilterWidget]['label'] ?? Str::headline($this->selectedFilterWidget);
        $this->drawerStatusMessage = "Reset draft editor for {$label}.";
    }

    public function clearAllSavedWidgetFilters(): void
    {
        $this->savedWidgetFilters = [];
        $this->clearAllFilters();
        $this->loadActiveWidgetDraft();
        $this->drawerStatusMessage = 'All saved and applied dashboard filters cleared.';
    }

    public function applyAllFilters(): void
    {
        if ($this->draftPeriod === 'custom') {
            $validation = $this->validateDateRange($this->draftCustomFrom, $this->draftCustomTo);
            if ($validation !== null) {
                $this->drawerDateError = $validation;

                return;
            }
            $this->customFrom = $this->draftCustomFrom;
            $this->customTo = $this->draftCustomTo;
            $this->period = 'custom';
            $this->dateError = null;
        } else {
            $valid = ['7d', '15d', '30d', '3m', '6m', 'year'];
            $this->period = in_array($this->draftPeriod, $valid, true) ? $this->draftPeriod : '30d';
            $this->dateError = null;
        }
        $this->drawerDateError = null;

        // Auto-commit active draft for the currently selected widget so users can click Apply directly
        $activeWidget = $this->selectedFilterWidget;
        $sanitizedActive = $this->sanitizeWidgetDraft($activeWidget, $this->activeWidgetDraft);
        if ($sanitizedActive === []) {
            unset($this->savedWidgetFilters[$activeWidget]);
        } else {
            $this->savedWidgetFilters[$activeWidget] = $sanitizedActive;
        }

        // Reset applied filters cleanly then apply each saved widget strictly to its own section
        $defaults = DashboardFilterService::defaultSectionFilters();
        $applied = $defaults;

        foreach ($this->savedWidgetFilters as $widgetKey => $savedValues) {
            if (! isset($applied[$widgetKey]) || ! is_array($savedValues)) {
                continue;
            }

            foreach ($savedValues as $fieldKey => $fieldVal) {
                if (array_key_exists($fieldKey, $applied[$widgetKey])) {
                    $applied[$widgetKey][$fieldKey] = (string) $fieldVal;
                }
            }
        }

        $this->filters = $applied;

        // Sync category donut drill-down ONLY from category_chart saved config
        $chartParent = $this->filters['category_chart']['parent_category_id'] ?? '';
        $chartChild = $this->filters['category_chart']['child_category_id'] ?? '';
        $this->chartSelectedParentCategory = $chartParent !== '' ? (int) $chartParent : null;
        $this->chartSelectedChildCategory = $chartChild !== '' ? (int) $chartChild : null;
        $this->syncDropdownFromCategorySelection();

        if (! empty($this->savedWidgetFilters['category_chart'])) {
            $this->analyticsTab = 'categories';
            $this->chartType = 'category_distribution';
        } elseif (! empty($this->savedWidgetFilters['order_distribution'])) {
            $this->chartType = 'order_status';
        }

        if (! empty($this->filters['product']['stock_status'])) {
            $this->selectedProductStockTile = '';
        }

        $this->persistFilterState();
        $this->filterDrawerOpen = false;
        $this->drawerStatusMessage = null;
    }

    /** Alias kept for backward compatibility if called directly. */
    public function applyDrawerFilters(): void
    {
        $this->applyAllFilters();
    }

    /** Alias kept for backward compatibility: resets only active widget draft. */
    public function resetDrawerFilters(): void
    {
        $this->resetCurrentWidgetDraft();
    }

    public function clearAllFilters(): void
    {
        $this->filters = DashboardFilterService::defaultSectionFilters();
        $this->savedWidgetFilters = [];
        $this->chartMetric = 'revenue';
        $this->analyticsTab = 'revenue';
        $this->selectedTrendPointIndex = null;
        $this->selectedOrderStatusSlice = '';
        $this->selectedProductDistKey = '';
        $this->chartSelectedParentCategory = null;
        $this->chartSelectedChildCategory = null;
        $this->selectedProductStockTile = '';
        $this->selectedContactTile = '';
        $this->selectedNewsletterTile = '';
        $this->loadActiveWidgetDraft();

        session()->forget($this->filterSessionKey());
    }

    public function removeFilterChip(string $section, string $key): void
    {
        if ($section === 'order_slice') {
            $this->selectedOrderStatusSlice = '';

            return;
        }
        if ($section === 'chart_category') {
            if ($key === 'child') {
                $this->chartSelectedChildCategory = null;
                $this->syncCategoryFiltersFromChart();
            } else {
                $this->clearCategorySelection();
            }

            return;
        }
        if ($section === 'tile') {
            match ($key) {
                'product' => $this->selectedProductStockTile = '',
                'contact' => $this->selectedContactTile = '',
                'newsletter' => $this->selectedNewsletterTile = '',
                default => null,
            };

            return;
        }

        if (isset($this->filters[$section][$key])) {
            $this->filters[$section][$key] = '';
            if (isset($this->savedWidgetFilters[$section][$key])) {
                unset($this->savedWidgetFilters[$section][$key]);
                if ($this->savedWidgetFilters[$section] === []) {
                    unset($this->savedWidgetFilters[$section]);
                }
            }

            if ($section === 'category_chart' && $key === 'parent_category_id') {
                $this->filters['category_chart']['child_category_id'] = '';
                unset($this->savedWidgetFilters['category_chart']['child_category_id']);
                if (empty($this->savedWidgetFilters['category_chart'])) {
                    unset($this->savedWidgetFilters['category_chart']);
                }
                $this->chartSelectedParentCategory = null;
                $this->chartSelectedChildCategory = null;
            } elseif ($section === 'category_chart' && $key === 'child_category_id') {
                $this->chartSelectedChildCategory = null;
            } elseif ($section === 'product') {
                $this->selectedProductDistKey = '';
                if ($key === 'parent_category_id') {
                    $this->filters['product']['child_category_id'] = '';
                    unset($this->savedWidgetFilters['product']['child_category_id']);
                    if (empty($this->savedWidgetFilters['product'])) {
                        unset($this->savedWidgetFilters['product']);
                    }
                }
            }

            $this->loadActiveWidgetDraft();
            $this->persistFilterState();
        }
    }

    /**
     * Catalog of independently configurable dashboard widgets.
     *
     * @return array<string, array{label: string, description: string, fields: list<string>}>
     */
    public static function widgetCatalog(): array
    {
        return [
            'product' => [
                'label' => 'Products & Categories',
                'description' => 'Filter catalog counts by category hierarchy and stock.',
                'fields' => ['parent_category_id', 'child_category_id', 'status', 'stock_status'],
            ],
            'contact' => [
                'label' => 'Contact Inquiries',
                'description' => 'Filter customer support inquiries by status or search.',
                'fields' => ['status', 'search'],
            ],
            'newsletter' => [
                'label' => 'Newsletter Signups',
                'description' => 'Filter subscriber counts by opt-in status or email.',
                'fields' => ['subscription_status', 'search'],
            ],
            'recent_orders' => [
                'label' => 'Recent Orders',
                'description' => 'Filter recent orders table rows by status and payment.',
                'fields' => ['order_status', 'payment_status'],
            ],
            'recent_customers' => [
                'label' => 'Recent Customers',
                'description' => 'Search customers or narrow by registration window and status.',
                'fields' => ['search', 'registration_period', 'status'],
            ],
        ];
    }

    /**
     * Compile all real-database metrics, charts, hierarchy data, and smart drawer state.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $filterService = app(DashboardFilterService::class);
        $hierarchyService = app(CategoryHierarchyService::class);
        $chartService = app(DashboardChartService::class);
        $statsService = app(DashboardStatisticsService::class);

        $dateRange = $filterService->resolveDateRange($this->period, $this->customFrom, $this->customTo);
        if (! $dateRange['valid'] && $this->dateError === null) {
            $this->dateError = $dateRange['error'];
        }

        $drawerDateRange = $filterService->resolveDateRange($this->draftPeriod, $this->draftCustomFrom, $this->draftCustomTo);

        $performance = $chartService->buildPerformanceSeries($dateRange, []);
        $orderDistribution = $chartService->buildOrderStatusDistribution(
            $dateRange,
            [],
            $this->selectedOrderStatusSlice
        );
        $categoryHierarchy = $hierarchyService->buildHierarchyData(
            [],
            $this->chartSelectedParentCategory,
            $this->chartSelectedChildCategory
        );

        $selectedTrendPoint = $this->selectedTrendPointIndex !== null
            ? $performance['chartPoints']->get($this->selectedTrendPointIndex)
            : null;

        // Top KPIs strictly respond ONLY to Global Date Range (never mutated by per-widget filters)
        $metrics = $statsService->buildTopKpis($dateRange, []);
        $statistics = $statsService->buildSectionStatistics(
            $dateRange,
            $this->filters,
            $this->selectedProductStockTile,
            $this->selectedContactTile,
            $this->selectedNewsletterTile
        );
        $recentOrders = $statsService->buildRecentOrders($dateRange, $this->filters['recent_orders'] ?? []);
        $recentCustomers = $statsService->buildRecentCustomers($dateRange, $this->filters['recent_customers'] ?? []);

        // Dependent Parent/Child Category options for Active Widget Editor
        $parentCategories = Category::query()->whereNull('parent_id')->orderBy('name')->get(['id', 'name']);
        $selectedParentId = $this->selectedFilterWidget === 'product' && ! empty($this->activeWidgetDraft['parent_category_id'])
            ? (int) $this->activeWidgetDraft['parent_category_id']
            : null;

        $activeChildCategories = Category::query()
            ->whereNotNull('parent_id')
            ->when($selectedParentId, fn ($q) => $q->where('parent_id', $selectedParentId))
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        $customerOptions = User::query()
            ->where(fn ($q) => $q->where('role', 'customer')->orWhereNull('role'))
            ->latest('created_at')
            ->limit(25)
            ->get(['id', 'name', 'email']);

        $activeChips = $this->compileActiveChips();
        $activeFilterCount = $filterService->countActiveFilters($this->filters);

        $savedWidgetsDisplay = $this->compileSavedWidgetsDisplay();
        $isCurrentWidgetSaved = isset($this->savedWidgetFilters[$this->selectedFilterWidget]);
        $isCurrentWidgetDirty = $this->computeIsCurrentWidgetDirty();
        $isCurrentWidgetApplied = collect($savedWidgetsDisplay)->firstWhere('key', $this->selectedFilterWidget)['is_applied'] ?? false;

        $categoryDropdownOptions = [];
        foreach ($categoryHierarchy['tree'] ?? [] as $pNode) {
            $categoryDropdownOptions[] = [
                'value' => 'p:'.$pNode['id'],
                'label' => $pNode['name'].' ('.number_format((int) $pNode['count']).')',
            ];
            foreach ($pNode['children'] ?? [] as $cNode) {
                $categoryDropdownOptions[] = [
                    'value' => 'c:'.$cNode['id'],
                    'label' => '— '.$cNode['name'].' ('.number_format((int) $cNode['count']).')',
                ];
            }
        }
        $this->syncDropdownFromCategorySelection();

        return [
            'chartType' => $this->chartType,
            'chartTypeOptions' => [
                'revenue_trend' => 'Sales & Revenue (3D Bars)',
                'orders_trend' => 'Orders Trend (Area & Line)',
                'order_status' => 'Order Status (Donut)',
                'order_status_pie' => 'Order Status (Pie Chart)',
                'category_distribution' => 'Category Distribution (Double Donut)',
            ],
            'selectedTrendPoint' => $selectedTrendPoint,
            'selectedTrendPointIndex' => $this->selectedTrendPointIndex,
            'analyticsTab' => $this->analyticsTab,
            'categoryDropdownOptions' => $categoryDropdownOptions,
            'period' => $this->period,
            'periodLabels' => $filterService->periodLabels(),
            'activeRangeLabel' => $dateRange['label'],
            'periodRange' => [
                'from' => $dateRange['start']->format('M j, Y'),
                'to' => $dateRange['end']->format('M j, Y'),
            ],
            'drawerPeriodRange' => [
                'label' => $drawerDateRange['label'],
                'from' => $drawerDateRange['start']->format('M j, Y'),
                'to' => $drawerDateRange['end']->format('M j, Y'),
            ],
            'metrics' => $metrics,
            'performance' => $performance,
            'orderDistribution' => $orderDistribution,
            'categoryHierarchy' => $categoryHierarchy,
            'statistics' => $statistics,
            'recentOrders' => $recentOrders,
            'recentCustomers' => $recentCustomers,
            'activeFilterChips' => $activeChips,
            'activeFilterCount' => $activeFilterCount,
            'widgetCatalog' => self::widgetCatalog(),
            'savedWidgetsDisplay' => $savedWidgetsDisplay,
            'isCurrentWidgetSaved' => $isCurrentWidgetSaved,
            'isCurrentWidgetDirty' => $isCurrentWidgetDirty,
            'isCurrentWidgetApplied' => $isCurrentWidgetApplied,
            'drawerOptions' => [
                'parents' => $parentCategories,
                'activeChildren' => $activeChildCategories,
                'customers' => $customerOptions,
                'orderStatuses' => self::orderStatusOptions(),
                'paymentStatuses' => self::paymentStatusOptions(),
                'registrationPeriods' => self::registrationPeriodOptions(),
            ],
            'urls' => [
                'orders' => OrderResource::getUrl('index'),
                'customers' => UserResource::getUrl('index', ['filters' => ['role' => ['value' => 'customer']]]),
                'products' => ProductResource::getUrl('index'),
                'categories' => CategoryResource::getUrl('index'),
                'contact' => ContactMessageResource::getUrl('index'),
                'newsletter' => NewsletterSubscriberResource::getUrl('index'),
            ],
        ];
    }

    /** @return array<string, string> */
    private static function orderStatusOptions(): array
    {
        return [
            'pending_payment' => 'Awaiting Payment',
            'confirmed' => 'Placed / Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'in_transit' => 'In Transit',
            'delivered' => 'Delivered',
            'cancellation_requested' => 'Cancellation Requested',
            'cancelled' => 'Cancelled',
            'return_requested' => 'Return Requested',
            'returned' => 'Returned',
            'refund_pending' => 'Refund Pending',
            'refunded' => 'Refunded',
        ];
    }

    /** @return array<string, string> */
    private static function paymentStatusOptions(): array
    {
        return [
            'paid' => 'Paid',
            'pending' => 'Pending',
            'failed' => 'Failed',
            'refund_pending' => 'Refund Pending',
            'refunded' => 'Refunded',
        ];
    }

    /** @return array<string, string> */
    private static function registrationPeriodOptions(): array
    {
        return [
            'today' => 'Today',
            '7d' => 'Last 7 Days',
            '30d' => 'Last 30 Days',
            'this_year' => 'This Year',
        ];
    }

    private function validateDateRange(string $fromInput, string $toInput): ?string
    {
        if (trim($fromInput) === '' || trim($toInput) === '') {
            return 'Both start and end dates are required.';
        }

        try {
            $from = CarbonImmutable::parse($fromInput)->startOfDay();
            $to = CarbonImmutable::parse($toInput)->endOfDay();
        } catch (\Throwable) {
            return 'Invalid custom date format.';
        }

        if ($to->lt($from)) {
            return 'End date cannot be earlier than start date.';
        }

        return null;
    }

    private function syncCategoryFiltersFromChart(): void
    {
        $this->syncDropdownFromCategorySelection();
    }

    private function syncDropdownFromCategorySelection(): void
    {
        if ($this->chartSelectedChildCategory !== null) {
            $this->categoryDropdown = 'c:'.$this->chartSelectedChildCategory;
        } elseif ($this->chartSelectedParentCategory !== null) {
            $this->categoryDropdown = 'p:'.$this->chartSelectedParentCategory;
        } else {
            $this->categoryDropdown = '';
        }
    }

    /** @return array<string, mixed> */
    private function defaultWidgetDraft(string $widget): array
    {
        $fields = self::widgetCatalog()[$widget]['fields'] ?? [];
        $draft = [];
        foreach ($fields as $field) {
            $draft[$field] = '';
        }

        return $draft;
    }

    private function loadActiveWidgetDraft(): void
    {
        $widget = $this->selectedFilterWidget;
        $defaults = $this->defaultWidgetDraft($widget);

        if (isset($this->savedWidgetFilters[$widget])) {
            $this->activeWidgetDraft = array_merge($defaults, $this->savedWidgetFilters[$widget]);

            return;
        }

        $appliedSection = $this->filters[$widget] ?? [];
        foreach ($defaults as $key => $val) {
            if (array_key_exists($key, $appliedSection)) {
                $defaults[$key] = (string) $appliedSection[$key];
            }
        }
        $this->activeWidgetDraft = $defaults;
    }

    /**
     * Normalize & filter out empty/default fields so saved configs remain compact and isolated.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, string>
     */
    private function sanitizeWidgetDraft(string $widget, array $draft): array
    {
        $allowed = self::widgetCatalog()[$widget]['fields'] ?? [];
        $clean = [];

        foreach ($allowed as $field) {
            $val = trim((string) ($draft[$field] ?? ''));
            if ($val === '') {
                continue;
            }
            $clean[$field] = $val;
        }

        return $clean;
    }

    private function computeIsCurrentWidgetDirty(): bool
    {
        $currentSanitized = $this->sanitizeWidgetDraft($this->selectedFilterWidget, $this->activeWidgetDraft);
        $saved = $this->savedWidgetFilters[$this->selectedFilterWidget] ?? [];

        ksort($currentSanitized);
        ksort($saved);

        return $currentSanitized !== $saved;
    }

    /**
     * Build display metadata for Saved Widget Filters summary inside drawer.
     *
     * @return list<array{key: string, label: string, badges: list<string>, is_applied: bool}>
     */
    private function compileSavedWidgetsDisplay(): array
    {
        if ($this->savedWidgetFilters === []) {
            return [];
        }

        $catalog = self::widgetCatalog();
        $catNames = Category::query()->pluck('name', 'id');
        $regLabels = self::registrationPeriodOptions();
        $orderStatusLabels = self::orderStatusOptions();

        $out = [];
        foreach ($catalog as $widgetKey => $meta) {
            if (empty($this->savedWidgetFilters[$widgetKey])) {
                continue;
            }

            $values = $this->savedWidgetFilters[$widgetKey];
            $badges = [];
            foreach ($values as $field => $val) {
                $badges[] = $this->formatFieldSummary($field, (string) $val, $catNames, $regLabels, $orderStatusLabels);
            }

            $out[] = [
                'key' => $widgetKey,
                'label' => $meta['label'],
                'badges' => $badges,
                'is_applied' => $this->isWidgetConfigApplied($widgetKey, $values),
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $savedValues
     */
    private function isWidgetConfigApplied(string $widgetKey, array $savedValues): bool
    {
        $appliedSection = $this->filters[$widgetKey] ?? [];
        foreach ($savedValues as $field => $val) {
            if ((string) ($appliedSection[$field] ?? '') !== (string) $val) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Collection<int|string, string>  $catNames
     * @param  array<string, string>  $regLabels
     * @param  array<string, string>  $orderStatusLabels
     */
    private function formatFieldSummary(
        string $field,
        string $value,
        Collection $catNames,
        array $regLabels,
        array $orderStatusLabels
    ): string {
        return match ($field) {
            'parent_category_id' => 'Parent: '.($catNames->get((int) $value, "#{$value}")),
            'child_category_id' => 'Child: '.($catNames->get((int) $value, "#{$value}")),
            'chart_metric' => 'Metric: '.Str::headline($value),
            'order_status' => 'Order: '.($orderStatusLabels[$value] ?? Str::headline($value)),
            'registration_period' => 'Joined: '.($regLabels[$value] ?? Str::headline($value)),
            'search' => 'Search: '.$value,
            default => Str::headline($field).': '.Str::headline($value),
        };
    }

    private function filterSessionKey(): string
    {
        $id = Auth::id() ?? 'guest';

        return "dashboard_widget_filters_v2_{$id}";
    }

    private function persistFilterState(): void
    {
        session()->put($this->filterSessionKey(), [
            'period' => $this->period,
            'customFrom' => $this->customFrom,
            'customTo' => $this->customTo,
            'chartMetric' => $this->chartMetric,
            'savedWidgetFilters' => $this->savedWidgetFilters,
            'filters' => $this->filters,
            'chartSelectedParentCategory' => $this->chartSelectedParentCategory,
            'chartSelectedChildCategory' => $this->chartSelectedChildCategory,
        ]);
    }

    private function restorePersistedFilterState(): void
    {
        $stored = session()->get($this->filterSessionKey());
        if (! is_array($stored)) {
            return;
        }

        $validPeriods = ['7d', '15d', '30d', '3m', '6m', 'year', 'custom'];
        if (isset($stored['period']) && in_array($stored['period'], $validPeriods, true)) {
            $this->period = $stored['period'];
        }
        if (! empty($stored['customFrom']) && is_string($stored['customFrom'])) {
            $this->customFrom = $stored['customFrom'];
        }
        if (! empty($stored['customTo']) && is_string($stored['customTo'])) {
            $this->customTo = $stored['customTo'];
        }
        if (isset($stored['chartMetric']) && in_array($stored['chartMetric'], ['revenue', 'orders'], true)) {
            $this->chartMetric = $stored['chartMetric'];
            $this->analyticsTab = $stored['chartMetric'];
            $this->chartType = $stored['chartMetric'] === 'orders' ? 'orders_trend' : 'revenue_trend';
        }
        if (isset($stored['savedWidgetFilters']) && is_array($stored['savedWidgetFilters'])) {
            $catalogKeys = array_keys(self::widgetCatalog());
            $this->savedWidgetFilters = array_intersect_key($stored['savedWidgetFilters'], array_flip($catalogKeys));
        }
        if (isset($stored['filters']) && is_array($stored['filters'])) {
            $defaults = DashboardFilterService::defaultSectionFilters();
            $catalogKeys = array_keys(self::widgetCatalog());
            $filteredStored = array_intersect_key($stored['filters'], array_flip($catalogKeys));
            $this->filters = array_replace_recursive($defaults, $filteredStored);
        }
        if (array_key_exists('chartSelectedParentCategory', $stored)) {
            $this->chartSelectedParentCategory = $stored['chartSelectedParentCategory'] ? (int) $stored['chartSelectedParentCategory'] : null;
        }
        if (array_key_exists('chartSelectedChildCategory', $stored)) {
            $this->chartSelectedChildCategory = $stored['chartSelectedChildCategory'] ? (int) $stored['chartSelectedChildCategory'] : null;
        }
    }

    /**
     * Build removable section-tagged active filter chips cleanly without touching other sections.
     *
     * @return array<string, list<array{section: string, key: string, label: string}>>
     */
    private function compileActiveChips(): array
    {
        $chips = [
            'product' => [],
            'contact' => [],
            'newsletter' => [],
            'recent_orders' => [],
            'recent_customers' => [],
        ];

        $catNames = Category::query()->pluck('name', 'id');
        $regLabels = self::registrationPeriodOptions();
        $orderStatusLabels = self::orderStatusOptions();

        foreach ($this->filters['recent_orders'] ?? [] as $k => $val) {
            if ($val === '' || $val === null) {
                continue;
            }
            $display = $k === 'order_status' ? ($orderStatusLabels[(string) $val] ?? Str::headline((string) $val)) : Str::headline((string) $val);
            $chips['recent_orders'][] = [
                'section' => 'recent_orders',
                'key' => $k,
                'label' => Str::headline($k).': '.$display,
            ];
        }

        foreach ($this->filters['product'] ?? [] as $k => $val) {
            if ($val === '' || $val === null) {
                continue;
            }
            $chips['product'][] = [
                'section' => 'product',
                'key' => $k,
                'label' => $this->formatFieldSummary($k, (string) $val, $catNames, $regLabels, $orderStatusLabels),
            ];
        }

        if ($this->selectedProductStockTile !== '') {
            $chips['product'][] = ['section' => 'tile', 'key' => 'product', 'label' => 'Tile: '.Str::headline($this->selectedProductStockTile)];
        }

        foreach (['contact', 'newsletter', 'recent_customers'] as $sec) {
            foreach ($this->filters[$sec] ?? [] as $k => $val) {
                if ($val === '' || $val === null) {
                    continue;
                }
                $chips[$sec][] = [
                    'section' => $sec,
                    'key' => $k,
                    'label' => $this->formatFieldSummary($k, (string) $val, $catNames, $regLabels, $orderStatusLabels),
                ];
            }
        }

        if ($this->selectedContactTile !== '') {
            $chips['contact'][] = ['section' => 'tile', 'key' => 'contact', 'label' => 'Tile: '.Str::headline($this->selectedContactTile)];
        }
        if ($this->selectedNewsletterTile !== '') {
            $chips['newsletter'][] = ['section' => 'tile', 'key' => 'newsletter', 'label' => 'Tile: '.Str::headline($this->selectedNewsletterTile)];
        }

        return $chips;
    }
}
