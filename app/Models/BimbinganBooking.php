<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BimbinganBooking extends Model
{
    use HasFactory;

    protected $fillable = ['bimbingan_slot_id', 'siswa_id', 'status', 'dibooking_at', 'dibatalkan_at', 'dibatalkan_oleh', 'alasan_pembatalan'];
    protected $casts = ['dibooking_at' => 'datetime', 'dibatalkan_at' => 'datetime'];

    public function slot() { return $this->belongsTo(BimbinganSlot::class, 'bimbingan_slot_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function cancelledBy() { return $this->belongsTo(User::class, 'dibatalkan_oleh'); }
    public function logs() { return $this->hasMany(BimbinganLog::class); }
}
