<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ConflictController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\FactController;
use App\Http\Controllers\PublishController;
use App\Http\Controllers\SourceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SupperSite AI
|--------------------------------------------------------------------------
*/

// Public Landing Page
Route::get('/', function () {
    return view('welcome');
})->name('home');

// Public Published Website route (Immutable snapshot)
Route::get('/sites/{slug}', [PublishController::class, 'showPublicSite'])->name('sites.show');

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated Business Owner Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [BusinessController::class, 'index'])->name('dashboard');

    // Business Management
    Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
    Route::get('/businesses/{business}/sources', [BusinessController::class, 'show'])->name('sources.index');
    Route::delete('/businesses/{business}', [BusinessController::class, 'destroy'])->name('businesses.destroy');

    // Source Ingestion
    Route::post('/businesses/{business}/sources/tavily', [SourceController::class, 'searchTavily'])->name('sources.tavily');
    Route::post('/businesses/{business}/sources/url', [SourceController::class, 'storeUrl'])->name('sources.url');
    Route::post('/businesses/{business}/sources/upload', [SourceController::class, 'uploadFile'])->name('sources.upload');
    Route::post('/sources/{source}/toggle', [SourceController::class, 'toggleSelection'])->name('sources.toggle');
    Route::delete('/sources/{source}', [SourceController::class, 'destroy'])->name('sources.destroy');

    // Fact Verification & Review
    Route::get('/businesses/{business}/facts', [FactController::class, 'index'])->name('facts.index');
    Route::post('/businesses/{business}/facts/extract', [FactController::class, 'extractAll'])->name('facts.extract');
    Route::post('/businesses/{business}/facts/manual', [FactController::class, 'storeManual'])->name('facts.manual');
    Route::post('/facts/{fact}/confirm', [FactController::class, 'confirm'])->name('facts.confirm');
    Route::post('/facts/{fact}/reject', [FactController::class, 'reject'])->name('facts.reject');

    // Conflict Resolution Center
    Route::get('/businesses/{business}/conflicts', [ConflictController::class, 'index'])->name('conflicts.index');
    Route::post('/conflicts/{conflict}/resolve-candidate', [ConflictController::class, 'resolveCandidate'])->name('conflicts.resolveCandidate');
    Route::post('/conflicts/{conflict}/resolve-override', [ConflictController::class, 'resolveOverride'])->name('conflicts.resolveOverride');

    // Website Draft & Section Editor
    Route::get('/businesses/{business}/editor', [EditorController::class, 'index'])->name('editor.index');
    Route::post('/businesses/{business}/editor/generate', [EditorController::class, 'generate'])->name('editor.generate');
    Route::post('/businesses/{business}/editor/theme', [EditorController::class, 'updateTheme'])->name('editor.theme');
    Route::post('/businesses/{business}/editor/hero-background', [EditorController::class, 'updateHeroBackground'])->name('editor.heroBackground');
    Route::post('/businesses/{business}/editor/dish-photo', [EditorController::class, 'updateDishPhoto'])->name('editor.dishPhoto');
    Route::post('/businesses/{business}/editor/dish-photos/auto', [EditorController::class, 'autoAssignDishPhotos'])->name('editor.autoAssignDishPhotos');
    Route::post('/businesses/{business}/editor/gallery/add', [EditorController::class, 'addGalleryPhoto'])->name('editor.galleryAdd');
    Route::post('/businesses/{business}/editor/gallery/delete', [EditorController::class, 'deleteGalleryPhoto'])->name('editor.galleryDelete');
    Route::post('/businesses/{business}/editor/gallery/update', [EditorController::class, 'updateGalleryPhoto'])->name('editor.galleryUpdate');
    Route::post('/businesses/{business}/editor/section/{key}', [EditorController::class, 'updateSection'])->name('editor.updateSection');
    Route::post('/businesses/{business}/editor/regenerate/{key}', [EditorController::class, 'regenerateSection'])->name('editor.regenerateSection');
    Route::get('/businesses/{business}/preview', [EditorController::class, 'preview'])->name('editor.preview');

    // Publication & Public URL Management
    Route::post('/businesses/{business}/publish', [PublishController::class, 'publish'])->name('publish');
    Route::post('/businesses/{business}/unpublish', [PublishController::class, 'unpublish'])->name('unpublish');
    Route::post('/businesses/{business}/slug', [PublishController::class, 'updateSlug'])->name('businesses.updateSlug');
    Route::get('/businesses/{business}/export', [PublishController::class, 'export'])->name('businesses.export');
});
