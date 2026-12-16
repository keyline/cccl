<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SetPasswordLink extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] private readonly string $token) {}

    public static function url(User $user, #[\SensitiveParameter] string $token): string
    {
        return route('admin.password.set', ['token' => $token, 'email' => $user->email]);
    }

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Set your password'))
            ->greeting(__('Hello, :name', ['name' => $notifiable->name]))
            ->line(__('You can now help run the dance fundraiser website.'))
            ->line(__('Press the button to choose your password.'))
            ->action(__('Set my password'), self::url($notifiable, $this->token))
            ->line(__('This link works for 7 days.'));
    }
}
