<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

it('tidak menulis ke disk publik milik aplikasi', function (): void {
    expect(str_replace('\\', '/', Storage::disk('public')->path('x')))
        ->not->toStartWith(str_replace('\\', '/', storage_path('app/public')));
});
