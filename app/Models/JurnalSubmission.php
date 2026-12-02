<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalSubmission extends Model
{
    protected $fillable = [
        'pkl_period_id', 'siswa_id', 'bulan', 'tahun', 'data',
        'status', 'dikirim_at', 'disetujui_at', 'disetujui_oleh', 'catatan_guru',
    ];

    protected $casts = [
        'data' => 'array',
        'bulan' => 'integer',
        'tahun' => 'integer',
        'dikirim_at' => 'datetime',
        'disetujui_at' => 'datetime',
    ];

    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function approvedBy() { return $this->belongsTo(User::class, 'disetujui_oleh'); }
}
