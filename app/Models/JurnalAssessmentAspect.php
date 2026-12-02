<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalAssessmentAspect extends Model
{
    protected $fillable = ['jurusan_id', 'jenis', 'nama_aspek', 'urutan', 'aktif'];
    protected $casts = ['aktif' => 'boolean'];
    public function jurusan() { return $this->belongsTo(Jurusan::class); }
    public function scores() { return $this->hasMany(JurnalAspectScore::class, 'jurnal_assessment_aspect_id'); }
}
