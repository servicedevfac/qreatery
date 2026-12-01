<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PublicMenuResource;
use App\Models\Category;
use App\Models\Restaurant;
use App\PreparationStation;
use Illuminate\Http\Request;

class PublicMenuController extends Controller
{
    public function __invoke(Request $request, Restaurant $restaurant): PublicMenuResource
    {
        abort_unless($restaurant->status->value === 'active', 404);

        $visibleProducts = function ($productQuery) use ($request): void {
            $productQuery->where('status', 'active')
                ->where('is_available', true)
                ->when($request->filled('search'), fn ($searchQuery) => $searchQuery->where('name', 'like', '%'.$request->string('search')->toString().'%'));
        };
        $productRelations = [
            'variants' => fn ($variantQuery) => $variantQuery->where('is_active', true)->orderBy('position'),
            'optionGroups' => fn ($groupQuery) => $groupQuery->where('is_active', true)->orderBy('position'),
            'optionGroups.options' => fn ($optionQuery) => $optionQuery->where('is_active', true)->orderBy('position'),
        ];

        $restaurant->load(['categories' => function ($query) use ($visibleProducts, $productRelations): void {
            $query->where('is_active', true)
                ->whereNull('archived_at')
                ->whereHas('products', $visibleProducts)
                ->with(['products' => function ($productQuery) use ($visibleProducts, $productRelations): void {
                    $visibleProducts($productQuery);
                    $productQuery->with($productRelations)->orderBy('position')->orderBy('name');
                }])
                ->orderBy('position')
                ->orderBy('name');
        }]);

        // Les plats enregistrés sans catégorie restent visibles, dans une rubrique « Autres plats » en fin de carte.
        $uncategorized = $restaurant->products()
            ->whereNull('category_id')
            ->tap($visibleProducts)
            ->with($productRelations)
            ->orderBy('position')
            ->orderBy('name')
            ->get();

        if ($uncategorized->isNotEmpty()) {
            $otherDishes = new Category([
                'name' => 'Autres plats',
                'slug' => 'autres-plats',
                'preparation_station' => PreparationStation::Kitchen,
                'position' => PHP_INT_MAX,
                'is_active' => true,
            ]);
            $otherDishes->id = 0;
            $otherDishes->setRelation('products', $uncategorized);
            $restaurant->setRelation('categories', $restaurant->categories->push($otherDishes));
        }

        return new PublicMenuResource($restaurant);
    }
}
