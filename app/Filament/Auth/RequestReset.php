<?php
namespace App\Filament\Auth;

use Filament\Notifications\Notification;
use Filament\Pages\Auth\PasswordReset\RequestPasswordReset;

final class RequestReset extends RequestPasswordReset
{
    protected function getCredentialsFromFormData(array $data): array
    {
        return ['email' => $data['email'], 'is_admin' => true];
    }

    protected function getFailureNotification(string $status): ?Notification
    {
        return $this->getSentNotification($status);
    }

    protected function getSentNotification(string $status): ?Notification
    {
        return Notification::make()->title('Ако адресът е на администратор, проверете пощата си за линк за възстановяване.')->success();
    }
}
