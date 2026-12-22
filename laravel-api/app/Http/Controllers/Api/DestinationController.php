<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DestinationController extends Controller
{
    /**
     * GET /api/destinations
     * Menampilkan daftar destinasi.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Destination::query()
            ->where('is_published', true);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('region')) {
            $query->where('region', $request->region);
        }

        $destinations = $query
            ->orderBy('id')
            ->get()
            ->map(fn ($destination) => $this->formatDestination($destination));

        return response()->json([
            'success' => true,
            'message' => 'Daftar destinasi berhasil diambil.',
            'data' => $destinations,
        ]);
    }

    /**
     * GET /api/destinations/{destination}
     * Menampilkan detail destinasi.
     */
    public function show(string $destination): JsonResponse
    {
        $item = Destination::where('is_published', true)
            ->where('id', $destination)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Detail destinasi berhasil diambil.',
            'data' => $this->formatDestination($item),
        ]);
    }

    /**
     * POST /api/destinations
     * Menambahkan destinasi baru, termasuk upload gambar.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:destinations,slug'],
            'category' => ['required', 'string', 'max:100'],
            'category_label' => ['nullable', 'string', 'max:100'],
            'location' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price_estimate' => ['required', 'integer', 'min:0'],
            'duration' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['nullable', 'string', 'max:100'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] = $validated['slug']
            ?? Str::slug($validated['title']) . '-' . Str::random(6);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')
                ->store('destinations', 'public');
        }

        unset($validated['image']);

        $item = Destination::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil ditambahkan.',
            'data' => $this->formatDestination($item),
        ], 201);
    }

    /**
     * PUT /api/destinations/{destination}
     * Memperbarui destinasi dan mengganti gambar jika diunggah.
     */
    public function update(Request $request, string $destination): JsonResponse
    {
        $item = Destination::findOrFail($destination);
        $oldImagePath = $item->image_path;

        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('destinations', 'slug')->ignore($item->id),
            ],
            'category' => ['sometimes', 'required', 'string', 'max:100'],
            'category_label' => ['nullable', 'string', 'max:100'],
            'location' => ['sometimes', 'required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'price_estimate' => ['sometimes', 'required', 'integer', 'min:0'],
            'duration' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['nullable', 'string', 'max:100'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'max:255'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image_path'] = $request->file('image')
                ->store('destinations', 'public');
        }

        unset($validated['image']);

        $item->update($validated);

        // Hapus gambar lama hanya setelah data berhasil diperbarui.
        if (
            $oldImagePath &&
            $oldImagePath !== $item->image_path &&
            !$this->isExternalImage($oldImagePath)
        ) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil diperbarui.',
            'data' => $this->formatDestination($item->fresh()),
        ]);
    }

    /**
     * DELETE /api/destinations/{destination}
     * Menghapus destinasi dan gambar lokalnya.
     */
    public function destroy(string $destination): JsonResponse
    {
        $item = Destination::findOrFail($destination);
        $imagePath = $item->image_path;

        $item->delete();

        if ($imagePath && !$this->isExternalImage($imagePath)) {
            Storage::disk('public')->delete($imagePath);
        }

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil dihapus.',
        ]);
    }

    /**
     * Memeriksa apakah gambar berasal dari URL eksternal.
     */
    private function isExternalImage(?string $path): bool
    {
        return $path !== null &&
            Str::startsWith($path, ['http://', 'https://']);
    }

    /**
     * Menyamakan format respons API dengan data website ExploreHub lama.
     */
    private function formatDestination(Destination $item): array
    {
        $image = $item->image_path;

        if ($image && !$this->isExternalImage($image)) {
            $image = Storage::disk('public')->url($image);
        }

        return [
            'id' => $item->legacy_id ?? (string) $item->id,
            'databaseId' => $item->id,
            'title' => $item->title,
            'category' => $item->category,
            'categoryLabel' => $item->category_label,
            'location' => $item->location,
            'region' => $item->region,
            'price' => $item->price_estimate,
            'priceDisplay' => 'Rp ' . number_format(
                $item->price_estimate,
                0,
                ',',
                '.'
            ),
            'rating' => (float) $item->rating,
            'reviewsCount' => $item->reviews_count,
            'duration' => $item->duration,
            'difficulty' => $item->difficulty,
            'image' => $image,
            'description' => $item->description,
            'facilities' => $item->facilities ?? [],
        ];
    }
}
