<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    use HasFactory;

    protected $fillable = ['nis', 'kelas_id', 'nama_siswa', 'alamat_siswa', 'no_hp_siswa', 'nama_ortu', 'alamat_ortu', 'no_hp_ortu', 'status'];
    protected $table = 'siswa';

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function suratIzin()
    {
        return $this->hasOne(TempatPkl::class);
    }

    public function kelompokBimbingan()
    {
        return $this->belongsToMany(KelompokBimbingan::class, 'kelompok_bimbingan_siswa', 'siswa_id', 'kelompok_bimbingan_id');
    }

    public function pembimbingBimbingan()
    {
        return $this->belongsToMany(Pembimbing::class, 'pembimbing_siswa', 'siswa_id', 'pembimbing_id')->withTimestamps();
    }

    public function absensiPembekalan()
    {
        return $this->hasMany(AbsensiPembekalan::class, 'siswa_id');
    }

    public function jadwalSidangPembimbing()
    {
        return $this->hasMany(JadwalSidang::class, 'siswa_id');
    }

    public function bimbinganBookings()
    {
        return $this->hasMany(BimbinganBooking::class);
    }

    public function jurnalScores()
    {
        return $this->hasMany(JurnalScore::class);
    }

    public function jurnalAspectScores()
    {
        return $this->hasMany(JurnalAspectScore::class);
    }

    public function sidangResults()
    {
        return $this->hasMany(SidangResult::class);
    }
}
