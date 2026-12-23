<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BuatAdmin extends Command
{
    protected $signature = 'printsir:admin';

    protected $description = 'Menambah akun Admin langsung ke database';

    public function handle(): int
    {
        $d = ['name' => trim((string) $this->ask('Nama lengkap')), 'email' => mb_strtolower(trim((string) $this->ask('Email'))), 'password' => (string) $this->secret('Password (minimal 8 karakter, tidak tampil saat diketik)')];
        $d['password_confirmation'] = (string) $this->secret('Ulangi password');
        $v = Validator::make($d, ['name' => 'required|string|max:100', 'email' => 'required|email|max:100|unique:users,email', 'password' => 'required|string|min:8|max:72|confirmed']);
        if ($v->fails()) {
            $this->error(implode("\n", $v->errors()->all()));

            return self::FAILURE;
        }
        User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'admin', 'isActive' => true]);
        $this->info("Akun Admin {$d['email']} tersimpan. Masuk lewat /masuk.");

        return self::SUCCESS;
    }
}
