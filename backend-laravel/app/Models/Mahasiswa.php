<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nim',
        'nama',
        'email',
        'no_hp',
        'fakultas',
        'program_studi',
        'ipk',
        'judul_skripsi',
        'status_kelulusan',
        'tahun_masuk',
        'tahun_lulus',
    ];

    protected $casts = [
        'ipk' => 'float',
    ];

    protected function nama(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : mb_strtoupper((string) $value, 'UTF-8'),
            set: fn ($value) => $value === null ? null : mb_strtoupper(trim((string) $value), 'UTF-8'),
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pendaftaran()
    {
        return $this->hasMany(PendaftaranWisuda::class, 'mahasiswa_id');
    }
}
