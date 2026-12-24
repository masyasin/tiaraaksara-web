<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Tables;

use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Services\PageCache;
use App\Filament\Resources\Faqs\Schemas\FaqForm;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class FaqsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            // Urut-tarik memakai query massal tanpa event model (BR-010).
            ->afterReordering(fn () => app(PageCache::class)->bump())
            ->columns([
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('question')
                    ->label('Pertanyaan')
                    ->searchable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('unit.short_name')
                    ->label('Unit')
                    ->placeholder('Umum')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PublishStatus $state): string => $state->label())
                    ->color(fn (PublishStatus $state): string => $state === PublishStatus::Published ? 'success' : 'gray'),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('unit_id')
                    ->label('Unit')
                    ->options(self::unitFilterOptions()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(FaqForm::statusOptions()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Faq $record): bool => self::can('update', $record)),
            ])
            ->emptyStateIcon(Heroicon::OutlinedQuestionMarkCircle)
            ->emptyStateHeading('Belum ada tanya jawab')
            ->emptyStateDescription('Pertanyaan yang ditambahkan akan tampil sesuai urutan dan status terbitnya.');
    }

    /**
     * @return array<int|string, string>
     */
    private static function unitFilterOptions(): array
    {
        $options = UnitScopeOptions::labels();

        if (FaqForm::isFoundationEditor()) {
            $options = ['' => 'Umum'] + $options;
        }

        return $options;
    }

    private static function can(string $ability, Faq $record): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can($ability, $record);
    }
}
