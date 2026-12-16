<?php

namespace App\Notifications;

use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the dancer, when staff decline. The staff note is private and is not included. */
class DancerDeclined extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return list<string> */
    public function via(Participant $dancer): array
    {
        return ['mail'];
    }

    public function toMail(Participant $dancer): MailMessage
    {
        $campaign = $dancer->campaign;
        $contact = array_filter([$campaign->contact_email, $campaign->contact_phone]);

        return (new MailMessage)
            ->subject(__('About your registration'))
            ->greeting(__('Hello, :name', ['name' => $dancer->contactName()]))
            ->line(__('Thank you for signing up. We could not add your registration to the site.'))
            ->line($contact
                ? __('If you have a question, please contact us: :contact', ['contact' => implode(' · ', $contact)])
                : __('If you have a question, please contact us.'));
    }
}
