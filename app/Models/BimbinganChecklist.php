<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BimbinganChecklist extends Model
{
    protected $fillable = ['pkl_period_id', 'siswa_id', 'pembimbing_id', 'items', 'diperbarui_oleh'];

    protected $casts = ['items' => 'array'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function pembimbing() { return $this->belongsTo(Pembimbing::class); }
    public function updatedBy() { return $this->belongsTo(User::class, 'diperbarui_oleh'); }
}
