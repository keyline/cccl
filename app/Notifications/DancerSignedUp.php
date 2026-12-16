<?php

namespace App\Notifications;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the dancer, right after signing up on the site. */
class DancerSignedUp extends Notification implements ShouldQueue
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
            ->subject(__('We got your registration'))
            ->greeting(__('Hello, :name', ['name' => $dancer->contactName()]))
            ->line(__('Thank you for signing up to dance for the children.'))
            ->line(__('Your dancer number is :number.', ['number' => $dancer->number]))
            ->line(__('Next, we will check your registration. Then we will email you a link to your own page.'))
            ->line(__('You do not need to do anything now.'));
    }
}
