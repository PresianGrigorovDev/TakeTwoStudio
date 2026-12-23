<?php
namespace App\Filament\Auth;

use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile;

final class Profile extends EditProfile
{
    public static function getLabel(): string
    {
        return 'Настройки на профила';
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            $this->getNameFormComponent()->label('Име'),
            $this->getEmailFormComponent()->label('Имейл за вход')->disabled()->dehydrated(false),
        ]);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return ['name' => $data['name']];
    }
}
