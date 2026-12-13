<?php

use App\Enums\ListingCondition;
use App\Enums\ListingStatus;
use App\Enums\ListingType;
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
        Schema::create('listings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('state_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('city_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();

            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');

            $table->enum('condition', array_column(ListingCondition::cases(), 'value'));

            $table->enum('listing_type', array_column(ListingType::cases(), 'value'));

            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('estimated_value')->nullable();
            $table->char('currency', 3)->default('NGN');

            $table->enum('status', array_column(ListingStatus::cases(), 'value'))
                ->default(ListingStatus::DRAFT->value);

            $table->unsignedBigInteger('views_count')->default(0);

            $table->timestamp('published_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
            $table->index(['category_id', 'status']);
            $table->index(['listing_type', 'status']);
            $table->index(['state_id', 'city_id']);
            $table->index(['created_at', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
