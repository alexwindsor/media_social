<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ShoutSavedNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toDatabase($notifiable): array
    {
        $username = auth()->user()->username;

        // check to see if the user preference is to show saves - if not then the owner of the shout is only notified that their shout was saved, but not by who
        $user_data = User::getUserFieldsByUsername($username, [
            'user_preferences.show_saves'
        ]);

        if ($user_data['show_saves']) {
            $this->data['sender_id'] = auth()->id();
            $this->data['sender_username'] = auth()->user()->username;
        }

        return $this->data;
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
