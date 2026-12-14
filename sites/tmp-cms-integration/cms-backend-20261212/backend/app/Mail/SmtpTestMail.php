<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
class SmtpTestMail extends Mailable
{
 public function build(): self
 {
  return $this->subject('[An Vinh] Kiểm tra cấu hình SMTP')->text('emails.smtp-test');
 }
}
