<?php

use Illuminate\Support\Facades\Route;

Route::get('/foo', function (): string {
    return 'Regular route';
});

Route::get('{slug}', function (): string {
    return 'Wildcard route';
});
