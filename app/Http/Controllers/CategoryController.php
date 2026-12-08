<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __construct(private readonly CategoryService $categories)
    {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Settings/Categories', [
            'items' => $this->categories->expenseList($request->user()),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->categories->createExpense($request->user(), $request->validated('name'));

        return back()->with('success', 'নতুন খরচ যোগ হয়েছে।');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        Gate::authorize('update', $category);
        $this->categories->update($category, $request->validated('name'));

        return back()->with('success', 'খরচ আপডেট হয়েছে।');
    }

    public function destroy(Category $category): RedirectResponse
    {
        Gate::authorize('delete', $category);
        $this->categories->delete($category);

        return back()->with('success', 'খরচ মুছে ফেলা হয়েছে।');
    }
}
