<?php
require __DIR__ . '/../vendor/autoload.php'; 

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

$capsule = new Capsule;

$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => 'localhost',
    'database'  => 'registro_presenze',
    'username'  => 'francesco',
    'password'  => '1234',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_general_ci',
]);


$capsule->setAsGlobal(); 


$capsule->bootEloquent();

// --- CREAZIONE TABELLA UTENTI ---
if (!Capsule::schema()->hasTable('users')) {
    Capsule::schema()->create('users', function (Blueprint $table) {
        $table->increments('id');
        $table->string('username')->unique();
        $table->string('password'); 
        $table->timestamps(); 
    });
    echo "Tabella 'users' creata! \n";
} else {
    echo "La tabella 'users' esiste già. \n";
}

// --- CREAZIONE TABELLA PRESENZE ---
if (!Capsule::schema()->hasTable('presenze')) {
    Capsule::schema()->create('presenze', function (Blueprint $table) {
        $table->increments('id');
        $table->integer('user_id');          // Nesso con l'utente
        $table->date('giorno');               // Es: 2026-05-04
        $table->time('entrata');              // Es: 09:00
        $table->time('uscita')->nullable();   // Es: 18:00 (può essere vuoto)
        $table->timestamps(); 
    });
    echo "Tabella 'presenze' creata con successo! \n";
} else {
    echo "La tabella 'presenze' esiste già. \n";
}