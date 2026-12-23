<?php

namespace App\Support;

use App\Models\Donation;
use App\Models\Participant;
use App\Models\User;
use App\Notifications\FundraiserAlert;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Throwable;

class FundraiserAlerts
{
    public static function adminCreated(User $admin): void
    {
        self::send(new FundraiserAlert(
            'New fundraiser admin invited',
            ["{$admin->name} was invited as an administrator."],
            route('admin.staff.index'),
        ));
    }

    public static function adminActivated(User $admin): void
    {
        self::send(new FundraiserAlert(
            'Fundraiser admin registration completed',
            ["{$admin->name} set a password for their administrator account."],
            route('admin.staff.index'),
        ));
    }

    public static function dancerRegistered(Participant $dancer): void
    {
        $state = $dancer->status->value === 'approved' ? 'added by an admin and approved' : 'registered and is waiting for approval';
        self::send(new FundraiserAlert(
            'New dancer or team registered',
            ["{$dancer->display_name} (No. {$dancer->number}) was {$state}."],
            route('admin.dancers.show', $dancer),
        ));
    }

    public static function dancerApproved(Participant $dancer): void
    {
        self::send(new FundraiserAlert(
            'Dancer or team approved',
            ["{$dancer->display_name} (No. {$dancer->number}) was approved and is now public."],
            route('admin.dancers.show', $dancer),
        ));
    }

    public static function donation(Donation $donation, string $status): void
    {
        $name = $donation->participant->display_name;
        $amount = number_format($donation->amount_cents / 100, 2);
        self::send(new FundraiserAlert(
            "Donation {$status}: {$donation->reference}",
            ["Status: {$status}.", "Amount: USD {$amount}.", "Dancer or team: {$name}.", "Reference: {$donation->reference}."],
            route('admin.donations.index'),
        ));
    }

    private static function send(FundraiserAlert $alert): void
    {
        $email = config('fundraiser.notification_email');
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $dispatch = static function () use ($email, $alert): void {
            try {
                Notification::route('mail', $email)->notify($alert);
            } catch (Throwable $error) {
                report($error);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($dispatch);
        } else {
            $dispatch();
        }
    }
}
