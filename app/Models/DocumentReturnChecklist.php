<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentReturnChecklist extends Model
{
    protected $fillable = [
        'tempat_pkl_id',
        'monitoring_1_sppd',
        'monitoring_1_received_at',
        'monitoring_2_sppd',
        'monitoring_2_sertifikat',
        'monitoring_2_received_at',
        'catatan',
        'updated_by',
    ];

    protected $casts = [
        'monitoring_1_sppd' => 'boolean',
        'monitoring_1_received_at' => 'date',
        'monitoring_2_sppd' => 'boolean',
        'monitoring_2_sertifikat' => 'boolean',
        'monitoring_2_received_at' => 'date',
    ];

    public function tempatPkl()
    {
        return $this->belongsTo(TempatPkl::class);
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
