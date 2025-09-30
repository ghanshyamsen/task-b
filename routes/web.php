<?php

use App\Http\Controllers\DiscountDemoController;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/', DiscountDemoController::class);
