<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
| Rute situs publik. Routing per host (Route::domain berdasarkan
| config('tiara.domain')) dan /daftar ditambahkan pada T-005 dan T-027.
*/

Route::get('/', fn () => view('site'))->name('site.home');
