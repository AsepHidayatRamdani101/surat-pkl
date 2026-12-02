<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PklPeriod extends Model
{
    use HasFactory;

    protected $fillable = ['kode', 'nama', 'mulai', 'selesai', 'status'];

    protected $casts = [
        'mulai' => 'date:Y-m-d',
        'selesai' => 'date:Y-m-d',
    ];

    public function bimbinganSlots() { return $this->hasMany(BimbinganSlot::class); }
    public function jurnalScores() { return $this->hasMany(JurnalScore::class); }
    public function jadwalSidangs() { return $this->hasMany(JadwalSidang::class); }
    public function gradingConfigurations() { return $this->hasMany(GradingConfiguration::class); }
    public function sidangResults() { return $this->hasMany(SidangResult::class); }
}
