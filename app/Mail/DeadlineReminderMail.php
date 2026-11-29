<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** The email copy of a deadline alert, for users who switched on Email notifications. */
class DeadlineReminderMail extends Mailable
{
    public function __construct(
        public string $userName,
        public string $heading,
        public string $alertText,
        public string $taskTitle,
        public string $taskUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'EduTrack: '.$this->heading.' - '.$this->taskTitle);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.deadline-reminder');
    }
}
