<?php

use App\Enums\PriceEstimationStatus;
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
        Schema::create('listing_price_estimations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('listing_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('provider')->nullable();
            $table->string('model')->nullable();

            $table->unsignedInteger('estimated_price')->nullable();
            $table->unsignedInteger('min_price')->nullable();
            $table->unsignedInteger('max_price')->nullable();

            // Confidence percentage, e.g. 85.50
            $table->decimal('confidence_score', 5, 2)->nullable();

            $table->char('currency', 3)->default('NGN');

            // Snapshot of listing details and images used for estimation.
            $table->json('input_snapshot')->nullable();

            $table->enum('status', array_column(PriceEstimationStatus::cases(), 'value'))->default(PriceEstimationStatus::PENDING->value);

            $table->text('error_message')->nullable();

            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['listing_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listing_price_estimations');
    }
};
