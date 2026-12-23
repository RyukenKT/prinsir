<?php

namespace App\Policies;

use App\Models\ChatThread;
use App\Models\User;

/** Kanal internal (assignmentId) tertutup sampai fase 2 (D11). Designer tidak punya akses kirim (D3). */
class ChatThreadPolicy
{
    public function kirim(User $u, ChatThread $t): bool
    {
        return $u->isActive && $t->customerId && ($u->role === 'admin' || $t->customerId === $u->userId);
    }
}
