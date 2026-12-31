<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactVerificationCode extends Notification
{
    public function __construct(#[\SensitiveParameter] public string $code) {}

    public function via(object $notifiable): array
    {
        return ["mail"];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Verify your AgroSphere email address")
            ->line("Your AgroSphere verification code is {$this->code}.")
            ->line("This code expires in 5 minutes. Do not share it with anyone.");
    }
}
