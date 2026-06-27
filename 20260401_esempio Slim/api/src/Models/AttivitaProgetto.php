<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttivitaProgetto extends Model
{
    protected $table = 'attivita_progetti';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'tipo',
        'giorno',
        'ore_lavorate',
        'cliente_id', 
        'progetto_id', 
        'sede',
        'note'
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function progetto()
    {
        return $this->belongsTo(Progetto::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}