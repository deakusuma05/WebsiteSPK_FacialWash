<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consumer_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_token', 64)->unique();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->restrictOnDelete();
            $table->string('status', 32)->default('in_progress')->index();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->json('questionnaire_answers')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('consumer_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consumer_session_id')->unique()->constrained('consumer_sessions')->cascadeOnDelete();
            $table->string('skin_type', 40)->default('oily');
            $table->unsignedInteger('budget_max_per_100ml')->nullable();
            $table->json('preferred_brand_ids')->nullable();
            $table->boolean('no_brand_preference')->default(true);
            $table->string('ranking_mode', 32)->default('all_products');
            $table->timestamps();
        });

        Schema::create('ahp_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_code', 64)->unique();
            $table->string('name', 180);
            $table->string('session_type', 40)->index();
            $table->foreignId('respondent_id')->nullable()->constrained('respondents')->nullOnDelete();
            $table->foreignId('consumer_session_id')->nullable()->constrained('consumer_sessions')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('criteria_count')->default(5);
            $table->double('lambda_max')->nullable();
            $table->double('ci')->nullable();
            $table->double('ri')->nullable();
            $table->double('cr')->nullable();
            $table->boolean('is_consistent')->default(false)->index();
            $table->boolean('is_simulation')->default(true)->index();
            $table->string('confirmation_status', 40)->default('pending_reconfirmation');
            $table->string('approval_status', 32)->default('draft')->index();
            $table->boolean('is_published')->default(false)->index();
            $table->boolean('needs_recalculation')->default(false)->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->json('calculation_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('pairwise_comparisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ahp_session_id')->constrained('ahp_sessions')->cascadeOnDelete();
            $table->foreignId('criterion_row_id')->constrained('criteria')->cascadeOnDelete();
            $table->foreignId('criterion_col_id')->constrained('criteria')->cascadeOnDelete();
            $table->double('value');
            $table->string('selected_side', 10)->nullable();
            $table->unsignedTinyInteger('saaty_scale')->nullable();
            $table->boolean('is_input_pair')->default(false);
            $table->timestamps();

            $table->unique(['ahp_session_id', 'criterion_row_id', 'criterion_col_id'], 'uniq_pairwise_session_row_col');
        });

        Schema::create('criterion_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ahp_session_id')->constrained('ahp_sessions')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->double('weight');
            $table->double('weighted_sum')->nullable();
            $table->double('consistency_vector')->nullable();
            $table->unsignedTinyInteger('rank_order')->nullable();
            $table->timestamps();

            $table->unique(['ahp_session_id', 'criterion_id'], 'uniq_weight_session_criterion');
        });

        Schema::create('ahp_session_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_ahp_session_id')->constrained('ahp_sessions')->cascadeOnDelete();
            $table->foreignId('member_ahp_session_id')->constrained('ahp_sessions')->cascadeOnDelete();
            $table->double('member_weight')->default(1.0);
            $table->timestamps();

            $table->unique(['parent_ahp_session_id', 'member_ahp_session_id'], 'uniq_ahp_parent_member');
        });

        Schema::create('saw_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_code', 64)->unique();
            $table->string('name', 180);
            $table->string('session_type', 40)->index();
            $table->foreignId('dataset_version_id')->constrained('dataset_versions')->restrictOnDelete();
            $table->foreignId('ahp_session_id')->constrained('ahp_sessions')->restrictOnDelete();
            $table->foreignId('consumer_session_id')->nullable()->constrained('consumer_sessions')->cascadeOnDelete();
            $table->string('ranking_mode', 32)->default('all_products');
            $table->unsignedSmallInteger('evaluated_product_count')->default(0);
            $table->json('active_filters')->nullable();
            $table->json('dividers')->nullable();
            $table->boolean('is_simulation')->default(true)->index();
            $table->boolean('is_published')->default(false)->index();
            $table->string('approval_status', 32)->default('draft')->index();
            $table->boolean('needs_recalculation')->default(false)->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('saw_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saw_session_id')->constrained('saw_sessions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('criteria')->cascadeOnDelete();
            $table->double('raw_score');
            $table->double('divider_value');
            $table->double('normalized_value');
            $table->double('weight_used');
            $table->double('contribution_value');
            $table->timestamps();

            $table->unique(['saw_session_id', 'product_id', 'criterion_id'], 'uniq_saw_detail_session_product_criterion');
        });

        Schema::create('ranking_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saw_session_id')->constrained('saw_sessions')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->double('preference_score');
            $table->unsignedSmallInteger('rank_position');
            $table->boolean('is_tied')->default(false);
            $table->boolean('passes_display_filter')->default(true);
            $table->foreignId('dominant_criterion_id')->nullable()->constrained('criteria')->nullOnDelete();
            $table->text('explanation_summary')->nullable();
            $table->timestamps();

            $table->unique(['saw_session_id', 'product_id'], 'uniq_ranking_session_product');
            $table->index(['saw_session_id', 'rank_position'], 'idx_ranking_session_position');
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->string('type', 24)->default('string');
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('ranking_results');
        Schema::dropIfExists('saw_details');
        Schema::dropIfExists('saw_sessions');
        Schema::dropIfExists('ahp_session_members');
        Schema::dropIfExists('criterion_weights');
        Schema::dropIfExists('pairwise_comparisons');
        Schema::dropIfExists('ahp_sessions');
        Schema::dropIfExists('consumer_preferences');
        Schema::dropIfExists('consumer_sessions');
    }
};
