<?php

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $type = in_array($request->query('type'), array_keys(Category::TYPES), true)
            ? $request->query('type')
            : Category::TYPE_EXPENSE;

        $categories = $request->user()
            ->categories()
            ->ofType($type)
            ->roots()
            ->with('children')
            ->ordered()
            ->get();

        $parents = $request->user()
            ->categories()
            ->ofType($type)
            ->roots()
            ->ordered()
            ->get();

        return view('pages.settings.categories.index', [
            'type' => $type,
            'types' => Category::TYPES,
            'icons' => Category::ICONS,
            'categories' => $categories,
            'parents' => $parents,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $request->user()->categories()->create($request->validated());

        return redirect()
            ->route('categories.index', ['type' => $category->type])
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $category->update($request->validated());

        return redirect()
            ->route('categories.index', ['type' => $category->type])
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function status(Request $request, Category $category): RedirectResponse
    {
        abort_unless($category->user_id === $request->user()->id, 404);

        $category->update(['is_active' => ! $category->is_active]);

        return back()->with(
            'success',
            $category->is_active ? 'Kategori diaktifkan kembali.' : 'Kategori dinonaktifkan.'
        );
    }
}
