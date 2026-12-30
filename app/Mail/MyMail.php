<?php

namespace App\Mail;

use App\Libraries\General;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MyMail extends Mailable
{
    use Queueable, SerializesModels;

    var $fromEmail = null;
    var $subject = null;
    var $company = null;
    var $message = null;
    var $attachedFiles = null;
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($from, $company, $subject, $message, $attachments = [])
    {
        $this->fromEmail = $from;
        $this->subject = $subject;
        $this->company = $company;
        $this->message = $message;
        $this->attachedFiles = $attachments;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {

        $view = $this->subject($this->subject)
            ->from($this->fromEmail, $this->company);

        if($this->attachedFiles)
        {
            foreach($this->attachedFiles as $file)
            {
                if( $path = General::attachmentPath($file) )
                {
                    $view->attach($path);
                }
            }
        }
        
        return $view->view('mail')->with(['content' => $this->message]);
    }
}
