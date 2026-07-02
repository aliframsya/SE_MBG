<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMutasi extends Model
{
    protected $table = 'stok_mutasis';

    protected $fillable = [
        'bahan_baku_id',
        'jenis', // 'masuk' atau 'keluar'
        'jumlah',
        'keterangan',
        'tanggal',
    ];

    protected $casts = [
        'tanggal' => 'datetime', // could be date or datetime, let's use datetime to sort properly
        'jumlah' => 'double',
    ];

    public function bahanBaku()
    {
        return $this->belongsTo(BahanBaku::class, 'bahan_baku_id');
    }
}
