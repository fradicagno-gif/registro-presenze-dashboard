<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Presenza extends Model
{
    protected $table = 'presenze';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'giorno',
        'entrata',
        'uscita',
        'stato-approvvazione',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
