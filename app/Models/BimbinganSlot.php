<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BimbinganSlot extends Model
{
    use HasFactory;

    protected $fillable = ['pkl_period_id', 'pembimbing_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'kuota', 'status', 'catatan'];
    protected $casts = ['tanggal' => 'date:Y-m-d', 'kuota' => 'integer'];

    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function pembimbing() { return $this->belongsTo(Pembimbing::class); }
    public function bookings() { return $this->hasMany(BimbinganBooking::class); }
}
