<?php

namespace App\Policies;

use App\Models\ChatThread;
use App\Models\User;

/** Thread Customer: Customer pemilik dan Admin, Designer hanya baca (D3). Thread tugas: Admin dan Designer tugas itu selama tugas terbuka (D11). */
class ChatThreadPolicy
{
    public function kirim(User $u, ChatThread $t): bool
    {
        $pemilik = $t->customerId ?? ($t->assignment?->terbuka() ? $t->assignment->designerId : null);

        return $u->isActive && $pemilik && ($u->role === 'admin' || $pemilik === $u->userId);
    }
}
