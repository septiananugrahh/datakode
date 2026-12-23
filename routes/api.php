<?php

use App\Http\Controllers\Api\CodeController;
use Illuminate\Support\Facades\Route;

Route::get('/codes', CodeController::class);
