<?php
// Questo è il nostro modello User, che rappresenta la tabella 'users' nel database
namespace App\Models;

// Importiamo la classe Model di Eloquent
use Illuminate\Database\Eloquent\Model;

// La classe User estende Model, ereditando tutte le funzionalità di Eloquent
class User extends Model
{
    protected $table = 'users'; // Nome della tabella nel DB

    // 🚀 ATTIVIAMO I TIMESTAMP: Eloquent gestirà da solo created_at e updated_at al momento del salvataggio!
    public $timestamps = true;
    
    // 🚀 SICUREZZA: Aggiungiamo 'ruolo' per permettere la scrittura e la modifica dei permessi (Admin/Dipendente)
    protected $fillable = [
    'username',
    'password',
    'ruolo',
    'nome',
    'cognome',
    'codice_fiscale',
    'email',
    'telefono',
    'iban',
    'tipo_contratto',
    'ore_contratto_giorno'
];

    // Nascondiamo la password quando trasformiamo l'utente in JSON
    protected $hidden = ['password'];
}