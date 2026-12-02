<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingConfiguration extends Model
{
    use HasFactory;

    protected $fillable = ['pkl_period_id', 'versi', 'bobot_jurnal', 'bobot_sidang', 'aktif', 'berlaku_mulai', 'dibuat_oleh'];
    protected $casts = ['bobot_jurnal' => 'float', 'bobot_sidang' => 'float', 'aktif' => 'boolean', 'berlaku_mulai' => 'datetime'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function createdBy() { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function sidangResults() { return $this->hasMany(SidangResult::class); }
}
