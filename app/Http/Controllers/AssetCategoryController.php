<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use Illuminate\Http\Request;

class AssetCategoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));

        $categories = AssetCategory::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%");
            }))
            ->withCount('assets')
            ->withSum('assets as units', 'quantity')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $totalAssets = Asset::count();

        return view('pages.assets.categories.index', compact('categories', 'search', 'totalAssets'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        AssetCategory::create($request->only('name', 'description'));

        return redirect()->route('asset-categories.index')->with('success', 'Category created successfully.');
    }

    public function update(Request $request, AssetCategory $assetCategory)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $assetCategory->update($request->only('name', 'description'));

        return redirect()->route('asset-categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(AssetCategory $assetCategory)
    {
        // Deleting would leave its assets with no category (the foreign key sets it to null).
        if ($assetCategory->assets()->exists()) {
            return redirect()->route('asset-categories.index')->with('error', 'Cannot delete a category that has assets. Move them to another category first.');
        }

        $assetCategory->delete();
        return redirect()->route('asset-categories.index')->with('success', 'Category deleted.');
    }
}
