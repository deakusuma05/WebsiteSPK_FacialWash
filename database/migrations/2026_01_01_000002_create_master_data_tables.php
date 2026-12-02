<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->string('country', 80)->nullable();
            $table->string('website_url', 255)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->unsignedSmallInteger('numeric_order')->index();
            $table->foreignId('brand_id')->constrained('brands')->restrictOnDelete();
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('image_url', 500)->nullable();
            $table->string('image_license_note', 255)->nullable();
            $table->unsignedInteger('actual_price_idr')->nullable();
            $table->decimal('package_volume_value', 10, 2)->nullable();
            $table->string('package_volume_unit', 16)->nullable();
            $table->decimal('price_per_100ml_idr', 12, 2)->nullable()->index();
            $table->string('skin_type_claim', 120)->nullable();
            $table->text('active_ingredients_verified')->nullable();
            $table->string('texture_label', 120)->nullable();
            $table->string('verification_status', 40)->default('partial_needs_verification')->index();
            $table->text('audit_notes')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->index(['brand_id', 'is_active']);
        });

        Schema::create('criteria', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 120);
            $table->enum('attribute', ['benefit', 'cost']);
            $table->unsignedTinyInteger('scale_min')->default(1);
            $table->unsignedTinyInteger('scale_max')->default(4);
            $table->string('rubric_status', 24)->default('draft');
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('display_order')->default(1);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('criterion_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->string('code', 16);
            $table->unsignedTinyInteger('score');
            $table->string('label', 255);
            $table->text('description')->nullable();
            $table->string('priority_note', 120)->nullable();
            $table->string('status', 24)->default('draft');
            $table->timestamps();

            $table->unique(['criterion_id', 'score']);
            $table->unique(['criterion_id', 'code']);
        });

        Schema::create('respondents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('label', 150);
            $table->string('profile_summary', 255)->nullable();
            $table->string('confirmation_status', 40)->default('pending_reconfirmation')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('confirmation_evidence_note')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('dataset_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version_code', 64)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('source_reference', 255)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->boolean('is_current')->default(false)->index();
            $table->foreignId('parent_version_id')->nullable()->constrained('dataset_versions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('product_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->string('verification_status', 40)->default('partial_needs_verification');
            $table->string('audit_note', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['dataset_version_id', 'product_id', 'criterion_id'], 'uniq_eval_version_product_criterion');
            $table->index(['dataset_version_id', 'criterion_id'], 'idx_eval_version_criterion');
        });

        Schema::create('data_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->cascadeOnDelete();
            $table->foreignId('criterion_id')->nullable()->constrained('criteria')->nullOnDelete();
            $table->string('source_type', 40)->index();
            $table->string('title', 255);
            $table->text('url')->nullable();
            $table->date('captured_at')->nullable();
            $table->string('verification_status', 40)->default('unverified')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('data_sources');
        Schema::dropIfExists('product_evaluations');
        Schema::dropIfExists('dataset_versions');
        Schema::dropIfExists('respondents');
        Schema::dropIfExists('criterion_scales');
        Schema::dropIfExists('criteria');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
    }
};
