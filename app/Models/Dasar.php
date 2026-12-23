<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Kunci string dan kolom waktu camelCase sesuai printsir_v2.sql. ULID menjaga urutan baris pada detik yang sama. */
abstract class Dasar extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->{$m->getKeyName()} ??= (string) Str::ulid());
    }
}
