
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();

            // ID dari sistem ExploreHub versi lama, misalnya exp-01
            $table->string('legacy_id')->nullable()->unique();

            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category');
            $table->string('category_label')->nullable();

            $table->string('location');
            $table->string('region')->nullable();

            $table->text('description')->nullable();

            $table->unsignedBigInteger('price_estimate')->default(0);

            $table->string('duration')->nullable();
            $table->string('difficulty')->nullable();

            $table->string('image_path')->nullable();

            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);

            $table->json('facilities')->nullable();

            $table->boolean('is_published')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
