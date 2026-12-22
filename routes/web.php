<?php

use App\Http\Controllers\BranchController;
use App\Http\Middleware\LocalOnly;
use Illuminate\Support\Facades\Route;

Route::middleware(LocalOnly::class)->group(function () {
    Route::inertia('/', 'Dashboard')->name('home');
    Route::get('/api/{operation}', BranchController::class)->whereIn('operation', [
        'packages', 'connect', 'dashboard', 'queue', 'session', 'branches', 'commits', 'runs', 'prs', 'issues', 'pr', 'issue', 'comments', 'checks', 'files', 'contents',
    ]);
    Route::post('/api/{operation}', BranchController::class)->whereIn('operation', [
        'links', 'preference', 'new-repo', 'new-issue', 'new-pr', 'comment', 'close', 'reopen', 'approve', 'merge', 'rerun',
    ]);
});
