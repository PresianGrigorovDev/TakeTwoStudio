<?php

namespace App\Filament\Pages;

use App\Support\Seo\StageAudit;
use Filament\Pages\Page;

class SeoAiCenter extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';
    protected static ?string $title = 'SEO & AI Center';
    protected static ?string $slug = 'seo-ai-center';
    protected static string $view = 'filament.pages.seo-ai-center';

    public static function canAccess(): bool
    {
        return request()->getHost() === StageAudit::HOST && auth()->user()?->isAdmin() === true;
    }

    public string $message = '';

    private function audit(): StageAudit
    {
        abort_unless(static::canAccess(), 403);
        return new StageAudit(storage_path('app/private/seo-stage'));
    }

    public function scan(): void
    {
        abort_unless(static::canAccess(), 403);
        try {
            $this->message = $this->audit()->run()
                ? 'Проверката приключи.'
                : 'Тече проверка или са минали по-малко от 5 минути от последната.';
        } catch (\Throwable $e) {
            report($e);
            $this->message = 'Проверката прекъсна. Провери PHP cURL, DOM, SQLite и правата за запис.';
        }
    }

    protected function getViewData(): array
    {
        try {
            $history = $this->audit()->history();
        } catch (\Throwable $e) {
            report($e);
            return ['history' => [], 'failed' => true];
        }
        return ['history' => $history, 'failed' => false];
    }
}
