<?php

namespace App\Notifications;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the dancer, when their page is on the site. */
class DancerIsLive extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(Participant $dancer): array
    {
        return ['mail'];
    }

    public function toMail(Participant $dancer): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your page is ready'))
            ->greeting(__('Hello, :name', ['name' => $dancer->contactName()]))
            ->line(__('Good news! :name is now on the site. Your dancer number is :number.', ['name' => $dancer->display_name, 'number' => $dancer->number]))
            ->line(__('Open your page and share the link with your family and friends.'))
            ->action(__('See my page'), $dancer->publicUrl());
    }
}
