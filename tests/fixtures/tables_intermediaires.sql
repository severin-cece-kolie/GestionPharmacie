-- Tables ajoutees a la main dans une base existante (structure relevee le 28/12/2026).
CREATE TABLE fournisseurs (
    id INT IDENTITY(1,1) CONSTRAINT PK_fournisseurs PRIMARY KEY, nom NVARCHAR(150) NOT NULL, telephone NVARCHAR(30) NOT NULL,
    email NVARCHAR(100) NULL, adresse NVARCHAR(255) NULL, date_ajout DATETIME NOT NULL DEFAULT GETDATE(), statut NVARCHAR(20) NOT NULL DEFAULT 'actif'
);
CREATE TABLE utilisateurs (
    id INT IDENTITY(1,1) CONSTRAINT PK_utilisateurs PRIMARY KEY, nom_complet NVARCHAR(150) NOT NULL,
    nom_utilisateur NVARCHAR(50) NOT NULL CONSTRAINT UQ_utilisateurs_identifiant UNIQUE, email NVARCHAR(100) NOT NULL UNIQUE,
    mot_de_passe NVARCHAR(255) NOT NULL, photo_profil NVARCHAR(255) NULL, role NVARCHAR(20) NOT NULL CHECK (role <> ''),
    date_creation DATETIME NOT NULL DEFAULT GETDATE(), derniere_connexion DATETIME NULL
);
CREATE TABLE approvisionnements (
    id INT IDENTITY(1,1) PRIMARY KEY, fournisseur_id INT NOT NULL REFERENCES fournisseurs(id), medicament_id INT NOT NULL REFERENCES medicaments(id),
    quantite_recue INT NOT NULL, prix_achat DECIMAL(10,2) NOT NULL, date_approvisionnement DATETIME NOT NULL, numero_reference NVARCHAR(50) NULL,
    utilisateur_id INT NULL REFERENCES utilisateurs(id)
);
CREATE TABLE factures (
    id INT IDENTITY(1,1) PRIMARY KEY, vente_id INT NOT NULL REFERENCES ventes(id), numero_facture NVARCHAR(50) NOT NULL UNIQUE,
    date_generation DATETIME NOT NULL, chemin_fichier NVARCHAR(255) NULL
);
CREATE TABLE logs_activite (
    id INT IDENTITY(1,1) PRIMARY KEY, utilisateur_id INT NULL REFERENCES utilisateurs(id), action NVARCHAR(100) NOT NULL,
    description NVARCHAR(500) NULL, date_action DATETIME NOT NULL, ip_adresse NVARCHAR(45) NULL
);
INSERT INTO utilisateurs (nom_complet, nom_utilisateur, email, mot_de_passe, role) VALUES (N'Ancien compte', 'ancien', 'a@example.test', 'empreinte', 'admin');
