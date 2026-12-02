<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BimbinganLog extends Model
{
    use HasFactory;

    protected $fillable = ['bimbingan_booking_id', 'pkl_period_id', 'siswa_id', 'pembimbing_id', 'nomor_pertemuan', 'tanggal', 'jam_mulai', 'jam_selesai', 'materi', 'hasil_konsultasi', 'catatan_pembimbing', 'tindak_lanjut', 'status', 'dipublikasikan_at'];
    protected $casts = ['tanggal' => 'date:Y-m-d', 'dipublikasikan_at' => 'datetime'];

    public function booking() { return $this->belongsTo(BimbinganBooking::class, 'bimbingan_booking_id'); }
    public function period() { return $this->belongsTo(PklPeriod::class, 'pkl_period_id'); }
    public function siswa() { return $this->belongsTo(Siswa::class); }
    public function pembimbing() { return $this->belongsTo(Pembimbing::class); }
}
