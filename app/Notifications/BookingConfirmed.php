<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking;

        return (new MailMessage)
            ->subject('Your CineWorld booking is confirmed')
            ->greeting('Your movie ticket is ready!')
            ->line('Movie: ' . $booking->showtime->movie->title)
            ->line('Showtime: ' . $booking->showtime->starts_at->format('D, M j, Y · g:i A'))
            ->line('Hall: ' . $booking->showtime->hall->name)
            ->line('Seats: ' . $booking->seats->pluck('seat')->sort()->implode(', '))
            ->line('Booking reference: ' . $booking->reference)
            ->line('Amount paid (demo): $' . number_format((float) $booking->total_price, 2))
            ->line('This is a demo payment confirmation; no real money was charged.')
            ->action('View your ticket', route('bookings.show', $booking));
    }
}
