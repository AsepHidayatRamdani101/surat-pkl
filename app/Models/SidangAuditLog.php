<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SidangAuditLog extends Model
{
    use HasFactory;

    protected $fillable = ['pkl_period_id', 'jadwal_sidang_id', 'sidang_result_id', 'actor_id', 'aksi', 'sebelum', 'sesudah', 'alasan'];
    protected $casts = ['sebelum' => 'array', 'sesudah' => 'array'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function jadwal() { return $this->belongsTo(JadwalSidang::class, 'jadwal_sidang_id'); }
    public function result() { return $this->belongsTo(SidangResult::class, 'sidang_result_id'); }
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}
