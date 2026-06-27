<?php

declare(strict_types=1);

/**
 * =========================================================================
 * ⚙️ CENTRALE OPERATIVA BACKEND - APPLICAZIONE GESTIONALE
 * =========================================================================
 * Questo file definisce l'architettura di comunicazione Client-Server (REST API).
 * Riceve le chiamate HTTP inviate tramite Axios dal frontend Vue 3, interroga
 * il Database tramite l'ORM Eloquent, applica la logica di business e restituisce
 * i dati in formato standard strutturato (JSON).
 */

use App\Models\User;
use App\Models\Cliente;
use App\Models\Progetto;
use App\Models\AttivitaProgetto;
use App\Models\Presenza;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\App;
use Slim\Interfaces\RouteCollectorProxyInterface as Group;

return function (App $app) {

    /**
     * =========================================================================
     * 1. INIZIALIZZAZIONE E CONFIGURAZIONE GLOBALE
     * =========================================================================
     */

    /**
     * =========================================================================
     * 🛡️ FUNZIONE LOCALE AUTO-SOLUTRICI (SANATORIA ERRORI CARTELLINO)
     * =========================================================================
     * Questa funzione agisce come un sistema di controllo ad anello chiuso.
     * Cerca i "turni aperti" dimenticati nei giorni passati e li chiude d'ufficio
     * basandosi sulle ore dei task inseriti o sul contratto di lavoro del dipendente.
     */

    $sanificaPresenzeDimenticate = function (int $userId): array {
        $oggi = date('Y-m-d');

        // 1. Interroga il DB cercando anomalie: record del passato senza orario di uscita
        $presenzeAperte = Presenza::where('user_id', $userId)
            ->where('giorno', '<', $oggi)
            ->whereNotNull('entrata')
            ->where('entrata', '<>', '')
            ->where(function ($query) {
                $query->whereNull('uscita')
                    ->orWhere('uscita', '')
                    ->orWhereRaw('LOWER(uscita) = ?', ['in corso']);
            })
            ->orderBy('giorno', 'asc')
            ->get();

        $chiusi = 0;
        $ignorati = [];

        if ($presenzeAperte->isEmpty()) {
            return ['chiusi' => 0, 'ignorati' => []];
        }

        // 2. Recupera l'inquadramento HR dell'utente per conoscere il suo monte ore contrattuale
        $user = User::find($userId);
        $oreContratto = (float)($user->ore_contratto_giorno ?? 8);

        // Proteggiamo l'operazione in una transaction per sicurezza sui dati correlati
        \Illuminate\Database\Capsule\Manager::connection()->transaction(function () use ($presenzeAperte, $userId, $oreContratto, &$chiusi, &$ignorati) {
            foreach ($presenzeAperte as $presenza) {
                $timestampEntrata = strtotime($presenza->giorno . ' ' . $presenza->entrata);
                if ($timestampEntrata === false) {
                    $ignorati[] = $presenza->id;
                    continue;
                }

                $attivitaGiorno = AttivitaProgetto::where('user_id', $userId)
                    ->where('giorno', $presenza->giorno)
                    ->get();

                // Se esistono task, calcola l'uscita in base alle ore prodotte, altrimenti usa le ore base del contratto
                $oreLavorateGiorno = (float)$attivitaGiorno->sum('ore_lavorate');
                $oreDaUsare = $oreLavorateGiorno > 0 ? $oreLavorateGiorno : $oreContratto;
                $timestampUscita = strtotime("+{$oreDaUsare} hours", $timestampEntrata);

                $presenza->uscita = date('H:i:s', $timestampUscita);
                $presenza->save();

                if ($attivitaGiorno->isNotEmpty()) {
                    foreach ($attivitaGiorno as $attivita) {
                        $attivita->note = $oreLavorateGiorno > 0
                            ? 'Chiusura automatica per mancata timbratura (ore task)'
                            : 'Chiusura automatica per mancata timbratura (contratto)';
                        $attivita->save();
                    }
                }

                $chiusi++;
            }
        });

        return ['chiusi' => $chiusi, 'ignorati' => $ignorati];
    };

    /**
     * Inizializzazione globale dell'ORM Eloquent.
     * Aggancia i settings di "settings.php" per aprire le connessioni MySQL
     */
    $container = $app->getContainer();
    $settings = $container->get(\App\Application\Settings\SettingsInterface::class);
    $capsule = new \Illuminate\Database\Capsule\Manager;
    $capsule->addConnection($settings->get('db'));
    $capsule->setAsGlobal();
    $capsule->bootEloquent();

    /**
     * MIDDLEWARE GLOBALE E GESTIONE CORS
     * Intercetta tutte le risposte in ingresso. Se c'è un errore fatale, emette un HTTP 500 JSON (invece di far esplodere Slim).
     * Gestisce le chiamate cross-origin da Axios (su Vue 3, porta 5173).
     */
    $app->add(function ($request, $handler) {
        try {
            $response = $handler->handle($request);
        } catch (\Exception $e) {
            $response = new \Slim\Psr7\Response();
            $response->getBody()->write(json_encode([
                'error' => $e->getMessage()
            ]));
            $response = $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
        
        $origin = $request->getHeaderLine('Origin');
        $allowOrigin = 'http://localhost:5173'; // default
        
        if ($origin && (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false)) {
            $allowOrigin = $origin;
        }
        
        return $response
            ->withHeader('Access-Control-Allow-Origin', $allowOrigin)
            ->withHeader('Access-Control-Allow-Credentials', 'true')
            ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Access-Control-Max-Age', '86400');
    });

    $app->addBodyParsingMiddleware();

    // ========== ROTTE DI BASE ==========
    $app->map(['GET', 'OPTIONS'], '/ping', function (Request $request, Response $response) {
        if ($request->getMethod() === 'OPTIONS') {
            return $response;
        }
        $response->getBody()->write(json_encode(['status' => 'online', 'message' => 'Centrale operativa!']));
        return $response->withHeader('Content-Type', 'application/json');
    });

    /**
     * =========================================================================
     * 2. ROTTE DI AUTENTICAZIONE E SESSIONE
     * =========================================================================
     */

    /**
     * POST /login
     * Metodo: POST
     * URL atteso: /login
     * Risposta: JSON {success: true/false, message: string, user: object}
     * 🚀 AUTOMATIZZATA: Al login esegue la timbratura d'ingresso automatica (se assente)
     * e inizializza i task giornalieri.
     */
    $app->map(['POST', 'OPTIONS'], '/login', function ($request, $response) {
        if ($request->getMethod() === 'OPTIONS') {
            return $response;
        }
        
        try {
            $data = (array)$request->getParsedBody();
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';

            $user = User::where('username', $username)->first();

            // Valida l'hash della password. In caso positivo salva tutto in sessione
            if ($user && password_verify($password, $user->password)) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }

                $_SESSION['logged_in'] = true;
                $_SESSION['user_id'] = $user->id;
                $_SESSION['username'] = $user->username;
                $_SESSION['ruolo'] = $user->ruolo ?? 'dipendente';

                // =========================================================================
                // 💥 INIZIO LOGICA TIMBRATURA AUTOMATICA INTELLIGENTE
                // =========================================================================
                $oggi = date('Y-m-d');
                
                // Controlliamo se per oggi esiste già un ingresso per questo utente
                $giaTimbrato = Presenza::where('user_id', $user->id)
                                       ->where('giorno', $oggi)
                                       ->exists();

                if (!$giaTimbrato) {
                    // 1. Registriamo la presenza (Entrata)
                    $presenza = new Presenza();
                    $presenza->user_id = $user->id;
                    $presenza->giorno = $oggi;
                    $presenza->entrata = date('H:i:s');
                    $presenza->save();

                    // 2. Inizializziamo il task giornaliero vuoto per permettere la compilazione al volo
                    $attivitaEsistente = AttivitaProgetto::where('user_id', $user->id)
                                                        ->where('giorno', $oggi)
                                                        ->exists();
                                                        
                    if (!$attivitaEsistente) {
                        $attivita = new AttivitaProgetto();
                        $attivita->user_id = $user->id;
                        $attivita->tipo = 'A'; // Presupponiamo attività standard al mattino
                        $attivita->giorno = $oggi;
                        $attivita->ore_lavorate = 0;
                        $attivita->note = 'Ingresso generato automaticamente dal Login';
                        $attivita->save();
                    }
                }
                // =========================================================================
                // 💥 FINE LOGICA TIMBRATURA AUTOMATICA
                // =========================================================================

                $result = [
                    'success' => true,
                    'message' => 'Benvenuto!',
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'ruolo' => $user->ruolo ?? 'dipendente'
                    ]
                ];
            } else {
                $result = [
                    'success' => false,
                    'message' => 'Credenziali errate'
                ];
            }

            $response->getBody()->write(json_encode($result));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $errorData = [
                'success' => false,
                'error_message' => $e->getMessage()
            ];
            $response->getBody()->write(json_encode($errorData));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    });

    /**
     * GET /me
     * Metodo: GET
     * URL atteso: /me
     * Logica: Endpoint vitale per Vue Router. Se la sessione esiste restituisce l'utente corrente per popolare la dashboard.
     * Risposta: JSON {success: true, user: object} oppure errore HTTP 401 Unauthorized.
     */
    $app->map(['GET', 'OPTIONS'], '/me', function ($request, $response) {
        if ($request->getMethod() === 'OPTIONS') {
            return $response;
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            $response->getBody()->write(json_encode([
                'success' => false,
                'message' => 'Utente non autenticato'
            ]));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
        }

        $response->getBody()->write(json_encode([
            'success' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'ruolo' => $_SESSION['ruolo'] ?? 'dipendente' // 💡 AGGIORNATO: Allineato alla sessione corrente!
            ]
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    /**
     * DELETE /logout
     * Metodo: DELETE
     * URL atteso: /logout
     * Risposta: JSON {success: true}
     */
    $app->map(['DELETE', 'OPTIONS'], '/logout', function ($request, $response) {
        if ($request->getMethod() === 'OPTIONS') {
            return $response;
        }
        
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        session_destroy();

        $response->getBody()->write(json_encode([
            'success' => true,
            'message' => 'Logout effettuato'
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    });

    /**
     * POST /register
     * Metodo: POST
     * URL atteso: /register
     * Risposta: JSON {success: true/false, message: string, user: object}
     */
    $app->map(['POST', 'OPTIONS'], '/register', function ($request, $response) {
        if ($request->getMethod() === 'OPTIONS') {
            return $response;
        }
        
        try {
            $data = (array)$request->getParsedBody();
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';

            if (User::where('username', $username)->exists()) {
                $result = [
                    'success' => false,
                    'message' => 'Username già esistente'
                ];
            } else {
                // Cripta saldamente la password in database ed assegna il ruolo base
                $user = User::create([
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_BCRYPT),
                    'ruolo' => 'dipendente' // Default alla creazione
                ]);

                $result = [
                    'success' => true,
                    'message' => 'Registrazione avvenuta con successo',
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username
                    ]
                ];
            }

            $response->getBody()->write(json_encode($result));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            $errorData = [
                'success' => false,
                'error_message' => $e->getMessage()
            ];
            $response->getBody()->write(json_encode($errorData));
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    });

    /**
     * =========================================================================
     * 3. GRUPPO REGISTRO PRESENZE E CARTELLINO (/attendance)
     * =========================================================================
     */
    $app->group('/attendance', function (Group $group) use ($sanificaPresenzeDimenticate) {

        /**
         * POST /attendance/clock-in
         * Metodo: POST
         * URL atteso: /attendance/clock-in
         * Risposta: JSON {success: true, message: string, data: object (Presenza)}
         */
        $group->map(['POST', 'OPTIONS'], '/clock-in', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response; }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                $response->getBody()->write(json_encode(['error' => 'Non autenticato']));
                return $response->withStatus(401)->withHeader('Content-Type', 'application/json');
            }

            $oggi = date('Y-m-d');

            try {
                $result = \Illuminate\Database\Capsule\Manager::connection()->transaction(function () use ($userId, $oggi) {
                    $giaTimbrato = Presenza::where('user_id', $userId)->where('giorno', $oggi)->exists();

                    if ($giaTimbrato) {
                        return ['success' => false, 'message' => 'Hai già segnato l\'entrata oggi!', 'already' => true];
                    }

                    $presenza = new Presenza();
                    $presenza->user_id = $userId;
                    $presenza->giorno = $oggi;
                    $presenza->entrata = date('H:i:s');
                    $presenza->save();

                    $attivitaEsistente = AttivitaProgetto::where('user_id', $userId)->where('giorno', $oggi)->exists();

                    if (!$attivitaEsistente) {
                        $attivita = new AttivitaProgetto();
                        $attivita->user_id = $userId;
                        $attivita->tipo = 'A';
                        $attivita->giorno = $oggi;
                        $attivita->ore_lavorate = 0;
                        $attivita->note = 'Ingresso automatico da timbratura dashboard';
                        $attivita->save();
                    }

                    return ['success' => true, 'message' => 'Entrata registrata!', 'data' => $presenza];
                });

                if (!empty($result['already'])) {
                    $response->getBody()->write(json_encode(['success' => false, 'message' => $result['message']]));
                    return $response->withHeader('Content-Type', 'application/json');
                }

                $response->getBody()->write(json_encode($result));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['success' => false, 'error_message' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * GET /attendance/list
         * Metodo: GET
         * URL atteso: /attendance/list
         * Logica: Prima di restituire l'elenco esegue "sanificaPresenzeDimenticate" per sistemare 
         * in tempo reale eventuali timbrature vecchie dimenticate aperte.
         * Risposta: Array JSON [{id, giorno, entrata, uscita...}]
         */
        $group->map(['GET', 'OPTIONS'], '/list', function (Request $request, Response $response) use ($sanificaPresenzeDimenticate) {
            if ($request->getMethod() === 'OPTIONS') { return $response; }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) { return $response->withStatus(401); }

            $sanificaPresenzeDimenticate($userId);

            $elenco = Presenza::where('user_id', $userId)->orderBy('giorno', 'desc')->get();
            $response->getBody()->write(json_encode($elenco));
            return $response->withHeader('Content-Type', 'application/json');
        });

        /**
         * POST /attendance/clock-out
         * Metodo: POST
         * URL atteso: /attendance/clock-out
         * Risposta: JSON {success: true, data: object}
         */
        $group->map(['POST', 'OPTIONS'], '/clock-out', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response; }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) { return $response->withStatus(401); }

            $oggi = date('Y-m-d');
            $presenza = Presenza::where('user_id', $userId)->where('giorno', $oggi)->whereNull('uscita')->first();

            if (!$presenza) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Nessuna entrata trovata per oggi o uscita già segnata.']));
                return $response->withHeader('Content-Type', 'application/json');
            }

            $presenza->uscita = date('H:i:s');
            $presenza->save();

            $response->getBody()->write(json_encode(['success' => true, 'message' => 'Uscita registrata!', 'data' => $presenza]));
            return $response->withHeader('Content-Type', 'application/json');
        });
    });

    /**
     * GET /users
     */
    $app->map(['GET', 'OPTIONS'], '/users', function ($request, $response) {
        if ($request->getMethod() === 'OPTIONS') { return $response; }
        
        // Chiediamo a Eloquent di prendere tutte le colonne anagrafiche e contrattuali necessarie
        $users = User::select([
            'id', 
            'username', 
            'ruolo', 
            'nome', 
            'cognome', 
            'codice_fiscale', 
            'email', 
            'telefono', 
            'iban', 
            'tipo_contratto', 
            'ore_contratto_giorno', 
            'created_at'
        ])->get();
        
        $response->getBody()->write(json_encode($users));
        return $response->withHeader('Content-Type', 'application/json');
    });

    /**
     * =========================================================================
     * 4 & 5. GRUPPO GESTIONE TASK, OPERATIVITÀ E ANAGRAFICA CLIENTI (/api)
     * =========================================================================
     */
    $app->group('/api', function (Group $group) use ($sanificaPresenzeDimenticate) {
        
        /**
         * 1. SALVATAGGIO ATTIVITÀ (POST)
         * Metodo: POST
         * URL atteso: /api/attivita-progetti
         * Logica: Riceve dal modal form i dati del task (tipo, giorno, ore, cliente). 
         * Risposta: JSON {success: true, data: object (Task salvato)}
         */
        $group->map(['POST', 'OPTIONS'], '/attivita-progetti', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Sessione non valida']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
            }

            $data = (array)$request->getParsedBody();

            if (empty($data['tipo']) || empty($data['giorno']) || (!isset($data['ore_lavorate']) || $data['ore_lavorate'] === '')) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Dati obbligatori mancanti: tipo, giorno o ore.']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            try {
                $entry = new AttivitaProgetto();
                $entry->user_id = $userId;
                $entry->tipo = $data['tipo'];
                $entry->giorno = date('Y-m-d', strtotime($data['giorno']));                
                $entry->ore_lavorate = $data['ore_lavorate'];        
                $entry->cliente_id = $data['cliente_id'] ?? null;
                $entry->progetto_id = $data['progetto_id'] ?? null;
                $entry->sede = $data['sede'] ?? null;
                $entry->note = $data['note'] ?? null;
                $entry->save();

                $response->getBody()->write(json_encode(['success' => true, 'message' => 'Lavoro salvato con successo!', 'data' => $entry]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['success' => false, 'error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 1A. ROTTA LETTURA COMPLETA PER IL CALENDARIO PERSONALE (GET)
         * Restituisce i record attivi dell'utente loggato per riempire il calendario giornaliero.
         * Metodo: GET
         * URL atteso: /api/attivita-progetti
         * Risposta: Array JSON [{task_data, cliente: {...}, progetto: {...}}]
         */
        $group->get('/attivita-progetti', function (Request $request, Response $response) {
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Sessione non valida']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
            }

            try {
                $attivita = AttivitaProgetto::where('user_id', $userId)
                    ->with(['cliente', 'progetto'])
                    ->orderBy('giorno', 'asc')
                    ->get();

                $response->getBody()->write($attivita->toJson());
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });
        
        /**
         * 1B. ROTTA LETTURA SETTIMANALE PER IL TABELLONE TEAM (GET)
         * 💡 MODIFICATA: Isola i dati per i dipendenti ma sblocca la griglia intera se l'utente è un 'admin'!
         * Metodo: GET
         * URL atteso: /api/attivita-progetti/range?start=YYYY-MM-DD&end=YYYY-MM-DD
         * Logica: Filtra per data. Unisce (attraverso "map") i risultati della tabella Task
         * con i risultati della tabella Presenze usando un vocabolario chiave-valore ($mappaCartellini).
         * Risposta: Array JSON arrichito da campi orario_entrata e orario_uscita
         */
        $group->map(['GET', 'OPTIONS'], '/attivita-progetti/range', function (Request $request, Response $response) use ($sanificaPresenzeDimenticate) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            $ruolo = $_SESSION['ruolo'] ?? 'dipendente';

            if (!$userId) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Sessione non valida']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
            }

            $queryParams = $request->getQueryParams();
            $startDate = $queryParams['start'] ?? null; 
            $endDate = $queryParams['end'] ?? null;     

            if (!$startDate || !$endDate) {
                $response->getBody()->write(json_encode(['error' => 'Parametri start ed end richiesti']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            try {
                // Se è un amministratore carichiamo TUTTO il personale, altrimenti applichiamo il filtro rigido
                $queryAttivita = AttivitaProgetto::whereBetween('giorno', [$startDate, $endDate])->with(['cliente', 'progetto']);
                $queryPresenze = Presenza::whereBetween('giorno', [$startDate, $endDate]);

                $sanificaPresenzeDimenticate($userId);

                if (strtolower($ruolo) !== 'admin') {
                    $queryAttivita->where('user_id', $userId);
                    $queryPresenze->where('user_id', $userId);
                }

                $attivita = $queryAttivita->get();
                $cartellini = $queryPresenze->get();

                $mappaCartellini = [];
                foreach ($cartellini as $c) {
                    $mappaCartellini[$c->user_id . '_' . $c->giorno] = $c;
                }

                $risultato = $attivita->map(function ($item) use ($mappaCartellini) {
                    $cartellino = $mappaCartellini[$item->user_id . '_' . $item->giorno] ?? null;
                    $item->orario_entrata = $cartellino ? $cartellino->entrata : null;
                    $item->orario_uscita = $cartellino ? $cartellino->uscita : null;
                    return $item;
                });

                $response->getBody()->write($risultato->toJson());
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * GET /profilo
         */
        $group->map(['GET', 'OPTIONS'], '/profilo', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            if (!$userId) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Utente non autenticato']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
            }

            $user = User::select([
                'id',
                'username',
                'ruolo',
                'nome',
                'cognome',
                'codice_fiscale',
                'email',
                'telefono',
                'iban',
                'tipo_contratto',
                'ore_contratto_giorno'
            ])->find($userId);

            if (!$user) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Utente non trovato']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $response->getBody()->write(json_encode($user));
            return $response->withHeader('Content-Type', 'application/json');
        });

        /**
         * PUT /profilo/aggiorna
         */
        $group->map(['PUT', 'OPTIONS'], '/profilo/aggiorna', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            $userId = $_SESSION['user_id'] ?? null;
            $ruolo = $_SESSION['ruolo'] ?? 'dipendente';

            if (!$userId) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Utente non autenticato']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(401);
            }

            $data = (array)$request->getParsedBody();
            $user = User::find($userId);

            if (!$user) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Utente non trovato']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $updateData = [
                'nome' => $data['nome'] ?? $user->nome,
                'cognome' => $data['cognome'] ?? $user->cognome,
                'codice_fiscale' => $data['codice_fiscale'] ?? $user->codice_fiscale,
                'email' => $data['email'] ?? $user->email,
                'telefono' => $data['telefono'] ?? $user->telefono,
                'iban' => $data['iban'] ?? $user->iban,
            ];

            if (strtolower($ruolo) === 'admin') {
                $updateData['tipo_contratto'] = $data['tipo_contratto'] ?? $user->tipo_contratto;
                $updateData['ore_contratto_giorno'] = $data['ore_contratto_giorno'] ?? $user->ore_contratto_giorno;
            }

            try {
                $user->update($updateData);
                $response->getBody()->write(json_encode(['success' => true, 'message' => 'Profilo aggiornato con successo', 'data' => $user]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 🚀 SANATORIA AUTOMATICA DELLE PRESENZE (CRON / MANUTENZIONE)
         * Cerca tutte le timbrature dei giorni passati rimaste aperte (uscita IS NULL)
         * e le chiude calcolando l'orario in base alle ore di contratto reali del dipendente.
         */
        $group->map(['GET', 'OPTIONS'], '/manutenzione/chiusura-automatica', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') {
                return $response->withStatus(200);
            }

            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            $userId = $_SESSION['user_id'] ?? null;
            $ruolo = strtolower($_SESSION['ruolo'] ?? 'dipendente');

            if (!$userId || $ruolo !== 'admin') {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'message' => 'Autorizzazione negata: solo admin può eseguire questa operazione.',
                ]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            $oggi = date('Y-m-d');

            $presenzeAperte = Presenza::where('giorno', '<', $oggi)
                                      ->whereNotNull('entrata')
                                      ->where('entrata', '<>', '')
                                      ->where(function ($query) {
                                          $query->whereNull('uscita')
                                                ->orWhere('uscita', '')
                                                ->orWhere('uscita', 'IN CORSO')
                                                ->orWhere('uscita', 'in corso');
                                      })
                                      ->get();

            $contatoreSanati = 0;
            $righeIgnorate = [];

            try {
                \Illuminate\Database\Capsule\Manager::connection()->transaction(function () use ($presenzeAperte, &$contatoreSanati, &$righeIgnorate) {
                    foreach ($presenzeAperte as $presenza) {
                        $user = User::find($presenza->user_id);
                        if (!$user) {
                            $righeIgnorate[] = $presenza->id;
                            continue;
                        }

                        $oreDaContratto = (int)($user->ore_contratto_giorno ?? 8);
                        $oraIngresso = $presenza->entrata;
                        $timestampEntrata = strtotime($presenza->giorno . ' ' . $oraIngresso);

                        if ($timestampEntrata === false) {
                            $righeIgnorate[] = $presenza->id;
                            continue;
                        }

                        $timestampUscita = strtotime("+{$oreDaContratto} hours", $timestampEntrata);
                        $oraUscitaCalcolata = date('H:i:s', $timestampUscita);

                        $presenza->uscita = $oraUscitaCalcolata;
                        $presenza->setAttribute('stato-approvvazione', 'Chiusura automatica di sistema');
                        $presenza->save();

                        $attivita = AttivitaProgetto::where('user_id', $user->id)
                                                    ->where('giorno', $presenza->giorno)
                                                    ->first();
                        if ($attivita) {
                            $attivita->ore_lavorate = $oreDaContratto;
                            $attivita->note = 'Chiusura automatica di sistema basata su contratto (' . $oreDaContratto . ' ore)';
                            $attivita->save();
                        }

                        $contatoreSanati++;
                    }
                });
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode([
                    'success' => false,
                    'message' => 'Errore durante la chiusura automatica delle presenze',
                    'error' => $e->getMessage(),
                ]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }

            $response->getBody()->write(json_encode([
                'success' => true,
                'message' => 'Chiusura automatica completata con successo.',
                'chiusi' => $contatoreSanati,
                'ignorati' => $righeIgnorate,
            ]));
            return $response->withHeader('Content-Type', 'application/json');
        });

        /**
         * 2. FORM-DATA (GET)
         */
        $group->map(['GET', 'OPTIONS'], '/form-data', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            $clienti = \App\Models\Cliente::where('attivo', true)->get();
            $progetti = \App\Models\Progetto::where('attivo', true)->get();

            $response->getBody()->write(json_encode(['clienti' => $clienti, 'progetti' => $progetti]));
            return $response->withHeader('Content-Type', 'application/json');
        });
        
        /**
         * 3. GET ALL CLIENTI
         */
        $group->map(['GET', 'OPTIONS'], '/clienti', function (Request $request, Response $response) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            try {
                $clienti = Cliente::orderBy('nome')->get();
                return $response->withHeader('Content-Type', 'application/json')->withBody(new \Slim\Psr7\Stream(fopen('data://text/plain,' . json_encode($clienti, JSON_UNESCAPED_UNICODE), 'r')));
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['success' => false, 'error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 4. GET SINGLE CLIENTE
         */
        $group->map(['GET', 'OPTIONS'], '/clienti/{id}', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            try {
                $id = (int)$args['id'];
                $cliente = Cliente::with('progetti')->find($id);
                if (!$cliente) { return $response->withStatus(404); }
                $response->getBody()->write(json_encode($cliente));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 5. CREAZIONE CLIENTE
         */
        $group->map(['POST'], '/clienti', function (Request $request, Response $response) {
            try {
                $data = (array)$request->getParsedBody();
                $nome = trim($data['nome'] ?? '');
                if ($nome === '') { return $response->withStatus(400); }

                $cliente = null;
                \Illuminate\Database\Capsule\Manager::connection()->transaction(function () use ($data, $nome, &$cliente) {
                    $cliente = Cliente::create([
                        'nome' => $nome,
                        'attivo' => isset($data['attivo']) ? (int)$data['attivo'] : 1
                    ]);
                });

                $response->getBody()->write(json_encode(['success' => true, 'data' => $cliente]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 6. MODIFICA CLIENTE (aggiorna anche i progetti passati nel body)
         * Metodo: PUT
         * URL atteso: /api/clienti/{id}
         * Accetta payload JSON con chiave `progetti` che è un array di oggetti
         * Ogni progetto può essere aggiornato se ha `id`, oppure creato se nuovo
         * Il campo `attivo` viene forzato a intero (1/0)
         * Risposta: JSON {success: true, data: Cliente intero + sue relazioni figlie}
         */
        $group->map(['PUT'], '/clienti/{id}', function (Request $request, Response $response, array $args) {
            try {
                $id = (int)$args['id'];
                $cliente = Cliente::find($id);
                if (!$cliente) { return $response->withStatus(404); }

                $data = (array)$request->getParsedBody();

                // Eseguiamo in transaction per consistenza
                \Illuminate\Database\Capsule\Manager::connection()->transaction(function () use ($data, $cliente) {
                    // Campi cliente aggiornabili
                    $fieldsCliente = [
                        'nome','partita_iva','sede_legale','referente_operativo_nome',
                        'referente_operativo_email','referente_operativo_telefono','referente_amministrativo_email',
                        'note_commerciali','attivo'
                    ];

                    $updateCliente = [];
                    foreach ($fieldsCliente as $f) {
                        if (array_key_exists($f, $data)) {
                            $updateCliente[$f] = $f === 'attivo' ? (int)$data[$f] : $data[$f];
                        }
                    }

                    if (!empty($updateCliente)) {
                        $cliente->update($updateCliente);
                    }

                    // Logica Core per l'aggiornamento massivo delle commesse figlie passate dall'array di Vue
                    if (isset($data['progetti']) && is_array($data['progetti'])) {
                        foreach ($data['progetti'] as $p) {
                            $projData = [
                                'cliente_id' => $cliente->id,
                                'nome_progetto' => $p['nome_progetto'] ?? ($p['nome'] ?? null),
                                'descrizione' => $p['descrizione'] ?? '',
                                'attivo' => isset($p['attivo']) ? (int)$p['attivo'] : 1
                            ];

                            // Se possiede l'ID, la riga esisteva già -> UPDATE
                            if (!empty($p['id'])) {
                                $pr = Progetto::find((int)$p['id']);
                                if ($pr) {
                                    // Assicurati l'appartenenza cliente (impedisce assegnamenti a clienti incrociati hackerando il JSON)
                                    if ($pr->cliente_id !== $cliente->id) {
                                        $pr->cliente_id = $cliente->id;
                                    }
                                    $pr->update($projData);
                                }
                            } else {
                                // Riga appena aggiunta dal pulsante "Aggiungi Progetto" -> CREATE
                                Progetto::create($projData);
                            }
                        }
                    }
                });

                $result = Cliente::with('progetti')->find($cliente->id);
                $response->getBody()->write(json_encode(['success' => true, 'data' => $result]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['error' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

        /**
         * 7. TOGGLE STATO
         */
        $group->map(['PATCH', 'OPTIONS'], '/clienti/{id}/toggle', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            try {
                $id = (int)$args['id'];
                $cliente = Cliente::find($id);
                if (!$cliente) { return $response->withStatus(404); }
                $cliente->update(['attivo' => $cliente->attivo ? 0 : 1]);
                $response->getBody()->write(json_encode(['success' => true, 'data' => $cliente]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 8. ELIMINA CLIENTE
         * Metodo: DELETE
         * URL atteso: /api/clienti/{id}
         */
        $group->map(['DELETE'], '/clienti/{id}', function (Request $request, Response $response, array $args) {
            try {
                $id = (int)$args['id'];
                $cliente = Cliente::find($id);
                if (!$cliente) { return $response->withStatus(404); }
                $cliente->delete();
                $response->getBody()->write(json_encode(['success' => true]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 9. OPTIONS PREFLIGHT UNI-TASK
         */
        $group->options('/attivita-progetti/{id}', function (Request $request, Response $response) {
            return $response->withStatus(200);
        });

        /**
         * 10. MODIFICA TASK (PUT)
         * Metodo: PUT
         * URL atteso: /api/attivita-progetti/{id}
         * Logica: Aggiorna un task mirato dal calendario/resoconto.
         */
        $group->put('/attivita-progetti/{id}', function (Request $request, Response $response, array $args) {
            try {
                $id = (int)$args['id'];
                $entry = AttivitaProgetto::find($id);
                if (!$entry) { return $response->withStatus(404); }

                $data = (array)$request->getParsedBody();
                $entry->update($data);

                $response->getBody()->write(json_encode(['success' => true, 'data' => $entry]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 11. ELIMINA TASK (DELETE)
         * Metodo: DELETE
         * URL atteso: /api/attivita-progetti/{id}
         */
        $group->delete('/attivita-progetti/{id}', function (Request $request, Response $response, array $args) {
            try {
                $id = (int)$args['id'];
                $entry = AttivitaProgetto::find($id);
                if (!$entry) { return $response->withStatus(404); }
                $entry->delete();
                $response->getBody()->write(json_encode(['success' => true]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 12. GESTIONE AGGIORNA RUOLO UTENTE TEAM (PATCH)
         */
        $group->map(['PATCH', 'OPTIONS'], '/utenti/{id}/ruolo', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            try {
                $id = (int)$args['id'];
                $utente = User::find($id);
                if (!$utente) { return $response->withStatus(404); }

                $data = (array)$request->getParsedBody();
                if (isset($data['ruolo'])) {
                    $utente->update(['ruolo' => $data['ruolo']]);
                }

                $response->getBody()->write(json_encode(['success' => true, 'data' => $utente]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 13. LICENZIAMENTO / ELIMINAZIONE UTENTE TEAM (DELETE)
         */
        $group->map(['DELETE', 'OPTIONS'], '/utenti/{id}', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            try {
                $id = (int)$args['id'];
                $utente = User::find($id);
                if (!$utente) { return $response->withStatus(404); }
                $utente->delete();
                $response->getBody()->write(json_encode(['success' => true]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 14. REPORT SINGOLO UTENTE PER FILIALE HR (GET)
         */
        $group->map(['GET', 'OPTIONS'], '/attivita-progetti/utente/{id}', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') { return $response->withStatus(200); }
            $queryParams = $request->getQueryParams();
            $startDate = $queryParams['start'] ?? null; 
            $endDate = $queryParams['end'] ?? null;     

            try {
                $targetUserId = (int)$args['id'];
                $attivita = AttivitaProgetto::whereBetween('giorno', [$startDate, $endDate])->where('user_id', $targetUserId)->with(['cliente', 'progetto'])->get();
                $cartellini = Presenza::whereBetween('giorno', [$startDate, $endDate])->where('user_id', $targetUserId)->get();

                $mappaCartellini = [];
                foreach ($cartellini as $c) { $mappaCartellini[$c->user_id . '_' . $c->giorno] = $c; }

                $risultato = $attivita->map(function ($item) use ($mappaCartellini) {
                    $cartellino = $mappaCartellini[$item->user_id . '_' . $item->giorno] ?? null;
                    $item->orario_entrata = $cartellino ? $cartellino->entrata : null;
                    $item->orario_uscita = $cartellino ? $cartellino->uscita : null;
                    return $item;
                });

                $response->getBody()->write($risultato->toJson());
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                return $response->withStatus(500);
            }
        });

        /**
         * 🚀 AGGIORNAMENTO INQUADRAMENTO DIPENDENTE DA PARTE DELL'ADMIN (PUT)
         * Gestisce la modifica dell'inquadramento di un altro dipendente tramite il suo ID
         */
        $group->map(['PUT', 'OPTIONS'], '/utenti/{id}/anagrafica', function (Request $request, Response $response, array $args) {
            if ($request->getMethod() === 'OPTIONS') {
                return $response->withStatus(200);
            }

            if (session_status() === PHP_SESSION_NONE) { session_start(); }

            // 1. Controllo di sicurezza: l'utente che fa la richiesta è loggato ed è un Admin?
            $userIdLoggato = $_SESSION['user_id'] ?? null;
            $ruoloLoggato = $_SESSION['ruolo'] ?? 'dipendente';

            if (!$userIdLoggato || strtolower($ruoloLoggato) !== 'admin') {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Accesso negato: Privilegi di amministratore richiesti.']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(403);
            }

            // 2. Troviamo il dipendente di target passato nell'URL
            $targetUserId = (int)$args['id'];
            $utenteTarget = User::find($targetUserId);

            if (!$utenteTarget) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => 'Dipendente non trovato.']));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            // 3. Recuperiamo i dati passati dal frontend
            $data = (array)$request->getParsedBody();

            // L'admin può sovrascrivere l'inquadramento contrattuale
            $updateData = [
                'tipo_contratto' => $data['tipo_contratto'] ?? $utenteTarget->tipo_contratto,
                'ore_contratto_giorno' => isset($data['ore_contratto_giorno']) ? (int)$data['ore_contratto_giorno'] : $utenteTarget->ore_contratto_giorno,
            ];

            try {
                // Eseguiamo l'aggiornamento sfruttando il modello Eloquent sbloccato dal $fillable
                $utenteTarget->update($updateData);

                $response->getBody()->write(json_encode([
                    'success' => true, 
                    'message' => 'Inquadramento contrattuale del dipendente salvato con successo!',
                    'data' => $utenteTarget
                ]));
                return $response->withHeader('Content-Type', 'application/json');
            } catch (\Exception $e) {
                $response->getBody()->write(json_encode(['success' => false, 'message' => $e->getMessage()]));
                return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
            }
        });

    });

};