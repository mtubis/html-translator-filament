<?php

declare(strict_types=1);

namespace Workbench\App\Filament\Resources\Posts\Pages;

use Filament\Resources\Pages\EditRecord;
use HtmlTranslator\Filament\Actions\MarkTranslationReviewedAction;
use HtmlTranslator\Filament\Actions\TranslateRecordAction;
use Illuminate\Database\Eloquent\Model;
use Workbench\App\Filament\Resources\Posts\PostResource;
use Workbench\App\Models\Post;

/**
 * Edits one locale at a time, as lara-zeus/spatie-translatable pages do: the fields hold the texts of the active
 * locale, never the array of all locales, which Filament's text fields reject.
 */
final class EditPost extends EditRecord
{
    /**
     * The locale being edited, as on lara-zeus/spatie-translatable pages; the plugin's actions read it.
     */
    public ?string $activeLocale = null;

    protected static string $resource = PostResource::class;

    public function updatedActiveLocale(): void
    {
        $this->fillForm();
    }

    protected function getHeaderActions(): array
    {
        return [
            TranslateRecordAction::make()->relations(['comments']),
            MarkTranslationReviewedAction::make()->relations(['comments']),
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        if (! $record instanceof Post) {
            return $data;
        }

        foreach ($record->translatable as $attribute) {
            $data[$attribute] = $record->getTranslation($attribute, $this->editedLocale(), false);
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if ($record instanceof Post) {
            $record->setLocale($this->editedLocale());
        }

        return parent::handleRecordUpdate($record, $data);
    }

    private function editedLocale(): string
    {
        return $this->activeLocale ?? app()->getLocale();
    }
}
