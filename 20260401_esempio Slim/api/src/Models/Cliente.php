<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clienti';

    public $timestamps = true;

    protected $fillable = [
        'nome',
        'attivo',
        'partita_iva',
        'sede_legale',
        'referente_operativo_nome',
        'referente_operativo_email',
        'referente_operativo_telefono',
        'referente_amministrativo_email',
        'note_commerciali',
    ];

    public function progetti()
    {
        return $this->hasMany(Progetto::class, 'cliente_id', 'id');
    }
}