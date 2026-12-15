<?php

namespace App\Services\Dashboard;

use App\Models\Category;

class CategoryHierarchyService
{
    /** @return array<string, mixed> */
    public function buildHierarchyData(array $filters = [], ?int $selectedParentId = null, ?int $selectedChildId = null): array
    {
        $palette = ['#713BFF', '#3695FF', '#13B99A', '#F59E36', '#F04452', '#18B77B', '#6366F1', '#EC4899'];

        $parents = Category::query()
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->withCount('products')->orderBy('name')])
            ->withCount('products')
            ->orderBy('name')
            ->get();

        $totalProducts = 0;
        $tree = [];
        foreach ($parents as $idx => $parent) {
            $color = $palette[$idx % count($palette)];
            $children = [];
            $childSum = 0;
            foreach ($parent->children as $cIdx => $child) {
                $cCount = (int) $child->products_count;
                $childSum += $cCount;
                $children[] = [
                    'id' => $child->id,
                    'parent_id' => $parent->id,
                    'name' => $child->name,
                    'count' => $cCount,
                    'color' => $palette[($idx + $cIdx + 1) % count($palette)],
                    'pct_of_parent' => 0,
                ];
            }
            $pCount = (int) $parent->products_count + $childSum;
            $totalProducts += $pCount;
            foreach ($children as &$c) {
                $c['pct_of_parent'] = $pCount > 0 ? round(($c['count'] / $pCount) * 100, 1) : 0;
            }
            $tree[] = [
                'id' => $parent->id,
                'name' => $parent->name,
                'count' => $pCount,
                'color' => $color,
                'pct' => 0,
                'children' => $children,
            ];
        }

        foreach ($tree as &$node) {
            $node['pct'] = $totalProducts > 0 ? round(($node['count'] / $totalProducts) * 100, 1) : 0;
        }

        $selectedParent = $selectedParentId ? collect($tree)->firstWhere('id', $selectedParentId) : null;
        $selectedChild = null;
        if ($selectedChildId && $selectedParent) {
            $selectedChild = collect($selectedParent['children'])->firstWhere('id', $selectedChildId);
        }

        return [
            'hasCategories' => count($tree) > 0,
            'totalProducts' => $totalProducts,
            'tree' => $tree,
            'innerArcs' => [],
            'outerArcs' => [],
            'selectedParent' => $selectedParent,
            'selectedChild' => $selectedChild,
            'centerCount' => $selectedChild['count'] ?? ($selectedParent['count'] ?? $totalProducts),
            'centerTitle' => $selectedChild['name'] ?? ($selectedParent['name'] ?? 'All Categories'),
            'centerSubtitle' => 'Products',
        ];
    }
}
