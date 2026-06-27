# Schema Presenze

```mermaid
graph TD
    %% INGRESSO
    A[Inizio: Login Utente] --> B{Autenticato?}
    B -- No --> A
    B -- Si --> C["Dashboard: Hub Centrale"]

    %% NAVIGAZIONE SIDEBAR
    subgraph Sidebar ["NAVIGAZIONE PRINCIPALE"]
        C --> D1["Modulo: PRESENZE"]
        C --> D2["Modulo: ISO"]
        C --> D3["Modulo: GESTIONE OFFERTE"]
        C --> D4["Modulo: MAGAZZINO"]
        C --> D5["Modulo: FATTURAZIONE"]
    end

    %% DETTAGLIO MODULO PRESENZE
    subgraph Modulo_Presenze ["DETTAGLIO REGISTRO PRESENZE"]
        D1 --> E["Visualizzazione Calendario (01-31)"]
        E --> E_Check{"Stato Giorno?"}
        E_Check -- Verde/Rosso/Grigio --> F{"Seleziona Giorno"}
        
        F --> G["Apertura Modulo Inserimento"]
        G --> H{"È 'Attività' (A)?"}
        
        H -- "Si" --> I["Cliente + Commessa + Sede + Ore"]
        H -- "No" --> L["Solo Ore + Note/Allegati"]
        
        I --> M["Validazione & Salvataggio (BOZZA)"]
        L --> M
        
        M --> N["Update UI (Quadratino diventa Verde)"]
    end

    %% APPROVAZIONE
    N --> P["Invio Periodo per Approvazione"]
    P --> Q{"Approvazione Admin?"}
    Q -- "No" --> G
    Q -- "Si" --> S["Stato: APPROVATO (Dato Blindato)"]

    %% CONNESSIONI TRA MODULI (Il Nesso Logico Professionale)
    D3 -.->|"Offerta Accettata -> Crea Commessa"| I
    S -.->|"Dati Certificati"| D2
    S -.->|"Ore per Fattura"| D5
    D4 -.->|"Costi Materiali"| I

   
```