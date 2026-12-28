<?php

namespace App\Custom\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use App\Custom\SMS;
use App\Custom\Termii;

class WhatsappNotification {
    public function send(mixed $notifiable, Notification $notification) : void
    {
        // @php-ignore
        Termii::send($notifiable->phone, $notification->toSMS($notifiable), 'whatsapp', app()->environment("local"));
    }
}