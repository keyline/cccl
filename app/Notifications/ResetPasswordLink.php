<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordLink extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] private readonly string $token) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Choose a new password'))
            ->greeting(__('Hello, :name', ['name' => $notifiable->name]))
            ->line(__('You asked for a new password. Press the button to choose one.'))
            ->action(__('Choose a new password'), route('admin.password.reset', [
                'token' => $this->token, 'email' => $notifiable->email,
            ]))
            ->line(__('This link works for 1 hour.'))
            ->line(__('If you did not ask for this, you do not need to do anything.'));
    }
}
