<?php

namespace App\Custom\Channels;

use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Laravel\Firebase\Facades\Firebase;

class PushNotification
{
    public function send(mixed $notifiable, Notification $notification) : void
    {
        $token = $notifiable?->routeNotificationFor("push");
        if ($token === null) return;

        $notification = [
            "token"        => $token,
            "notification" => $notification->toPush($notifiable),
        ];

        $messenger = CloudMessage::fromArray($notification);
        Firebase::messaging()->send($messenger, app()->environment([ "local", "testing", "dusk" ]));
    }

    public static function subscribe($token) : void
    {
        Firebase::messaging()->subscribeToTopic(config("firebase.topic"), $token);
    }
}
