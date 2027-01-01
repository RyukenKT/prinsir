<?php

namespace App\Models;

class ChatThread extends Dasar
{
    protected $table = 'chat_threads';

    protected $primaryKey = 'threadId';

    public function customer()
    {
        return $this->belongsTo(User::class, 'customerId');
    }

    public function assignment()
    {
        return $this->belongsTo(DesignerAssignment::class, 'assignmentId');
    }

    public function messages()
    {
        return $this->hasMany(ChatMessage::class, 'threadId');
    }
}
