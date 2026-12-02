<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SidangResult extends Model
{
    use HasFactory;

    protected $fillable = ['pkl_period_id', 'jadwal_sidang_id', 'siswa_id', 'grading_configuration_id', 'rata_rata_jurnal', 'nilai_sidang', 'bobot_jurnal', 'bobot_sidang', 'nilai_akhir', 'status', 'snapshot', 'difinalisasi_at', 'difinalisasi_oleh'];
    protected $casts = ['rata_rata_jurnal' => 'float', 'nilai_sidang' => 'float', 'bobot_jurnal' => 'float', 'bobot_sidang' => 'float', 'nilai_akhir' => 'float', 'snapshot' => 'array', 'difinalisasi_at' => 'datetime'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function jadwal() { return $this->belongsTo(JadwalSidang::class, 'jadwal_sidang_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function gradingConfiguration() { return $this->belongsTo(GradingConfiguration::class); }
    public function finalizedBy() { return $this->belongsTo(User::class, 'difinalisasi_oleh'); }
    public function auditLogs() { return $this->hasMany(SidangAuditLog::class); }
}
