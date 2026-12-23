<?php

namespace App\Models;

class DesignFile extends Dasar
{
    protected $table = 'design_files';

    protected $primaryKey = 'fileId';

    protected $casts = ['uploadedAt' => 'immutable_datetime', 'validatedAt' => 'immutable_datetime'];
}
