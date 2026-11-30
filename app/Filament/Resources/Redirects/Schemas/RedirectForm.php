<?php

declare(strict_types=1);

namespace App\Filament\Resources\Redirects\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from_host')
                    ->label('Host asal')
                    ->required()
                    ->maxLength(80)
                    ->default(fn (): string => (string) config('tiara.domain')),
                TextInput::make('from_path')
                    ->label('Path asal')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Dinormalkan otomatis: huruf kecil, diawali & diakhiri "/" (BR-008).'),
                TextInput::make('to_url')
                    ->label('Tujuan')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Path internal (diawali "/") atau URL https dengan host di allowlist. Tidak boleh menuju path asal redirect lain (anti-rantai).'),
                Select::make('status_code')
                    ->label('Kode')
                    ->options([
                        301 => '301 — Permanen',
                        302 => '302 — Sementara',
                        410 => '410 — Dihapus (Gone)',
                    ])
                    ->default(301)
                    ->required()
                    ->native(false),
            ])
            ->columns(2);
    }
}
