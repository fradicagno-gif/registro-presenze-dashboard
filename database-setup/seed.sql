-- --------------------------------------------------------
-- FILE: seed.sql
-- DATI FITTIZI ADATTATI AL TUO SITO DI PORTFOLIO
-- --------------------------------------------------------

USE `registro_presenze`;

-- Utenti di Test
INSERT INTO `users` (`id`, `username`, `password`, `ruolo`, `nome`, `cognome`, `codice_fiscale`, `email`, `tipo_contratto`, `ore_contratto_giorno`, `created_at`, `updated_at`) VALUES
(1, 'francesco', 'password_hash_1', 'ADMIN', 'Francesco', 'Tirocinante', 'FRNSVP00A01H501U', 'francesco@example.com', 'Tirocinio', 8, NOW(), NOW()),
(2, 'mario_rossi', 'password_hash_2', 'DIPENDENTE', 'Mario', 'Rossi', 'RSSMRA80A01H501Z', 'mario.rossi@example.com', 'Full-Time', 8, NOW(), NOW());

-- Clienti di Test
INSERT INTO `clienti` (`id`, `nome`, `attivo`, `partita_iva`, `created_at`, `updated_at`) VALUES
(1, 'Sysman Progetti & Servizi', 1, '12345678901', NOW(), NOW()),
(2, 'Cliente Alpha S.r.l.', 1, '98765432102', NOW(), NOW());

-- Progetti di Test
INSERT INTO `progetti` (`id`, `cliente_id`, `nome_progetto`, `attivo`, `descrizione`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sviluppo Portale Interno Presenze', 1, 'Sviluppo MVP con Vue 3 e Tailwind', NOW(), NOW()),
(2, 2, 'Manutenzione Infrastruttura Cloud', 1, 'Ottimizzazione query e server', NOW(), NOW());

-- Timbrature Presenze (Con i tuoi campi reali: entrata, uscita, stato_approvazione)
INSERT INTO `presenze` (`id`, `user_id`, `giorno`, `entrata`, `uscita`, `stato_approvazione`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-06-22', '09:00:00', '18:00:00', 'APPROVATO', NOW(), NOW()),
(2, 1, '2026-06-23', '08:45:00', '12:20:53', 'IN_ATTESA', NOW(), NOW()),
(3, 2, '2026-06-22', '08:30:00', '17:30:00', 'APPROVATO', NOW(), NOW());

-- Attività Commesse (Con i tuoi campi reali: ore_lavorate, tipo, sede)
INSERT INTO `attivita_progetti` (`user_id`, `giorno`, `cliente_id`, `progetto_id`, `ore_lavorate`, `note`, `tipo`, `sede`, `created_at`, `updated_at`) VALUES
(1, '2026-06-22', 1, 1, 8.00, 'Refactoring responsive layout menu hamburger e overlay', 'Sviluppo Frontend', 'Sede Principale', NOW(), NOW()),
(1, '2026-06-23', 1, 1, 3.50, 'Setup architettura tabelle database per setup GitHub', 'Documentazione', 'Sede Principale', NOW(), NOW());