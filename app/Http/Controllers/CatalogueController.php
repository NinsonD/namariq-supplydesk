<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogueController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = $filters['search'] ?? '';
        $category = $filters['category_id'] ?? null;

        $materials = Material::requestable()->with('category:id,name')
            ->when($category, fn ($query) => $query->where('category_id', $category))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($query) => $query->whereLike('name', '%'.$search.'%')->orWhereLike('code', '%'.$search.'%')
            ))
            ->orderBy('display_order')->orderBy('name')->orderBy('id')
            ->paginate(18)->withQueryString();

        return Inertia::render('Catalogue', [
            'materials' => $materials,
            'categories' => Category::query()->where('is_active', true)->orderBy('display_order')->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search, 'category_id' => $category],
        ]);
    }

    public function image(Request $request, Material $material): StreamedResponse
    {
        abort_unless($request->user()->isStaff() || ($material->is_active && $material->category?->is_active), 404);
        $disk = Storage::disk('local');
        abort_unless($material->image_path && $disk->exists($material->image_path), 404);

        return $disk->response($material->image_path, headers: [
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
