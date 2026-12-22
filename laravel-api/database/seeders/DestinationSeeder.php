<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = base_path('../public/data/destinations.json');

        if (!file_exists($jsonPath)) {
            throw new RuntimeException(
                'File destinations.json tidak ditemukan: ' . $jsonPath
            );
        }

        $data = json_decode(
            file_get_contents($jsonPath),
            true
        );

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException(
                'JSON tidak valid: ' . json_last_error_msg()
            );
        }

        if (!is_array($data)) {
            throw new RuntimeException(
                'Format JSON harus berupa array destinasi.'
            );
        }

        $total = 0;

        foreach ($data as $item) {
            if (
                !is_array($item) ||
                empty($item['id']) ||
                empty($item['title'])
            ) {
                continue;
            }

            $legacyId = $item['id'];

            Destination::updateOrCreate(
                ['legacy_id' => $legacyId],
                [
                    'slug' => Str::slug($item['title'])
                        . '-' . $legacyId,

                    'title' => $item['title'],
                    'category' => $item['category'] ?? 'other',
                    'category_label' => $item['categoryLabel'] ?? null,
                    'location' => $item['location'] ?? '-',
                    'region' => $item['region'] ?? null,
                    'description' => $item['description'] ?? null,
                    'price_estimate' => (int) ($item['price'] ?? 0),
                    'duration' => $item['duration'] ?? null,
                    'difficulty' => $item['difficulty'] ?? null,
                    'image_path' => $item['image'] ?? null,
                    'rating' => (float) ($item['rating'] ?? 0),
                    'reviews_count' => (int) ($item['reviewsCount'] ?? 0),
                    'facilities' => $item['facilities'] ?? [],
                    'is_published' => true,
                ]
            );

            $total++;
        }

        $this->command->info(
            "Berhasil mengimpor {$total} destinasi ExploreHub."
        );
    }
}
