

USE master;
GO

CREATE DATABASE GestionPharmacie;
GO

CREATE LOGIN Diddy WITH PASSWORD = 'Diddy1234';
GO

USE GestionPharmacie;
GO

CREATE USER Diddy FOR LOGIN Diddy;
GO

ALTER ROLE db_owner ADD MEMBER Diddy;
GO

CREATE TABLE medicaments (
    id INT IDENTITY(1,1) PRIMARY KEY,
    nom NVARCHAR(150) NOT NULL,
    prix DECIMAL(10,2) NOT NULL,
    quantite INT NOT NULL,
    date_expiration DATE NOT NULL,

    CONSTRAINT CK_medicaments_prix
        CHECK (prix >= 0),

    CONSTRAINT CK_medicaments_quantite
        CHECK (quantite >= 0)
);
GO

CREATE TABLE clients (
    id INT IDENTITY(1,1) PRIMARY KEY,
    nom NVARCHAR(100) NOT NULL,
    telephone NVARCHAR(30) NOT NULL
);
GO

CREATE TABLE ventes (
    id INT IDENTITY(1,1) PRIMARY KEY,
    client_id INT NOT NULL,
    date_vente DATETIME NOT NULL,
    montant_paye DECIMAL(10,2) NOT NULL DEFAULT 0,

    CONSTRAINT FK_ventes_clients
        FOREIGN KEY (client_id) REFERENCES clients(id),

    CONSTRAINT CK_ventes_montant
        CHECK (montant_paye >= 0)
);
GO

CREATE TABLE vente_medicaments (
    id INT IDENTITY(1,1) PRIMARY KEY,
    vente_id INT NOT NULL,
    medicament_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,

    CONSTRAINT FK_vente_medicaments_ventes
        FOREIGN KEY (vente_id) REFERENCES ventes(id),

    CONSTRAINT FK_vente_medicaments_medicaments
        FOREIGN KEY (medicament_id) REFERENCES medicaments(id),

    CONSTRAINT CK_vente_medicaments_quantite
        CHECK (quantite > 0),

    CONSTRAINT CK_vente_medicaments_prix
        CHECK (prix_unitaire >= 0)
);
GO
