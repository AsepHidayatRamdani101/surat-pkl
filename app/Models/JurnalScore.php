<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JurnalScore extends Model
{
    use HasFactory;

    protected $fillable = ['pkl_period_id', 'siswa_id', 'pembimbing_id', 'bulan', 'tahun', 'nilai', 'catatan', 'status', 'diinput_oleh', 'diubah_oleh', 'difinalisasi_at', 'difinalisasi_oleh'];
    protected $casts = ['bulan' => 'integer', 'tahun' => 'integer', 'nilai' => 'float', 'difinalisasi_at' => 'datetime'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function pembimbing() { return $this->belongsTo(Pembimbing::class); }
    public function finalizedBy() { return $this->belongsTo(User::class, 'difinalisasi_oleh'); }
    public function inputBy() { return $this->belongsTo(User::class, 'diinput_oleh'); }
    public function changedBy() { return $this->belongsTo(User::class, 'diubah_oleh'); }
    public function audits() { return $this->hasMany(JurnalScoreAudit::class, 'jurnal_score_id'); }
}
