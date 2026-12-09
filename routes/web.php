<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RegistryController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

// Staff Hub launch SSO (token-verified, reachable without a session)
Route::get('/sso/consume', [SsoController::class, 'consume'])->name('sso.consume');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'authenticate']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Main Project View
    Route::get('/', [ProjectController::class, 'index'])->name('project.index');
    Route::post('/project/update', [ProjectController::class, 'update'])->name('project.update');
    Route::get('/project/export', [ProjectController::class, 'exportJson'])->name('project.export');
    Route::post('/project/import', [ProjectController::class, 'importJson'])->name('project.import');
    Route::post('/project/template', [ProjectController::class, 'newFromTemplate'])->name('project.template');

    // Plans: switch tracked plan / create one from the shared registry
    Route::get('/plans/switch/{id}', [PlanController::class, 'switch'])->name('plans.switch');
    Route::get('/plans/create', [PlanController::class, 'create'])->name('plans.create');
    Route::post('/plans', [PlanController::class, 'store'])->name('plans.store');

    // Shared customer/project registry (ticketing database)
    Route::get('/customers', [RegistryController::class, 'customers'])->name('registry.customers');
    Route::post('/customers', [RegistryController::class, 'storeCustomer'])->name('registry.customers.store');
    Route::patch('/customers/{id}', [RegistryController::class, 'updateCustomer'])->name('registry.customers.update');
    Route::delete('/customers/{id}', [RegistryController::class, 'destroyCustomer'])->name('registry.customers.destroy');
    Route::get('/projects', [RegistryController::class, 'projects'])->name('registry.projects');
    Route::post('/projects', [RegistryController::class, 'storeProject'])->name('registry.projects.store');
    Route::patch('/projects/{id}', [RegistryController::class, 'updateProject'])->name('registry.projects.update');
    Route::delete('/projects/{id}', [RegistryController::class, 'destroyProject'])->name('registry.projects.destroy');

    // Tasks
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{id}/status', [TaskController::class, 'quickStatus'])->name('tasks.quickStatus');
    Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    // Setup
    Route::post('/setup/phases', [SetupController::class, 'addPhase'])->name('setup.phases.store');
    Route::delete('/setup/phases/{id}', [SetupController::class, 'deletePhase'])->name('setup.phases.destroy');
    Route::post('/setup/groups', [SetupController::class, 'addGroup'])->name('setup.groups.store');
    Route::delete('/setup/groups/{id}', [SetupController::class, 'deleteGroup'])->name('setup.groups.destroy');
    Route::post('/setup/users', [SetupController::class, 'addUser'])->name('setup.users.store');
    Route::delete('/setup/users/{id}', [SetupController::class, 'deleteUser'])->name('setup.users.destroy');

    // Comments
    Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');

    // Attachments
    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/attachments/{id}/download', [AttachmentController::class, 'download'])->name('attachments.download');
    Route::delete('/attachments/{id}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');
});
