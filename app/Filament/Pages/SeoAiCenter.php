<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class SeoAiCenter extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass';
    protected static ?string $title = 'SEO & AI Center';
    protected static ?string $slug = 'seo-ai-center';
    protected static string $view = 'filament.pages.seo-ai-center';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }
}
