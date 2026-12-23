<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/foo/1', '/foo/1/bar');

Route::get('/foo/1/bar', function (): string {
    return 'Redirect response';
});

Route::get('/foo/1', function (): string {
    return 'GET response';
});
