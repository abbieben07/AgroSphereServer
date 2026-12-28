<?php

namespace App\Custom\Channels;

use App\Custom\Termii;
use Illuminate\Notifications\Notification;

class SMSNotification
{
    public function send(mixed $notifiable, Notification $notification) : void
    {
        $data = $notification->toSMS($notifiable);
        // @php-ignore
        Termii::sendSMS($data["phone"], $data["message"], $data["channel"], app()->environment([ "local", "development" ]));

        //SMS::send($notifiable->phone, $notification->toSMS($notifiable), 1, app()->environment([ "local", "development" ]));
    }
}
