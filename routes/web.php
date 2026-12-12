<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/pit.php';

Route::get('/', function () {
    return view('welcome');
});
