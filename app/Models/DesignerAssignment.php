<?php

namespace App\Models;

class DesignerAssignment extends Dasar
{
    protected $table = 'designer_assignments';

    protected $primaryKey = 'assignmentId';

    public function designer()
    {
        return $this->belongsTo(User::class, 'designerId');
    }
}
