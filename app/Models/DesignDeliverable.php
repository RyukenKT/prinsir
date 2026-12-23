<?php

namespace App\Models;

class DesignDeliverable extends Dasar
{
    protected $table = 'design_deliverables';

    protected $primaryKey = 'deliverableId';

    protected $casts = ['versionNumber' => 'integer', 'uploadedAt' => 'immutable_datetime'];

    public function adminReview()
    {
        return $this->hasOne(AdminDesignReview::class, 'deliverableId');
    }

    public function customerReview()
    {
        return $this->hasOne(DesignReview::class, 'deliverableId');
    }
}
