<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/visitor/web.php';
require __DIR__.'/admin/web.php';

Route::get('/', function () {
    return redirect()->route('login');
});