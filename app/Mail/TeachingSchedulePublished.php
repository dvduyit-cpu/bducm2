<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class TeachingSchedulePublished extends Mailable
{
    public function __construct(public string $pdfBytes, public string $pdfFilename, public string $periodLabel) {}

    public function build(): static
    {
        return $this->subject('Teaching Schedule ('.$this->periodLabel.')')
            ->replyTo('ngoctran.cm@bdu.edu.vn', 'Lê Ngọc Trân')
            ->view('emails.teaching-schedule')
            ->attachData($this->pdfBytes, $this->pdfFilename, ['mime' => 'application/pdf']);
    }
}
