# ⏱️ Registro Presenze Smart - Dashboard Generica (MVP)

Questo progetto rappresenta un'applicazione gestionale per il monitoraggio delle presenze e la rendicontazione delle commesse aziendali, interamente ideata, personalizzata e strutturata come **progetto di fine tirocinio**. 

L'obiettivo principale è stato la transizione di un'interfaccia aziendale rigida verso un'architettura **completamente responsive**, introducendo logiche di controllo incrociato tra ore di presenza e ore lavorate sui singoli task.

## 🚀 Funzionalità Principali Sviluppate

- **Interfaccia Mobile-First:** Ottimizzazione completa del layout. La barra laterale desktop (`<aside>`) si trasforma in un menu a comparsa dinamico (**Slide-over Drawer / Overlay**) su schermi smartphone, garantendo il 100% della leggibilità senza schiacciare i moduli core.
- **Pannello Gestione Operatore:** Messaggio di benvenuto dinamico basato sull'utente loggato e predisposizione per i flussi di timbratura (Entrata/Uscita).
- **Rendicontazione Attività:** Struttura per il tracciamento dei task giornalieri, ore lavorate, sedi (Sede/Smart Working) e clienti associati.
- **Tematizzazione Avanzata:** Supporto nativo per il cambio tema Dark/Light.

## 🎛️ Tech Stack

- **Framework:** [Vue.js 3](https://vuejs.org/) (Composition API)
- **UI Component Library:** [PrimeVue](https://primevue.org/)
- **Design & Responsiveness:** [TailwindCSS v4](https://tailwindcss.com/)
- **Build Tool:** [Vite](https://vitejs.dev/)
- **Database Relazionale:** MySQL (Schema strutturale incluso)

## 📊 Architettura del Database

La struttura del database è isolata in modalità sicura all'interno della cartella `/database` per consentire un setup locale immediato protetto da dati sensibili:
- `schema.sql`: Contiene i comandi di creazione delle tabelle relazionali (`users`, `presenze`, `attivita_progetti`, `clienti`, `progetti`).
- `seed.sql`: Script con dati fittizi e operatori di test per popolare istantaneamente la plancia e testare i filtri.

## 🛠️ Installazione e Setup Locale

1. **Clona questo repository sul tuo computer:**
   ```bash
   git clone [https://github.com/IL_TUO_USERNAME/IL_TUO_REPOSITORIO.git](https://github.com/IL_TUO_USERNAME/IL_TUO_REPOSITORIO.git)
   cd 20260430_registro_presenze
   