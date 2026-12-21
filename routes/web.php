<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/docs/{path?}', function (?string $path = null) {
    $relativePath = $path === null || $path === '' ? 'index.html' : $path;

    abort_if(str_contains($relativePath, '..'), 404);

    $fullPath = public_path('docs/'.$relativePath);

    abort_unless(is_file($fullPath), 404);

    $contentType = match (strtolower(pathinfo($fullPath, PATHINFO_EXTENSION))) {
        'html' => 'text/html; charset=UTF-8',
        'yaml', 'yml' => 'application/yaml',
        'json' => 'application/json',
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'png' => 'image/png',
        default => 'application/octet-stream',
    };

    return response(file_get_contents($fullPath), 200, [
        'Content-Type' => $contentType,
    ]);
})->where('path', '.*')->name('docs');
