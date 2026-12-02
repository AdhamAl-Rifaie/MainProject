<?php

namespace App\Domain\Pharmacies\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JoinPharmacyTeam extends Notification
{
    public function __construct(public string $link, private string $pharmacyName) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('دعوة للانضمام إلى فريق الصيدلية')
            ->line('تمت دعوتك للانضمام إلى فريق '.$this->pharmacyName.'.')
            ->action('قبول الدعوة', $this->link)
            ->line('تنتهي صلاحية الدعوة بعد ٤٨ ساعة.');
    }
}
