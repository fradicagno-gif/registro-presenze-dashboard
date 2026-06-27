<?php

// Questo script serve a testare l'inserimento di un nuovo utente nel database usando Eloquent ORM.
// Assicurati di aver configurato correttamente la connessione al database e 
// di aver creato la tabella 'users' con i campi 'id', 'username' e 'password' prima di eseguire questo script.

ini_set('display_errors', 1);  // abilita la visualizzazione degli errori
error_reporting(E_ALL);  // imposta il livello di reporting degli errori a E_ALL per mostrare tutti gli errori

echo "1. Script avviato...\n";  // questo messaggio serve a confermare che lo script è stato avviato correttamente.
// echo è una funzione che stampa una stringa sullo schermo, 
// in questo caso serve a tracciare l'esecuzione dello script e a capire a che punto siamo.

require __DIR__ . '/../vendor/autoload.php';  // carica l'autoload di Composer per poter utilizzare le classi di Eloquent e altre dipendenze.
require __DIR__ . '/../src/Models/User.php';  // carica il modello User, che rappresenta la tabella 'users' nel database e ci permette di interagire con essa usando Eloquent ORM.

echo "2. File caricati...\n";  // questo messaggio serve a confermare che i file necessari sono stati caricati correttamente.

use Illuminate\Database\Capsule\Manager as Capsule;
use App\Models\User; 

$capsule = new Capsule;
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => 'localhost',
    'database'  => 'mio_progetto',
    'username'  => 'francesco',
    'password'  => '1234',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_general_ci',
]);

$capsule->setAsGlobal();
$capsule->bootEloquent();

echo "3. Connessione configurata...\n";

try {
    echo "4. Tentativo di inserimento...\n";
    $utente = User::create([
        'username' => 'Francesco',
        'password' => password_hash('1234', PASSWORD_BCRYPT)
    ]);
    echo "5. SUCCESSO! Creato utente con ID: " . $utente->id . "\n";
} catch (\Exception $e) {
    echo "ERRORE FATALE: " . $e->getMessage() . "\n";
}

try {
    echo "5. Tentativo di registrazione con variabili...\n";
    
    // DOBBIAMO DIRE A PHP CHI REGISTRARE!
    $username_test = "cicciolo"; 
    $password_test = "cicciolo123";

    $utente = User::create([
        'username' => $username_test, 
        'password' => password_hash($password_test, PASSWORD_BCRYPT)
    ]);
    
    echo "6. SUCCESSO! Creato secondo utente con ID: " . $utente->id . "\n";
} catch (\Throwable $e) { // Usiamo Throwable per catturare proprio tutto
    echo "ERRORE NEL SECONDO BLOCCO: " . $e->getMessage() . "\n";
}