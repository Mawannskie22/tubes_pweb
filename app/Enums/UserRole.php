<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Asprak = 'asprak';
    case Praktikan = 'praktikan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Dosen Koordinator',
            self::Admin => 'Administrator',
            self::Asprak => 'Asisten praktikum',
            self::Praktikan => 'Praktikan',
        };
    }

    /**
     * [FITUR: LOGIN] Petakan empat peran ke rute beranda setelah autentikasi berhasil.
     */
    public function dashboardUrl(): string
    {
        return match ($this) {
            self::SuperAdmin => route('superadmin.dashboard.index'),
            self::Admin => route('admin.dashboard.index'),
            self::Asprak, self::Praktikan => route('lms.screen', ['role' => $this->value, 'page' => 'dashboard']),
        };
    }
}
