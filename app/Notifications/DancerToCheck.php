<?php

namespace App\Notifications;

use App\Enums\ParticipantStatus;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To staff, when there is a new dancer. */
class DancerToCheck extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Participant $dancer) {}

    /** @return list<string> */
    public function via(User $staff): array
    {
        return ['mail'];
    }

    public function toMail(User $staff): MailMessage
    {
        $details = ['name' => $this->dancer->display_name, 'number' => $this->dancer->number];
        $waiting = $this->dancer->status === ParticipantStatus::Waiting;

        return (new MailMessage)
            ->subject($waiting ? __('New dancer to check: :name', $details) : __('New dancer: :name', $details))
            ->greeting(__('Hello, :name', ['name' => $staff->name]))
            ->line($waiting
                ? __(':name (No. :number) signed up. Please check the name and the photo.', $details)
                : __(':name (No. :number) was added by an admin and is on the site.', $details))
            ->action($waiting ? __('Check this dancer') : __('See this dancer'), route('admin.dancers.show', $this->dancer));
    }
}
