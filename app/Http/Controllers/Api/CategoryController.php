<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:income,expense',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $query = Category::query();

        if (isset($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $categories = $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => $categories->items(),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'last_page' => $categories->lastPage(),
            ],
        ]);
    }

    public function show($id)
    {
        $category = Category::findOrFail($id);

        return response()->json([
            'data' => $category,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|in:income,expense',
            'description' => 'nullable|string|max:255',
        ]);

        $request->validate([
            'name' => [
                Rule::unique('categories', 'name')
                    ->where('type', $data['type']),
            ],
        ]);

        try {
            $category = Category::create(
                $data + ['description' => null]
            );
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'name' => ['Kategori dengan nama dan jenis tersebut sudah tersedia.'],
            ]);
        }

        return response()->json([
            'message' => 'Kategori berhasil ditambahkan.',
            'data' => $category,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $changes = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'type' => 'sometimes|required|in:income,expense',
            'description' => 'sometimes|nullable|string|max:255',
        ]);

        try {
            return DB::transaction(function () use ($changes, $id) {
                $category = Category::lockForUpdate()->findOrFail($id);

                $data = $changes + $category->only([
                    'name', 'type', 'description',
                ]);

                if (
                    $data['type'] !== $category->type &&
                    $category->transactions()->exists()
                ) {
                    return response()->json([
                        'message' => 'Jenis kategori yang sudah digunakan tidak dapat diubah.',
                    ], 409);
                }

                Validator::make($data, [
                    'name' => [
                        Rule::unique('categories', 'name')
                            ->where('type', $data['type'])
                            ->ignore($category->id),
                    ],
                ])->validate();

                $category->update($data);

                return response()->json([
                    'message' => 'Kategori berhasil diperbarui.',
                    'data' => $category,
                ]);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages([
                'name' => ['Kategori dengan nama dan jenis tersebut sudah tersedia.'],
            ]);
        }
    }

    public function destroy($id)
    {
        return DB::transaction(function () use ($id) {
            $category = Category::lockForUpdate()->findOrFail($id);

            if ($category->transactions()->exists()) {
                return response()->json([
                    'message' => 'Kategori tidak dapat dihapus karena sudah digunakan dalam transaksi.',
                ], 409);
            }

            $category->delete();

            return response()->noContent();
        });
    }
}