<?php
// Questo è il file index.php, il punto di ingresso del nostro backend. 
// Qui inizializziamo tutto e avviamo l'applicazione Slim.

declare(strict_types=1);  // Dichiariamo che vogliamo usare i tipi stretti, per evitare errori di tipo involontari 
// (ad esempio, se una funzione si aspetta un int e riceve una stringa, lancerà un errore invece di convertirla automaticamente).

use App\Application\Handlers\HttpErrorHandler;
use App\Application\Handlers\ShutdownHandler;
use App\Application\ResponseEmitter\ResponseEmitter;
use App\Application\Settings\SettingsInterface;
use DI\ContainerBuilder;
use Slim\Factory\AppFactory;
use Slim\Factory\ServerRequestCreatorFactory;
use Illuminate\Database\Capsule\Manager as Capsule;

// Autoload di Composer, che ci permette di caricare tutte le classi in modo automatico, 
// senza doverle includere manualmente una per una.
require __DIR__ . '/../vendor/autoload.php';

// 1. Inizializziamo il Container
$containerBuilder = new ContainerBuilder();

// Se siamo in produzione, possiamo abilitare la compilazione del container per migliorare le performance
if (false) {
    $containerBuilder->enableCompilation(__DIR__ . '/../var/cache');
}

// 2. Carichiamo i settaggi e le dipendenze
$settingsLoader = require __DIR__ . '/../app/settings.php';
$settingsLoader($containerBuilder);

// Carichiamo le dipendenze (ad esempio, i repository)
$dependencies = require __DIR__ . '/../app/dependencies.php';
$dependencies($containerBuilder);

// Carichiamo i repository (ad esempio, UserRepository),
// essi sono quelli che si occupano di interagire con il database e di fornire i dati all'applicazione in modo organizzato e strutturato.
$repositories = require __DIR__ . '/../app/repositories.php';
$repositories($containerBuilder);

// 3. COSTRUIAMO IL CONTAINER
$container = $containerBuilder->build();

// --- 🛡️ ZONA DATABASE: DEVE STARE QUI! ---
// Recuperiamo i settaggi 'db' che abbiamo scritto in settings.php
/** @var SettingsInterface $settings */
$settingsObject = $container->get(SettingsInterface::class);
$dbSettings = $settingsObject->get('db');

$capsule = new Capsule;
$capsule->addConnection($dbSettings);
$capsule->setAsGlobal();
$capsule->bootEloquent();
// --- 🛡️ FINE ZONA DATABASE ---

// 4. Inizializziamo l'App
AppFactory::setContainer($container);
$app = AppFactory::create();
$callableResolver = $app->getCallableResolver();

$middleware = require __DIR__ . '/../app/middleware.php';
$middleware($app);

$routes = require __DIR__ . '/../app/routes.php';
$routes($app);

$displayErrorDetails = $settingsObject->get('displayErrorDetails');
$logError = $settingsObject->get('logError');
$logErrorDetails = $settingsObject->get('logErrorDetails');

$serverRequestCreator = ServerRequestCreatorFactory::create();
$request = $serverRequestCreator->createServerRequestFromGlobals();

$responseFactory = $app->getResponseFactory();
$errorHandler = new HttpErrorHandler($callableResolver, $responseFactory);

$shutdownHandler = new ShutdownHandler($request, $errorHandler, $displayErrorDetails);
register_shutdown_function($shutdownHandler);

$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();

$errorMiddleware = $app->addErrorMiddleware($displayErrorDetails, $logError, $logErrorDetails);
$errorMiddleware->setDefaultErrorHandler($errorHandler);

// 5. ESEGUIAMO L'APP (Solo ora che tutto è pronto!)
$response = $app->handle($request);
$responseEmitter = new ResponseEmitter();
$responseEmitter->emit($response);