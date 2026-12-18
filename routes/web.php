<?php

use App\Http\Controllers\InspectionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/inspect', [InspectionController::class, 'store'])->name('inspection.store');
