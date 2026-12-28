-- GestionPharmacie : creation de la base et des comptes SQL (SQL Server).
--
-- A executer une seule fois, en administrateur. Les tables sont ensuite creees
-- par :  php bin/migrate.php
--
-- Remplacez les deux mots de passe AVANT l'execution. Ne les enregistrez pas dans Git.
-- Base deja installee : ne lancez que les parties manquantes (voir docs/03-INSTALLATION.md).

USE master;
GO

IF DB_ID('GestionPharmacie') IS NULL
    CREATE DATABASE GestionPharmacie;
GO

-- Compte de l'application : lecture et ecriture des donnees, sans droit sur la structure.
CREATE LOGIN pharmacie_app WITH PASSWORD = 'REMPLACEZ-MOI-1';
-- Compte de migration : utilise uniquement par bin/migrate.php.
CREATE LOGIN pharmacie_migration WITH PASSWORD = 'REMPLACEZ-MOI-2';
GO

USE GestionPharmacie;
GO

CREATE USER pharmacie_app FOR LOGIN pharmacie_app;
ALTER ROLE db_datareader ADD MEMBER pharmacie_app;
ALTER ROLE db_datawriter ADD MEMBER pharmacie_app;

CREATE USER pharmacie_migration FOR LOGIN pharmacie_migration;
ALTER ROLE db_owner ADD MEMBER pharmacie_migration;
GO

-- Apres « php bin/migrate.php », rendez le journal d'audit non modifiable :
--   DENY UPDATE, DELETE ON dbo.audit_log TO pharmacie_app;
