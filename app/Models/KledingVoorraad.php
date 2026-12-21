<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KledingVoorraad extends Model
{
    protected $table = 'kleding_voorraad';

    protected $fillable = ['kleding_artikel_id', 'maat', 'aantal'];

    protected $casts = ['aantal' => 'integer'];

    public function artikel()
    {
        return $this->belongsTo(KledingArtikel::class, 'kleding_artikel_id');
    }
}
