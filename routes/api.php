<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SuggestionController;

Route::post('/suggestions', [SuggestionController::class, 'store']);
