<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalScoreAudit extends Model
{
    protected $fillable = ['jurnal_score_id', 'pkl_period_id', 'siswa_id', 'pembimbing_id', 'actor_id', 'aksi', 'sebelum', 'sesudah', 'alasan'];
    protected $casts = ['sebelum' => 'array', 'sesudah' => 'array'];

    public function score() { return $this->belongsTo(JurnalScore::class, 'jurnal_score_id'); }
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}
