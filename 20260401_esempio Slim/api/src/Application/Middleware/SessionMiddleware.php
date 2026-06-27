<?php
// Questo middleware serve a gestire le sessioni in Slim. 
// Lo aggiungeremo al nostro app.php per poter accedere alla sessione in tutte le nostre rotte.
declare(strict_types=1);

namespace App\Application\Middleware;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface as Middleware;
use Psr\Http\Server\RequestHandlerInterface as RequestHandler;

class SessionMiddleware implements Middleware
{
    /**
     * {@inheritdoc}
     */
    // Qui controlliamo se la sessione è già stata avviata, altrimenti la avviamo.
    public function process(Request $request, RequestHandler $handler): Response
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $request = $request->withAttribute('session', $_SESSION);

        return $handler->handle($request);
    }
}
