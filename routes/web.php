<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AhpManagementController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CriterionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DecisionMatrixController;
use App\Http\Controllers\Admin\ImportExportController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PublicationController;
use App\Http\Controllers\Admin\RespondentController;
use App\Http\Controllers\Admin\SawManagementController;
use App\Http\Controllers\AhpController;
use App\Http\Controllers\ConsumerWizardController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\RecommendationController;
use Illuminate\Support\Facades\Route;

// 1. Public Consumer Portal Routes
Route::get('/', [PublicPortalController::class, 'home'])->name('home');
Route::get('/discover', [PublicPortalController::class, 'discover'])->name('discover');
Route::get('/products/{slug}', [PublicPortalController::class, 'productDetail'])->name('products.show');
Route::get('/recommendations/general', [PublicPortalController::class, 'generalRecommendation'])->name('recommendations.general');
Route::get('/compare', [PublicPortalController::class, 'compare'])->name('products.compare');
Route::get('/about', [PublicPortalController::class, 'about'])->name('about');
Route::get('/saw-calculations', [PublicPortalController::class, 'sawCalculations'])->name('saw.calculations');
Route::get('/faq', [PublicPortalController::class, 'faq'])->name('faq');

// 2. Consumer Personal Recommendation Guided Wizard (Find My Match — Token-Isolated + Filter Modes)
Route::get('/find-my-match', [ConsumerWizardController::class, 'landing'])->name('find-my-match');
Route::post('/find-my-match/start', [ConsumerWizardController::class, 'start'])->name('wizard.start');
Route::get('/find-my-match/{token}/needs', [ConsumerWizardController::class, 'showNeeds'])->name('wizard.needs');
Route::post('/find-my-match/{token}/needs', [ConsumerWizardController::class, 'saveNeeds'])->name('wizard.needs.save');
Route::get('/find-my-match/{token}/ahp', [ConsumerWizardController::class, 'showAhp'])->name('wizard.ahp');
Route::post('/find-my-match/{token}/ahp/draft', [ConsumerWizardController::class, 'saveAhpDraft'])->name('wizard.ahp.draft');
Route::post('/find-my-match/{token}/calculate', [ConsumerWizardController::class, 'calculatePersonal'])->name('wizard.calculate');
Route::get('/find-my-match/{token}/results', [ConsumerWizardController::class, 'showResults'])->name('wizard.results');
Route::post('/find-my-match/{token}/filter-mode', [ConsumerWizardController::class, 'updateFilterMode'])->name('wizard.filter-mode');
Route::get('/find-my-match/{token}/calculations', [ConsumerWizardController::class, 'showCalculations'])->name('wizard.calculations');

// 3. Direct Individual AHP & SAW Engine Routes (Combined from GitHub feature branch)
Route::prefix('ahp')->name('ahp.')->group(function (): void {
    Route::get('/', [AhpController::class, 'index'])->name('index');
    Route::post('/calculate', [AhpController::class, 'calculate'])->name('calculate');
    Route::get('/summary', [AhpController::class, 'summary'])->name('summary');
    Route::post('/reset', [AhpController::class, 'reset'])->name('reset');
});

Route::prefix('saw')->name('saw.')->group(function (): void {
    Route::post('/calculate', [RecommendationController::class, 'calculate'])->name('calculate');
    Route::get('/results', [RecommendationController::class, 'results'])->name('results');
});

// 4. Admin Authentication & Protected Management Panel Routes
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');

    Route::middleware('admin')->group(function (): void {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Dashboard & Global Pipeline Recalculation
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/recalculate-all', [DashboardController::class, 'recalculateAll'])->name('recalculate-all');

        // Master Products
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Master Brands
        Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');

        // Master Criteria & Assessment Rubrics
        Route::get('/criteria', [CriterionController::class, 'index'])->name('criteria.index');
        Route::put('/criteria/{criterion}', [CriterionController::class, 'updateCriterion'])->name('criteria.update');
        Route::post('/criteria/{criterion}/scales', [CriterionController::class, 'storeScale'])->name('criteria.scales.store');
        Route::put('/scales/{scale}', [CriterionController::class, 'updateScale'])->name('criteria.scales.update');
        Route::post('/criteria/approve-all-rubrics', [CriterionController::class, 'approveAllRubrics'])->name('criteria.approve-all');

        // Respondents & Data Sources Evidence
        Route::get('/respondents', [RespondentController::class, 'respondentsIndex'])->name('respondents.index');
        Route::put('/respondents/{respondent}', [RespondentController::class, 'updateRespondent'])->name('respondents.update');

        Route::get('/data-sources', [RespondentController::class, 'dataSourcesIndex'])->name('data-sources.index');
        Route::post('/data-sources', [RespondentController::class, 'storeDataSource'])->name('data-sources.store');
        Route::put('/data-sources/{dataSource}', [RespondentController::class, 'updateDataSource'])->name('data-sources.update');
        Route::delete('/data-sources/{dataSource}', [RespondentController::class, 'destroyDataSource'])->name('data-sources.destroy');

        // Decision Matrix & Versioning
        Route::get('/decision-matrix', [DecisionMatrixController::class, 'index'])->name('decision-matrix.index');
        Route::put('/decision-matrix', [DecisionMatrixController::class, 'updateMatrix'])->name('decision-matrix.update');
        Route::post('/decision-matrix/versions', [DecisionMatrixController::class, 'createDatasetVersion'])->name('decision-matrix.versions.store');

        // AHP Management & Geometric Mean AIJ
        Route::get('/ahp/{sessionCode}', [AhpManagementController::class, 'show'])->name('ahp.show');
        Route::put('/ahp/{sessionCode}', [AhpManagementController::class, 'updateComparisons'])->name('ahp.update');
        Route::post('/ahp-aij/recalculate', [AhpManagementController::class, 'recalculateAij'])->name('ahp.recalculate-aij');

        // SAW Calculation, Rankings, Scenario Comparison, Sensitivity Analysis & History
        Route::get('/saw', [SawManagementController::class, 'index'])->name('saw.index');
        Route::post('/saw/{sessionCode}/recalculate', [SawManagementController::class, 'recalculateScenario'])->name('saw.recalculate');
        Route::get('/rankings/{sessionCode}', [SawManagementController::class, 'ranking'])->name('rankings.show');
        Route::get('/rankings-comparison', [SawManagementController::class, 'comparison'])->name('rankings.comparison');
        Route::get('/analysis', [SawManagementController::class, 'analysis'])->name('analysis.index');
        Route::get('/history', [SawManagementController::class, 'history'])->name('history.index');
        Route::get('/history/saw/{sawSession}', [SawManagementController::class, 'historySnapshot'])->name('history.snapshot');

        // Import & Export (.xlsx / .csv)
        Route::get('/import-export', [ImportExportController::class, 'index'])->name('import-export.index');
        Route::get('/export/saw/{sawSession}', [ImportExportController::class, 'exportSaw'])->name('export.saw');
        Route::get('/export/decision-matrix', [ImportExportController::class, 'exportMatrix'])->name('export.matrix');
        Route::post('/import/decision-matrix', [ImportExportController::class, 'importMatrix'])->name('import.matrix');

        // Publication Workflow (Review, Approve, Publish, Unpublish)
        Route::get('/publication', [PublicationController::class, 'index'])->name('publication.index');
        Route::post('/publication/approve', [PublicationController::class, 'approveReview'])->name('publication.approve');
        Route::post('/publication/publish', [PublicationController::class, 'publish'])->name('publication.publish');
        Route::post('/publication/unpublish', [PublicationController::class, 'unpublish'])->name('publication.unpublish');
    });
});
