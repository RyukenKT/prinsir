<?php

namespace App\Models;

class Notification extends Dasar
{
    protected $table = 'notifications';

    protected $primaryKey = 'notificationId';

    protected $casts = ['createdAt' => 'immutable_datetime', 'readAt' => 'immutable_datetime'];
}
