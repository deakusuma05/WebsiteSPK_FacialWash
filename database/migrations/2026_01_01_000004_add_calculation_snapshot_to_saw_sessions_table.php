<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('saw_sessions', 'calculation_snapshot')) {
            Schema::table('saw_sessions', function (Blueprint $table) {
                $table->json('calculation_snapshot')->nullable()->after('dividers');
            });
        }

        // --- saw_details ---
        if (! Schema::hasColumn('saw_details', 'product_code_snapshot')) {
            Schema::table('saw_details', function (Blueprint $table) {
                $table->string('product_code_snapshot', 16)->default('')->after('product_id');
                $table->string('product_name_snapshot', 255)->nullable()->after('product_code_snapshot');
            });
        }

        $sawDetailIndexes = collect(Schema::getIndexes('saw_details'))->pluck('name')->all();
        if (! in_array('uniq_saw_detail_session_code_criterion', $sawDetailIndexes, true)) {
            Schema::table('saw_details', function (Blueprint $table) {
                $table->unique(['saw_session_id', 'product_code_snapshot', 'criterion_id'], 'uniq_saw_detail_session_code_criterion');
            });
        }

        $sawDetailFks = collect(Schema::getForeignKeys('saw_details'))->pluck('name')->all();
        if (in_array('saw_details_product_id_foreign', $sawDetailFks, true)) {
            Schema::table('saw_details', function (Blueprint $table) {
                $table->dropForeign('saw_details_product_id_foreign');
            });
        }

        if (in_array('uniq_saw_detail_session_product_criterion', $sawDetailIndexes, true)) {
            Schema::table('saw_details', function (Blueprint $table) {
                $table->dropUnique('uniq_saw_detail_session_product_criterion');
            });
        }

        Schema::table('saw_details', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });

        // --- ranking_results ---
        if (! Schema::hasColumn('ranking_results', 'product_code_snapshot')) {
            Schema::table('ranking_results', function (Blueprint $table) {
                $table->string('product_code_snapshot', 16)->default('')->after('product_id');
                $table->string('product_name_snapshot', 255)->nullable()->after('product_code_snapshot');
                $table->string('brand_name_snapshot', 120)->nullable()->after('product_name_snapshot');
            });
        }

        $rankingIndexes = collect(Schema::getIndexes('ranking_results'))->pluck('name')->all();
        if (! in_array('uniq_ranking_session_code', $rankingIndexes, true)) {
            Schema::table('ranking_results', function (Blueprint $table) {
                $table->unique(['saw_session_id', 'product_code_snapshot'], 'uniq_ranking_session_code');
            });
        }

        $rankingFks = collect(Schema::getForeignKeys('ranking_results'))->pluck('name')->all();
        if (in_array('ranking_results_product_id_foreign', $rankingFks, true)) {
            Schema::table('ranking_results', function (Blueprint $table) {
                $table->dropForeign('ranking_results_product_id_foreign');
            });
        }

        if (in_array('uniq_ranking_session_product', $rankingIndexes, true)) {
            Schema::table('ranking_results', function (Blueprint $table) {
                $table->dropUnique('uniq_ranking_session_product');
            });
        }

        Schema::table('ranking_results', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ranking_results', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('ranking_results', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->unique(['saw_session_id', 'product_id'], 'uniq_ranking_session_product');
            $table->dropUnique('uniq_ranking_session_code');
            $table->dropColumn(['product_code_snapshot', 'product_name_snapshot', 'brand_name_snapshot']);
        });

        Schema::table('saw_details', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });

        Schema::table('saw_details', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->unique(['saw_session_id', 'product_id', 'criterion_id'], 'uniq_saw_detail_session_product_criterion');
            $table->dropUnique('uniq_saw_detail_session_code_criterion');
            $table->dropColumn(['product_code_snapshot', 'product_name_snapshot']);
        });

        Schema::table('saw_sessions', function (Blueprint $table) {
            $table->dropColumn('calculation_snapshot');
        });
    }
};
