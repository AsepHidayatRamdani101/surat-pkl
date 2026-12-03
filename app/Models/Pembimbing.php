<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembimbing extends Model
{
    use HasFactory;

    protected $table = 'pembimbings';

    protected $fillable = [
        'nama_pembimbing',
        'jenis_kelamin',
        'jabatan_pembimbing',
        'waka_role',
        'nip_pembimbing',
        'no_hp_pembimbing',
        'jumlah_jam',
        'jumlah_siswa',
        'jenis_guru',
        'jurusan_id',
        'kelas_ids',
        'boleh_input_jurnal',
    ];

    protected $casts = [
        'kelas_ids' => 'array',
        'boleh_input_jurnal' => 'boolean',
    ];

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'jurusan_id');
    }

    public function kelasWali()
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function tempatPkl()
    {
        return $this->hasMany(TempatPkl::class, 'pembimbing_id');
    }

    public function kelompokBimbingan()
    {
        return $this->hasMany(KelompokBimbingan::class, 'pembimbing_id');
    }

    public function kelompokBimbinganMulti()
    {
        return $this->belongsToMany(
            KelompokBimbingan::class,
            'kelompok_bimbingan_pembimbing',
            'pembimbing_id',
            'kelompok_bimbingan_id'
        )->withTimestamps();
    }

    public function siswaBimbingan()
    {
        return $this->belongsToMany(Siswa::class, 'pembimbing_siswa', 'pembimbing_id', 'siswa_id')->withTimestamps();
    }

    public function absensiPembekalan()
    {
        return $this->hasMany(AbsensiPembekalan::class, 'pembimbing_id');
    }

    public function bimbinganSlots()
    {
        return $this->hasMany(BimbinganSlot::class);
    }

    public function jurnalScores()
    {
        return $this->hasMany(JurnalScore::class);
    }
}
