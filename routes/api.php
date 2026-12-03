<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\StudentController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::middleware('can:access-students')
        ->apiResource('students', StudentController::class)
        ->names([
            'index' => 'api.students.index',
            'store' => 'api.students.store',
            'show' => 'api.students.show',
            'update' => 'api.students.update',
            'destroy' => 'api.students.destroy',
        ]);

    Route::apiResource('courses', CourseController::class)->names([
        'index' => 'api.courses.index',
        'store' => 'api.courses.store',
        'show' => 'api.courses.show',
        'update' => 'api.courses.update',
        'destroy' => 'api.courses.destroy',
    ]);
});
