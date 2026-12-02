<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalAspectScore extends Model
{
    protected $fillable = ['pkl_period_id', 'jurnal_assessment_aspect_id', 'siswa_id', 'bulan', 'tahun', 'pembimbing_id', 'nilai', 'catatan', 'status', 'diinput_oleh', 'diubah_oleh', 'difinalisasi_at', 'difinalisasi_oleh'];
    protected $casts = ['bulan' => 'integer', 'tahun' => 'integer', 'nilai' => 'float', 'difinalisasi_at' => 'datetime'];
    public function aspect() { return $this->belongsTo(JurnalAssessmentAspect::class, 'jurnal_assessment_aspect_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function pembimbing() { return $this->belongsTo(Pembimbing::class); }
}
