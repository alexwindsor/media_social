<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FollowNotification extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct()
    {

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
            'user_preferences.show_following'
        ]);

        if ($user_data['show_following']) {
            return [
                'sender_id' => auth()->id(),
                'sender_username' => $username
            ];
        }
        return [];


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
