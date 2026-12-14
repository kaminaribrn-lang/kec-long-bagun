<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PpidRequest extends Model
{
    protected $fillable = [
        'kode_permohonan',
        'nama_lengkap',
        'nik',
        'alamat',
        'pekerjaan',
        'email',
        'no_telepon',
        'rincian_informasi',
        'tujuan_penggunaan',
        'cara_mendapatkan',
        'cara_memperoleh',
        'status',
        'respon_admin',
        'catatan_admin',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'handled_at' => 'datetime',
    ];

    /** Pilihan formulir publik; kuncinya sama dengan filter di tabel admin. */
    public const CARA_MENDAPATKAN = [
        'Melihat/Membaca/Mendengarkan/Mencatat' => 'Melihat, membaca, mendengarkan, atau mencatat',
        'Mendapatkan salinan informasi (Hardcopy/Softcopy)' => 'Mendapatkan salinan (cetak atau berkas digital)',
    ];

    public const CARA_MEMPEROLEH = [
        'Mengambil Langsung' => 'Mengambil langsung di kantor camat',
        'Email' => 'Dikirim lewat email',
        'Kurir/Pos' => 'Dikirim lewat kurir atau pos',
    ];

    public static function buatKode(): string
    {
        do {
            $kode = 'PPID-' . now()->format('Y') . '-' . str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
        } while (self::where('kode_permohonan', $kode)->exists());

        return $kode;
    }

    /** Label status untuk pemohon; "menunggu" adalah nilai lama dari formulir sebelumnya. */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'diajukan', 'menunggu' => 'Diajukan, menunggu diperiksa',
            'diproses' => 'Sedang diproses',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            default => 'Tidak diketahui',
        };
    }

    public function handler()
    {
        return $this->belongsTo(\App\Models\User::class, 'handled_by');
    }
}
