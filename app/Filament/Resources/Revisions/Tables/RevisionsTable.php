<?php

declare(strict_types=1);

namespace App\Filament\Resources\Revisions\Tables;

use App\Domain\Content\Enums\RevisionAction;
use App\Domain\Content\Enums\RevisionStatus;
use App\Filament\Resources\Revisions\RevisionResource;
use App\Filament\Support\UnitScopeOptions;
use Filament\Actions\ViewAction;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class RevisionsTable
{
    /**
     * Label jenis konten (04 §5.2 komentar `revisable_type`) untuk kolom
     * & filter "tipe".
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            'unit' => 'Unit',
            'unit_program' => 'Program unit',
            'content_block' => 'Blok portal',
            'faq' => 'FAQ',
            'facility' => 'Fasilitas',
            'testimonial' => 'Testimoni',
            'post' => 'Berita',
            'page' => 'Halaman',
            'album' => 'Galeri',
            'staff' => 'Guru & staf',
            'achievement' => 'Prestasi',
            'event' => 'Agenda',
            'download' => 'Unduhan',
            'announcement' => 'Pengumuman',
        ];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('revisable_type')
                    ->label('Tipe')
                    ->formatStateUsing(fn (string $state): string => self::typeLabels()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('action')
                    ->label('Aksi')
                    ->formatStateUsing(fn (RevisionAction $state): string => $state->label()),
                TextColumn::make('submitter.name')
                    ->label('Pengaju')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('unit.short_name')
                    ->label('Unit')
                    ->badge()
                    ->placeholder('Yayasan'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (RevisionStatus $state): string => $state->label())
                    ->color(fn (RevisionStatus $state): string => match ($state) {
                        RevisionStatus::Approved => 'success',
                        RevisionStatus::Rejected => 'danger',
                        RevisionStatus::Submitted => 'warning',
                        RevisionStatus::Superseded => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->options(UnitScopeOptions::labels()),
                SelectFilter::make('revisable_type')
                    ->label('Tipe')
                    ->options(self::typeLabels()),
                SelectFilter::make('submitted_by')
                    ->label('Pengaju')
                    ->relationship('submitter', 'name'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Tinjau'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentCheck)
            ->emptyStateHeading('Tidak ada revisi')
            ->emptyStateDescription('Revisi yang diajukan untuk ditinjau akan muncul di sini.');
    }

    /**
     * Tab 05 §2: Menunggu · Disetujui · Ditolak.
     *
     * @return array<string, Tab>
     */
    public static function tabs(): array
    {
        return [
            'menunggu' => Tab::make('Menunggu')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RevisionStatus::Submitted->value))
                ->badge(fn (): int => RevisionResource::getEloquentQuery()->where('status', RevisionStatus::Submitted->value)->count()),
            'disetujui' => Tab::make('Disetujui')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RevisionStatus::Approved->value)),
            'ditolak' => Tab::make('Ditolak')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', RevisionStatus::Rejected->value)),
        ];
    }
}
