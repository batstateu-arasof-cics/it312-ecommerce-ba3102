<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\CategoryRequest;
use App\Modules\Catalog\Models\Category;

/** Admin pages for creating, editing and deleting categories. */
class AdminCategoryController extends Controller
{
    public function index()
    {
        $categories = Category::with('parent')->withCount('products')->orderBy('name')->get();

        return view('catalog::admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('catalog::admin.categories.form', [
            'category' => new Category,
            'parents' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Category::uniqueSlug($data['name']);

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category)
    {
        return view('catalog::admin.categories.form', [
            'category' => $category,
            'parents' => Category::whereNotIn('id', array_merge([$category->id], $category->descendantIds()))->orderBy('name')->get(),
        ]);
    }

    public function update(CategoryRequest $request, Category $category)
    {
        $data = $request->validated();

        if ($data['name'] !== $category->name) {
            $data['slug'] = Category::uniqueSlug($data['name'], $category->id);
        }

        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        // Deleting a category would also delete its products, so it is blocked here.
        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Cannot delete \"{$category->name}\": it still has products. Move or deactivate them first.");
        }

        if ($category->children()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Cannot delete \"{$category->name}\": it still has sub-categories.");
        }

        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted.');
    }
}
