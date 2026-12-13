<?php

use App\Enums\OfferItemStatus;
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
        Schema::create('offer_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('offer_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('source_listing_id')
                ->nullable()
                ->constrained('listings')
                ->nullOnDelete();

            // Snapshot of the offered item at the time of the offer.
            $table->string('title');
            $table->text('description')->nullable();

            $table->enum('condition', array_column(OfferItemStatus::cases(), 'value'))->nullable();

            $table->unsignedInteger('estimated_value')->nullable();
            $table->char('currency', 3)->default('NGN');

            $table->timestamps();

            $table->index(['offer_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offer_items');
    }
};
