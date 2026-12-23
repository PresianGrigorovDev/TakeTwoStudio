<?php
namespace App\Filament\Auth;

use Filament\Forms\Components\{FileUpload, TextInput, Toggle};
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile;
use Illuminate\Support\Facades\{Hash, Password, RateLimiter};
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

final class Profile extends EditProfile
{
    public static function getLabel(): string
    {
        return 'Настройки на профила';
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            FileUpload::make('photo')->label('Нова профилна снимка')->image()->avatar()
                ->acceptedFileTypes(['image/jpeg','image/png','image/webp'])
                ->maxSize(4096)->storeFiles(false)->helperText('JPG, PNG или WebP до 4 MB. Снимката се изрязва в квадрат.'),
            Toggle::make('removePhoto')->label('Премахни сегашната снимка'),
            $this->getNameFormComponent()->label('Име'),
            $this->getEmailFormComponent()->label('Имейл за вход')->helperText('На този адрес ще получаваш и линкове за възстановяване.'),
            TextInput::make('currentPassword')->label('Текуща парола')->password()->revealable()
                ->autocomplete('current-password')->dehydrated(false)
                ->helperText('Необходима е само при смяна на имейл или парола.'),
            TextInput::make('password')->label('Нова парола')->password()->revealable()
                ->autocomplete('new-password')->minLength(12)->maxLength(72)->same('passwordConfirmation')
                ->helperText('Поне 12 знака. Остави празно, ако запазваш паролата.'),
            TextInput::make('passwordConfirmation')->label('Повтори новата парола')->password()
                ->revealable()->autocomplete('new-password')->dehydrated(false),
        ]);
    }

    public function save(): void
    {
        try {
            parent::save();
        } finally {
            foreach (['currentPassword','password','passwordConfirmation'] as $key) $this->data[$key] = null;
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = $this->getUser();
        $changes = ['name'=>$data['name']];
        $emailChanged = $data['email'] !== $user->email;
        if ($emailChanged || filled($data['password'] ?? null)) {
            $key = 'profile-change:'.$user->getKey();
            if (RateLimiter::tooManyAttempts($key, 5)) {
                throw ValidationException::withMessages(['data.currentPassword'=>'Опитай отново след няколко минути.']);
            }
            if (!Hash::check((string)($this->data['currentPassword'] ?? ''), $user->getAuthPassword())) {
                RateLimiter::hit($key, 300);
                throw ValidationException::withMessages(['data.currentPassword'=>'Въведи правилната текуща парола.']);
            }
            RateLimiter::clear($key);
            Password::broker()->deleteToken($user);
            $user->setRememberToken(\Illuminate\Support\Str::random(60));
            if ($emailChanged) {
                $changes['email'] = $data['email'];
                $user->email_verified_at = null;
                $next = clone $user;
                $next->email = $data['email'];
                Password::broker()->deleteToken($next);
            }
            if (filled($data['password'] ?? null)) $changes['password'] = Hash::make($data['password']);
        }
        if ($photo = $data['photo'] ?? null) {
            if (!$photo instanceof TemporaryUploadedFile) $this->badPhoto();
            $size = @getimagesize($photo->getRealPath());
            if (!$size || $size[0]*$size[1] > 16000000 || !in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) $this->badPhoto();
            $src = @imagecreatefromstring($photo->get());
            if (!$src) $this->badPhoto();
            $side = min(imagesx($src),imagesy($src));
            $dest = imagecreatetruecolor(256,256);
            imagefill($dest,0,0,imagecolorallocate($dest,255,255,255));
            imagecopyresampled($dest,$src,0,0,intdiv(imagesx($src)-$side,2),intdiv(imagesy($src)-$side,2),256,256,$side,$side);
            ob_start();
            imagejpeg($dest,null,88);
            $jpg = ob_get_clean();
            if (!$jpg) $this->badPhoto();
            \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($user->avatarPath()),0700);
            \Illuminate\Support\Facades\File::replace($user->avatarPath(),$jpg,0600);
        } elseif ($data['removePhoto'] ?? false) {
            if (is_file($user->avatarPath())) unlink($user->avatarPath());
        }
        return $changes;
    }

    private function badPhoto(): never
    {
        throw ValidationException::withMessages(['data.photo'=>'Избери валидна снимка до 16 мегапиксела.']);
    }

    protected function getRedirectUrl(): ?string
    {
        return filament()->getProfileUrl();
    }
}
