<?php

use App\Enums\OfferItemImagesStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('offer_item_images', function (Blueprint $table) {
            $table->id();

            $table->foreignId('offer_item_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('image_path');

            $table->unsignedSmallInteger('position')->default(0);

            $table->timestamps();

            $table->index(['offer_item_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offer_item_images');
    }
};
