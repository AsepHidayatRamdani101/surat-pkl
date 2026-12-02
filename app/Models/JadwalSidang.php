<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JadwalSidang extends Model
{
    use HasFactory;

    public const DURASI_SIDANG_MENIT = 20;

    public const ISTIRAHAT_SIDANG_MENIT = 30;

    protected $table = 'jadwal_sidangs';

    protected $fillable = [
        'siswa_id',
        'pkl_period_id',
        'pembimbing_id',
        'ruangan_sidang_id',
        'jenis',
        'terkunci',
        'jeda_menit',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'catatan',
        'status',
        'active_slot_key',
        'dibatalkan_at',
        'dibatalkan_oleh',
        'alasan_pembatalan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'terkunci' => 'boolean',
        'jeda_menit' => 'integer',
        'dibatalkan_at' => 'datetime',
    ];

    public function isDibatalkan(): bool
    {
        return $this->status === 'dibatalkan';
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function pembimbing()
    {
        return $this->belongsTo(Pembimbing::class, 'pembimbing_id');
    }

    public function ruangan()
    {
        return $this->belongsTo(RuanganSidang::class, 'ruangan_sidang_id');
    }

    public function period()
    {
        return $this->belongsTo(PklPeriod::class, 'pkl_period_id');
    }

    public function result()
    {
        return $this->hasOne(SidangResult::class, 'jadwal_sidang_id');
    }

    public function auditLogs()
    {
        return $this->hasMany(SidangAuditLog::class, 'jadwal_sidang_id');
    }
}
