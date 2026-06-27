-- --------------------------------------------------------
-- FILE: schema.sql
-- STRUTTURA REALE DEL DATABASE "registro_presenze"
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `registro_presenze` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `registro_presenze`;

-- 1. TABELLA UTENTI
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `ruolo` varchar(20) NOT NULL DEFAULT 'DIPENDENTE',
  `nome` varchar(100) DEFAULT NULL,
  `cognome` varchar(100) DEFAULT NULL,
  `codice_fiscale` varchar(16) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `iban` varchar(34) DEFAULT NULL,
  `tipo_contratto` varchar(50) DEFAULT NULL,
  `ore_contratto_giorno` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. TABELLA CLIENTI
CREATE TABLE IF NOT EXISTS `clienti` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nome` varchar(255) NOT NULL,
  `attivo` tinyint(1) NOT NULL DEFAULT 1,
  `partita_iva` varchar(255) DEFAULT NULL,
  `sede_legale` varchar(255) DEFAULT NULL,
  `referente_operativo_nome` varchar(255) DEFAULT NULL,
  `referente_operativo_email` varchar(255) DEFAULT NULL,
  `referente_operativo_telefono` varchar(255) DEFAULT NULL,
  `referente_amministrativo_email` varchar(255) DEFAULT NULL,
  `note_commerciali` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. TABELLA PROGETTI
CREATE TABLE IF NOT EXISTS `progetti` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `nome_progetto` varchar(255) NOT NULL,
  `attivo` tinyint(4) NOT NULL DEFAULT 1,
  `descrizione` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. TABELLA PRESENZE
CREATE TABLE IF NOT EXISTS `presenze` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `giorno` date NOT NULL,
  `entrata` time NOT NULL,
  `uscita` time DEFAULT NULL,
  `stato_approvazione` varchar(20) NOT NULL DEFAULT 'IN_ATTESA',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. TABELLA ATTIVITÀ PROGETTI
CREATE TABLE IF NOT EXISTS `attivita_progetti` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `giorno` date NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `progetto_id` int(11) DEFAULT NULL,
  `ore_lavorate` decimal(4,2) NOT NULL,
  `note` text DEFAULT NULL,
  `tipo` varchar(50) NOT NULL,
  `sede` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL,
  `updated_at` timestamp NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;