<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\LetterMediaController;
use App\Http\Controllers\MergeController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\GlobalIdentityController;
use App\Http\Controllers\GlobalIdentityMergeController;
use App\Http\Controllers\GlobalIdentityStrictMergeController;
use App\Http\Controllers\GlobalLocationController;
use App\Http\Controllers\GlobalLocationMergeController;
use App\Http\Controllers\GlobalPlaceController;
use App\Http\Controllers\GlobalPlaceMergeController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AppInfoController;
use App\Http\Controllers\KeywordController;
use App\Http\Controllers\DevToolsController;
use App\Http\Controllers\EditLinkController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProfessionController;
use App\Http\Controllers\ProfessionCategoryController;
use App\Http\Controllers\GlobalProfessionController;
use App\Http\Controllers\GlobalProfessionCategoryController;
use App\Http\Controllers\GlobalProfessionMergeController;
use App\Http\Controllers\LetterPreviewController;
use App\Http\Controllers\KeywordCategoryController;
use App\Http\Controllers\GlobalKeywordController;
use App\Http\Controllers\GlobalKeywordCategoryController;
use App\Http\Controllers\GlobalKeywordMergeController;
use App\Http\Controllers\LetterComparisonController;
use App\Http\Controllers\NationalityController;
use App\Http\Controllers\TenantStorageController;
use App\Http\Controllers\ReligionTranslationsController;
use App\Http\Controllers\OAIPMHController;
use App\Http\Controllers\MergeLetterController;
use App\Http\Controllers\Ajax\AjaxPlaceController;
use App\Http\Controllers\Ajax\AjaxKeywordController;
use App\Http\Controllers\Ajax\AjaxLetterFilterOptionsController;
use App\Http\Controllers\Ajax\AjaxIdentityController;
use App\Http\Controllers\Ajax\AjaxGlobalIdentityController;
use App\Http\Controllers\Ajax\SimilarItemsController;
use App\Http\Controllers\Ajax\SimilarNamesController;
use App\Http\Controllers\Ajax\SimilarPlacesController;
use App\Http\Controllers\Ajax\AjaxProfessionController;
use App\Http\Controllers\Ajax\SimilarLocationsController;
use App\Http\Controllers\Ajax\AjaxKeywordCategoryController;
use App\Http\Controllers\Ajax\AjaxGlobalKeywordCategoryController;
use App\Http\Controllers\Ajax\AjaxProfessionCategoryController;
use App\Http\Controllers\Ajax\AjaxReligionController;
use App\Http\Controllers\Ajax\AjaxGlobalProfessionCategoryController;
use App\Http\Controllers\Ajax\AjaxLetterComparisonController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use App\Http\Controllers\ReligionAdminController;
use App\Http\Controllers\ReligionTreeController;
use App\Http\Controllers\ReligionSearchController;
use App\Http\Controllers\PageLockController;
use App\Http\Controllers\InterTenantLetterTransferController;
use App\Http\Controllers\DataController;
use App\Http\Middleware\PrivateMediaResponse;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::middleware([InitializeTenancyByDomain::class, 'web'])->group(function () {
    Route::get('/', function () {
        return redirect()->route('letters');
    });

    Route::post('/page-locks/acquire', [PageLockController::class, 'acquire'])
        ->name('page-locks.acquire')
        ->middleware(['auth']);
    Route::post('/page-locks/heartbeat', [PageLockController::class, 'heartbeat'])
        ->name('page-locks.heartbeat')
        ->middleware(['auth']);

    Route::prefix('inter-tenant-transfers')
        ->name('inter-tenant-transfers.')
        ->middleware(['auth', 'can:manage-users'])
        ->group(function () {
            Route::get('/', [InterTenantLetterTransferController::class, 'index'])->name('index');
            Route::get('/preview/{targetTenant}', [InterTenantLetterTransferController::class, 'preview'])->name('preview');
            Route::post('/', [InterTenantLetterTransferController::class, 'store'])->name('store');
            Route::get('/mapping-search/{type}', [InterTenantLetterTransferController::class, 'searchMapping'])->name('mapping-search');
            Route::get('/{transfer}', [InterTenantLetterTransferController::class, 'show'])->name('show');
            Route::get('/{transfer}/dependencies/{type}/{sourceId}/copy-preview', [InterTenantLetterTransferController::class, 'copyDependencyPreview'])
                ->name('copy-dependency.preview');
            Route::post('/{transfer}/dependencies/{type}/{sourceId}/copy', [InterTenantLetterTransferController::class, 'copyDependency'])
                ->name('copy-dependency.store');
            Route::post('/{transfer}/save-mappings', [InterTenantLetterTransferController::class, 'saveMappings'])->name('save-mappings');
            Route::post('/{transfer}/approve', [InterTenantLetterTransferController::class, 'approve'])->name('approve');
            Route::post('/{transfer}/reject', [InterTenantLetterTransferController::class, 'reject'])->name('reject');
            Route::post('/{transfer}/cancel', [InterTenantLetterTransferController::class, 'cancel'])->name('cancel');
        });
    Route::post('/page-locks/release', [PageLockController::class, 'release'])
        ->name('page-locks.release')
        ->middleware(['auth']);



    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index'])
            ->name('users')
            ->middleware(['auth', 'can:manage-users']);

        Route::get('create', [UserController::class, 'create'])
            ->name('users.create')
            ->middleware(['auth', 'can:manage-users']);

        Route::get('{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit')
            ->middleware(['auth', 'can:manage-users']);

        Route::post('/', [UserController::class, 'store'])
            ->name('users.store')
            ->middleware(['auth', 'can:manage-users']);

        Route::put('{user}', [UserController::class, 'update'])
            ->name('users.update')
            ->middleware(['auth', 'can:manage-users']);

        Route::delete('{user}', [UserController::class, 'destroy'])
            ->name('users.destroy')
            ->middleware(['auth', 'can:manage-users']);
    });

    Route::prefix('locations')->group(function () {
        Route::get('/', [LocationController::class, 'index'])
            ->name('locations')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [LocationController::class, 'create'])
            ->name('locations.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{location}/edit', [LocationController::class, 'edit'])
            ->name('locations.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [LocationController::class, 'store'])
            ->name('locations.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{location}', [LocationController::class, 'update'])
            ->name('locations.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{location}', [LocationController::class, 'destroy'])
            ->name('locations.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export', [LocationController::class, 'export'])
            ->name('locations.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [LocationController::class, 'validation'])
            ->name('locations.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('local-merge', [LocationController::class, 'localMerge'])
            ->name('locations.local-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-merge', GlobalLocationMergeController::class)
            ->name('locations.global-merge')
            ->middleware(['auth', 'can:manage-users']);

        Route::get('/repository/search', [LocationController::class, 'searchRepository'])
            ->name('locations.repository.search')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('/archive/search', [LocationController::class, 'searchArchive'])
            ->name('locations.archive.search')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('/collection/search', [LocationController::class, 'searchCollection'])
            ->name('locations.collection.search')
        ->middleware(['auth', 'can:view-metadata']);
    });

    Route::prefix('global-locations')->middleware(['auth', 'can:manage-users'])->name('global.locations.')->group(function () {
        Route::get('create', [GlobalLocationController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalLocation}/edit', [GlobalLocationController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalLocationController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalLocation}', [GlobalLocationController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalLocation}', [GlobalLocationController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('professions')->group(function () {
        Route::get('/', [ProfessionController::class, 'index'])
            ->name('professions')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [ProfessionController::class, 'create'])
            ->name('professions.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{profession}/edit', [ProfessionController::class, 'edit'])
            ->name('professions.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [ProfessionController::class, 'store'])
            ->name('professions.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{profession}', [ProfessionController::class, 'update'])
            ->name('professions.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{profession}', [ProfessionController::class, 'destroy'])
            ->name('professions.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export', [ProfessionController::class, 'export'])
            ->name('professions.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [ProfessionController::class, 'validation'])
            ->name('professions.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('local-merge', [ProfessionController::class, 'localMerge'])
            ->name('professions.local-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-merge', GlobalProfessionMergeController::class)
            ->name('professions.global-merge')
            ->middleware(['auth', 'can:manage-users']);
    });

    Route::prefix('professions/category')->group(function () {
        Route::get('validation', [ProfessionCategoryController::class, 'validation'])
            ->name('professions.category.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('/', [ProfessionCategoryController::class, 'index'])
            ->name('professions.category')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('create', [ProfessionCategoryController::class, 'create'])
            ->name('professions.category.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{professionCategory}/edit', [ProfessionCategoryController::class, 'edit'])
            ->name('professions.category.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [ProfessionCategoryController::class, 'store'])
            ->name('professions.category.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{professionCategory}', [ProfessionCategoryController::class, 'update'])
            ->name('professions.category.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{professionCategory}', [ProfessionCategoryController::class, 'destroy'])
            ->name('professions.category.destroy')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('export', [ProfessionCategoryController::class, 'export'])
            ->name('professions.category.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('professions/category/{id}/attach', [ProfessionCategoryController::class, 'attachProfession'])
            ->name('professions.attach')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('professions/category/{category}/attach', [ProfessionCategoryController::class, 'storeAttachedProfession'])
            ->name('professions.category.attach')
            ->middleware(['auth', 'can:manage-metadata']);
    });

    Route::prefix('global-professions')->middleware(['auth'])->name('global.professions.')->group(function () {
        Route::get('/', [GlobalProfessionController::class, 'index'])
            ->name('index')
            ->middleware('can:view-metadata');

        Route::get('create', [GlobalProfessionController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalProfession}/edit', [GlobalProfessionController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalProfessionController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalProfession}', [GlobalProfessionController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalProfession}', [GlobalProfessionController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('global-profession-categories')->middleware(['auth'])->name('global.professions.category.')->group(function () {
        Route::get('/', [GlobalProfessionCategoryController::class, 'index'])
            ->name('index')
            ->middleware('can:view-metadata');

        Route::get('create', [GlobalProfessionCategoryController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalProfessionCategory}/edit', [GlobalProfessionCategoryController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalProfessionCategoryController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalProfessionCategory}', [GlobalProfessionCategoryController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalProfessionCategory}', [GlobalProfessionCategoryController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('keywords')->group(function () {
        Route::get('/', [KeywordController::class, 'index'])
            ->name('keywords')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [KeywordController::class, 'create'])
            ->name('keywords.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{keyword}/edit', [KeywordController::class, 'edit'])
            ->name('keywords.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [KeywordController::class, 'store'])
            ->name('keywords.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{keyword}', [KeywordController::class, 'update'])
            ->name('keywords.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{keyword}', [KeywordController::class, 'destroy'])
            ->name('keywords.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export', [KeywordController::class, 'export'])
            ->name('keywords.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [KeywordController::class, 'validation'])
            ->name('keywords.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('local-merge', [KeywordController::class, 'localMerge'])
            ->name('keywords.local-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-merge', GlobalKeywordMergeController::class)
            ->name('keywords.global-merge')
            ->middleware(['auth', 'can:manage-users']);
    });

    Route::prefix('keywords/category')->group(function () {
        Route::get('validation', [KeywordCategoryController::class, 'validation'])
            ->name('keywords.category.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('/', function () {
            return redirect()->route('keywords');
        });

        Route::get('create', [KeywordCategoryController::class, 'create'])
            ->name('keywords.category.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{keywordCategory}/edit', [KeywordCategoryController::class, 'edit'])
            ->name('keywords.category.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [KeywordCategoryController::class, 'store'])
            ->name('keywords.category.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{keywordCategory}', [KeywordCategoryController::class, 'update'])
            ->name('keywords.category.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{keywordCategory}', [KeywordCategoryController::class, 'destroy'])
            ->name('keywords.category.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export', [KeywordCategoryController::class, 'export'])
            ->name('keywords.category.export')
            ->middleware(['auth', 'can:manage-metadata']);
    });

    Route::prefix('global-keywords')->middleware(['auth'])->name('global.keywords.')->group(function () {
        Route::get('/', [GlobalKeywordController::class, 'index'])
            ->name('index')
            ->middleware('can:view-metadata');

        Route::get('create', [GlobalKeywordController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalKeyword}/edit', [GlobalKeywordController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalKeywordController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalKeyword}', [GlobalKeywordController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalKeyword}', [GlobalKeywordController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('global-keyword-categories')->middleware(['auth'])->name('global.keywords.category.')->group(function () {
        Route::get('/', [GlobalKeywordCategoryController::class, 'index'])
            ->name('index')
            ->middleware('can:view-metadata');

        Route::get('create', [GlobalKeywordCategoryController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalKeywordCategory}/edit', [GlobalKeywordCategoryController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalKeywordCategoryController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalKeywordCategory}', [GlobalKeywordCategoryController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalKeywordCategory}', [GlobalKeywordCategoryController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('places')->group(function () {
        Route::get('/', [PlaceController::class, 'index'])
            ->name('places')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [PlaceController::class, 'create'])
            ->name('places.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{place}/edit', [PlaceController::class, 'edit'])
            ->name('places.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [PlaceController::class, 'store'])
            ->name('places.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{place}', [PlaceController::class, 'update'])
            ->name('places.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{place}', [PlaceController::class, 'destroy'])
            ->name('places.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export', [PlaceController::class, 'export'])
            ->name('places.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [PlaceController::class, 'validation'])
            ->name('places.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('local-merge', [PlaceController::class, 'localMerge'])
            ->name('places.local-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-merge', [GlobalPlaceMergeController::class, 'index'])
            ->name('places.global-merge')
            ->middleware(['auth', 'can:manage-users']);
    });

    Route::prefix('global-places')->middleware(['auth'])->name('global.places.')->group(function () {
        Route::get('create', [GlobalPlaceController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{place}/edit', [GlobalPlaceController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalPlaceController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{place}', [GlobalPlaceController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{place}', [GlobalPlaceController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('identities')->group(function () {
        Route::get('/', [IdentityController::class, 'index'])
            ->name('identities')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [IdentityController::class, 'create'])
            ->name('identities.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{identity}/edit', [IdentityController::class, 'edit'])
            ->name('identities.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [IdentityController::class, 'store'])
            ->name('identities.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::put('{identity}', [IdentityController::class, 'update'])
            ->name('identities.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{identity}', [IdentityController::class, 'destroy'])
            ->name('identities.destroy')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('export', [IdentityController::class, 'export'])
            ->name('identities.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [IdentityController::class, 'validation'])
            ->name('identities.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('local-merge', [IdentityController::class, 'localMerge'])
            ->name('identities.local-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-merge', GlobalIdentityMergeController::class)
            ->name('identities.global-merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-strict-merge', [GlobalIdentityStrictMergeController::class, 'index'])
            ->name('identities.global-strict-merge')
            ->middleware(['auth', 'can:manage-users']);

        Route::get('global-strict-merge/preview', [GlobalIdentityStrictMergeController::class, 'preview'])
            ->name('identities.global-strict-merge.preview')
            ->middleware(['auth', 'can:manage-users']);

    });

    Route::prefix('global-identities')->middleware(['auth'])->name('global.identities.')->group(function () {
        Route::get('create', [GlobalIdentityController::class, 'create'])
            ->name('create')
            ->middleware('can:manage-users');

        Route::get('{globalIdentity}/edit', [GlobalIdentityController::class, 'edit'])
            ->name('edit')
            ->middleware('can:manage-users');

        Route::post('/', [GlobalIdentityController::class, 'store'])
            ->name('store')
            ->middleware('can:manage-users');

        Route::put('{globalIdentity}', [GlobalIdentityController::class, 'update'])
            ->name('update')
            ->middleware('can:manage-users');

        Route::delete('{globalIdentity}', [GlobalIdentityController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:manage-users');
    });

    Route::prefix('letters')->group(function () {
        Route::get('/merge', [MergeLetterController::class, 'mergeForm'])
            ->name('letters.merge.form')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/merge', [MergeLetterController::class, 'merge'])
            ->name('letters.merge')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('/', [LetterController::class, 'index'])
            ->name('letters')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('create', [LetterController::class, 'create'])
            ->name('letters.create')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{letter}/edit', [LetterController::class, 'edit'])
            ->name('letters.edit')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::post('/', [LetterController::class, 'store'])
            ->name('letters.store')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{letter}/show', [LetterController::class, 'show'])
            ->name('letters.show')
            ->middleware(['auth', 'can:view-metadata']);

        Route::put('{letter}', [LetterController::class, 'update'])
            ->name('letters.update')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::delete('{letter}', [LetterController::class, 'destroy'])
            ->name('letters.destroy')
            ->middleware(['auth', 'can:delete-metadata']);

        Route::get('export/palladio/character', [LetterController::class, 'exportPalladioCharacter'])
            ->name('letters.export.palladio.character')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('export', [LetterController::class, 'export'])
            ->name('letters.export')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('export/advanced', [LetterController::class, 'exportAdvanced'])
            ->name('letters.export.advanced')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('validation', [LetterController::class, 'validation'])
            ->name('letters.validation')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('{letter}/images', [LetterController::class, 'images'])
            ->name('letters.images')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('{letter}/text', [LetterController::class, 'text'])
            ->name('letters.text')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('preview', LetterPreviewController::class)
            ->name('letters.preview')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('{letter}/duplicate', [LetterController::class, 'duplicate'])
            ->name('letters.duplicate')
            ->middleware(['auth', 'can:manage-metadata']);
    });

    Route::prefix('compare-letters')->group(function () {
        Route::get('/', [LetterComparisonController::class, 'index'])
            ->name('compare-letters.index')
            ->middleware(['auth', 'can:view-metadata']);

        Route::post('search', [LetterComparisonController::class, 'search'])
            ->name('compare-letters.search')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('{comparison}/show', [LetterComparisonController::class, 'show'])
            ->name('compare-letters.show')
            ->middleware(['auth', 'can:view-metadata']);

        Route::post('ajax/compare', [AjaxLetterComparisonController::class, 'search'])
            ->name('compare-letters.ajax')
            ->middleware(['auth', 'can:view-metadata']);
    });

    Route::prefix('ajax')->group(function () {
        Route::get('keyword-category', [AjaxKeywordCategoryController::class, '__invoke'])
            ->name('ajax.keywords.category')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('professions', [AjaxProfessionController::class, '__invoke'])
            ->name('ajax.professions')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('profession-category', [AjaxProfessionCategoryController::class, '__invoke'])
            ->name('ajax.professions.category')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('religions', [AjaxReligionController::class, '__invoke'])
            ->name('ajax.religions')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-profession-category', [AjaxGlobalProfessionCategoryController::class, '__invoke'])
            ->name('ajax.global.professions.category')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('letter-filter-options', AjaxLetterFilterOptionsController::class)
            ->name('ajax.letter-filter-options')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('identity', [AjaxIdentityController::class, '__invoke'])
            ->name('ajax.identities')
            ->middleware(['auth', 'can:view-metadata']);

        Route::get('global-identity', [AjaxGlobalIdentityController::class, '__invoke'])
            ->name('ajax.global.identities')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('identity/similar', [SimilarNamesController::class, '__invoke'])
            ->name('ajax.identities.similar')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('place', [AjaxPlaceController::class, '__invoke'])
            ->name('ajax.places')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('places/similar', [SimilarPlacesController::class, '__invoke'])
            ->name('ajax.places.similar')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('keyword', [AjaxKeywordController::class, '__invoke'])
            ->name('ajax.keywords')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('global-keyword-category', [AjaxGlobalKeywordCategoryController::class, '__invoke'])
            ->name('ajax.global.keywords.category')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('locations/similar', [SimilarLocationsController::class, '__invoke'])
            ->name('ajax.locations.similar')
            ->middleware(['auth', 'can:manage-metadata']);

        Route::get('items/similar', [SimilarItemsController::class, '__invoke'])
            ->name('ajax.items.similar')
            ->middleware(['auth', 'can:manage-metadata']);
    });

    Route::get('nationalities/expansions', [NationalityController::class, 'expansions'])
        ->name('nationalities.expansions.index')->middleware(['auth', 'can:manage-metadata', 'can:manage-users']);
    Route::post('nationalities/expansions', [NationalityController::class, 'storeExpansion'])
        ->name('nationalities.expansions.store')->middleware(['auth', 'can:manage-metadata', 'can:manage-users']);
    Route::delete('nationalities/expansions/{source}/{target}', [NationalityController::class, 'destroyExpansion'])
        ->name('nationalities.expansions.destroy')->middleware(['auth', 'can:manage-metadata', 'can:manage-users']);

    Route::resource('nationalities', NationalityController::class)
        ->only(['index', 'store', 'update', 'destroy'])->middleware(['auth', 'can:manage-metadata', 'can:manage-users']);

    Route::prefix('religions')->middleware(['auth', 'can:manage-metadata'])->group(function () {
        Route::get('/', [ReligionAdminController::class, 'index'])
            ->name('religions.index')
            ->middleware('can:manage-users');

        // jsTree ajax
        Route::get('/tree', [ReligionTreeController::class, 'tree'])->middleware('can:manage-users');   // lazy-load
        Route::get('/tree-full', [ReligionTreeController::class, 'treeFull'])->middleware('can:manage-users');   // full tree
        Route::post('/', [ReligionTreeController::class, 'store'])->middleware('can:manage-users');   // create
        Route::patch('/{id}', [ReligionTreeController::class, 'update'])->middleware('can:manage-users');   // rename/toggle/sort
        // Route::post('/{id}/move', [ReligionTreeController::class, 'move'])->middleware('can:manage-users');   // move
        Route::delete('/{id}', [ReligionTreeController::class, 'destroy'])->middleware('can:manage-users');   // delete

        Route::get('/{id}/translations', [ReligionTranslationsController::class, 'show']);
        Route::patch('/{id}/translations', [ReligionTranslationsController::class, 'update']);

        // search for the identity form (async)
        Route::get('/search', [ReligionSearchController::class, 'search'])
            ->name('religions.search');
    });

    Route::prefix('dev')->group(function () {
        Route::get('optimize', [DevToolsController::class, 'cache'])
            ->middleware(['auth', 'can:debug']);

        Route::get('clear', [DevToolsController::class, 'clear'])
            ->middleware(['auth', 'can:debug']);

        Route::get('flush-index', [DevToolsController::class, 'flushSearchIndex'])
            ->middleware(['auth', 'can:debug']);

        Route::get('build-index', [DevToolsController::class, 'buildSearchIndex'])
            ->middleware(['auth', 'can:debug']);

        // Route::get('symlink', [DevToolsController::class, 'symlink'])
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('copy-local-identities-to-global', [DevToolsController::class, 'copyLocalIdentitiesToGlobal'])
        //     ->name('dev.copy-local-identities-to-global')
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('reset-local-identities-to-global', [DevToolsController::class, 'resetLocalIdentitiesToGlobal'])
        //     ->name('dev.reset-local-identities-to-global')
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('remove-undated-duplicate-global-identities', [DevToolsController::class, 'removeUndatedDuplicateGlobalIdentities'])
        //     ->name('dev.remove-undated-duplicate-global-identities')
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('remove-all-undated-global-identities', [DevToolsController::class, 'removeAllUndatedGlobalIdentities'])
        //     ->name('dev.remove-all-undated-global-identities')
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('strict-merge-global-identities-from-ods', [DevToolsController::class, 'strictMergeGlobalIdentitiesFromOds'])
        //     ->name('dev.strict-merge-global-identities-from-ods')
        //     ->middleware(['auth', 'can:debug']);

        // Route::get('export-global-identity-strict-merge-candidates', [DevToolsController::class, 'exportGlobalIdentityStrictMergeCandidates'])
        //     ->name('dev.export-global-identity-strict-merge-candidates')
        //     ->middleware(['auth', 'can:debug']);
    });

    Route::get('/storage/{tenantPrefix}/{path}', [LetterMediaController::class, 'show'])
        ->where('path', '.*')
        ->name('letter-media')
        ->middleware(PrivateMediaResponse::class);

    Route::get('/tenancy/assets/{path}', [LetterMediaController::class, 'asset'])
        ->where('path', '.*')
        ->name('stancl.tenancy.asset')
        ->middleware(PrivateMediaResponse::class);

    Route::get('/tenant-storage/{path}', [TenantStorageController::class, 'show'])
        ->where('path', '.*')
        ->name('tenant.storage')
        ->middleware([PrivateMediaResponse::class, 'auth']);

    Route::get('edit/{letter:uuid}', EditLinkController::class)
        ->name('edit-link')
        ->middleware(['auth']);

    Route::get('image/{letter:uuid}/{imageId}', ImageController::class)
        ->name('image')
        ->middleware(PrivateMediaResponse::class);

    Route::get('account', AccountController::class)
        ->name('account')
        ->middleware(['auth']);

    Route::get('/app', AppInfoController::class)
        ->name('app')
        ->middleware(['auth']);

    Route::post('/app/application-name', [AppInfoController::class, 'updateApplicationName'])
        ->name('app.application-name.update')
        ->middleware(['auth', 'can:manage-users']);

    Route::get('/data', [DataController::class, 'index'])
        ->name('data.index')
        ->middleware(['auth', 'can:manage-users']);

    Route::post('/data/metadata-digest', [DataController::class, 'storeDigest'])
        ->name('data.metadata-digest.store')
        ->middleware(['auth', 'can:manage-users', 'throttle:3,10']);

    Route::post('merge', MergeController::class)
        ->name('merge')
        ->middleware(['auth', 'can:manage-metadata']);

    Route::get('lang/{lang}', LanguageController::class)
        ->name('lang');

    Route::get('/serve-local-file/{path}', function ($path) {
            $path = urldecode($path);

            // Prevent directory traversal attacks
            if (strpos($path, '..') !== false || strpos($path, '/') === 0) {
                abort(403);
            }

            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk('local');

            if (!$disk->exists($path)) {
                abort(404);
            }

            $file = $disk->get($path);
            $type = $disk->mimeType($path);

            return response($file, 200)->header('Content-Type', $type);
        })->name('serve-local-file')->where('path', '.*');

    Route::get('/oai-pmh', [OAIPMHController::class, 'handle'])->name('oai-pmh');
});

require __DIR__ . '/auth.php';
