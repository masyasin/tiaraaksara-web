<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Pages;

use App\Domain\Content\Services\Announcements;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

final class ListAnnouncements extends ListRecords
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(fn (): string => 'Ada popup aktif bersamaan')
                ->warning()
                ->description(fn (): HtmlString => $this->clashText())
                ->visible(fn (): bool => $this->clashes() !== []),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * @return list<array{shown: string, hidden: list<string>, sites: list<string>}>
     */
    private function clashes(): array
    {
        $user = auth()->user();

        return $user instanceof User ? app(Announcements::class)->clashesToday($user) : [];
    }

    private function clashText(): HtmlString
    {
        $quote = static fn (string $title): string => '«'.$title.'»';

        return new HtmlString(implode('<br>', array_map(
            static fn (array $clash): string => e(
                'Di situs '.implode(', ', $clash['sites']).': '.(count($clash['hidden']) + 1).' popup aktif bersamaan, '
                .'yang muncul '.$quote($clash['shown']).'; tidak muncul '.implode(', ', array_map($quote, $clash['hidden'])).'.',
            ),
            $this->clashes(),
        )));
    }
}
