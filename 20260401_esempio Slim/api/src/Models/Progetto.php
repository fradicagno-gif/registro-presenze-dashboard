<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Progetto extends Model
{
    protected $table = 'progetti';

    protected $fillable = [
        'cliente_id',
        'nome_progetto',
        'descrizione',
        'attivo'
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id', 'id');
    }
}