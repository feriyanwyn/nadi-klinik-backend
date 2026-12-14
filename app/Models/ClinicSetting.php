<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicSetting extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'email', 'receipt_footer'];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'name' => 'Klinik Nadi Sehat & Estetika',
            'address' => 'Jl. Kesehatan No. 88, Jakarta',
            'phone' => '(021) 555-0188',
            'email' => 'info@nadiklinik.id',
            'receipt_footer' => 'Terima kasih atas kunjungan Anda. Semoga lekas sembuh.',
        ]);
    }
}
