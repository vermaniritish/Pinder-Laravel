<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatbotVerification extends Model
{
    protected $table = 'chatbot_verifications';
    public $timestamps = false;
    protected $guarded = [];
    protected $dates = ['expires_at', 'used_at', 'created_at'];
}
