<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NilaiSidang extends Model
{
    use HasFactory;

    protected $table = 'nilai_sidangs';

    protected $fillable = [
        'siswa_id',
        'pkl_period_id',
        'jadwal_sidang_id',
        'kriteria_sidang_id',
        'nama_kriteria_snapshot',
        'bobot_snapshot',
        'pembimbing_id',
        'nilai',
        'catatan',
        'status',
        'difinalisasi_at',
        'difinalisasi_oleh',
    ];

    protected $casts = [
        'bobot_snapshot' => 'integer',
        'nilai' => 'float',
        'difinalisasi_at' => 'datetime',
    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function kriteria()
    {
        return $this->belongsTo(KriteriaSidang::class, 'kriteria_sidang_id');
    }

    public function pembimbing()
    {
        return $this->belongsTo(Pembimbing::class, 'pembimbing_id');
    }

    public function period()
    {
        return $this->belongsTo(PklPeriod::class, 'pkl_period_id');
    }

    public function jadwal()
    {
        return $this->belongsTo(JadwalSidang::class, 'jadwal_sidang_id');
    }

    public function finalizedBy()
    {
        return $this->belongsTo(User::class, 'difinalisasi_oleh');
    }
}
