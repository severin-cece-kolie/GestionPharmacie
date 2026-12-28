CREATE TABLE roles (
    id INT IDENTITY(1,1) CONSTRAINT PK_roles PRIMARY KEY,
    code VARCHAR(30) NOT NULL CONSTRAINT UQ_roles_code UNIQUE,
    nom NVARCHAR(60) NOT NULL
);
CREATE TABLE role_permissions (
    role_id INT NOT NULL CONSTRAINT FK_role_permissions_roles REFERENCES roles(id),
    permission VARCHAR(60) NOT NULL,
    CONSTRAINT PK_role_permissions PRIMARY KEY (role_id, permission)
);
CREATE TABLE employes (
    id INT IDENTITY(1,1) CONSTRAINT PK_employes PRIMARY KEY,
    nom NVARCHAR(100) NOT NULL,
    fonction NVARCHAR(80) NOT NULL,
    telephone NVARCHAR(30) NULL,
    email NVARCHAR(150) NULL,
    date_embauche DATE NULL,
    actif BIT NOT NULL CONSTRAINT DF_employes_actif DEFAULT 1
);
CREATE TABLE utilisateurs (
    id INT IDENTITY(1,1) CONSTRAINT PK_utilisateurs PRIMARY KEY,
    nom NVARCHAR(100) NOT NULL,
    identifiant NVARCHAR(60) NOT NULL CONSTRAINT UQ_utilisateurs_identifiant UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role_id INT NOT NULL CONSTRAINT FK_utilisateurs_roles REFERENCES roles(id),
    employe_id INT NULL CONSTRAINT FK_utilisateurs_employes REFERENCES employes(id),
    actif BIT NOT NULL CONSTRAINT DF_utilisateurs_actif DEFAULT 1,
    doit_changer_mdp BIT NOT NULL CONSTRAINT DF_utilisateurs_mdp DEFAULT 1,
    -- Incrementee pour invalider les sessions ouvertes (changement de mot de passe, de role...).
    version_session INT NOT NULL CONSTRAINT DF_utilisateurs_version DEFAULT 1,
    derniere_connexion DATETIME2(0) NULL,
    cree_le DATETIME2(0) NOT NULL CONSTRAINT DF_utilisateurs_cree DEFAULT SYSDATETIME()
);
CREATE TABLE tentatives_connexion (
    id INT IDENTITY(1,1) CONSTRAINT PK_tentatives PRIMARY KEY,
    identifiant NVARCHAR(60) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    cree_le DATETIME2(0) NOT NULL
);
CREATE INDEX IX_tentatives_date ON tentatives_connexion (cree_le) INCLUDE (identifiant, ip);
CREATE TABLE audit_log (
    id BIGINT IDENTITY(1,1) CONSTRAINT PK_audit_log PRIMARY KEY,
    utilisateur_id INT NULL,
    identifiant NVARCHAR(60) NULL,
    action VARCHAR(60) NOT NULL,
    entite VARCHAR(40) NULL,
    entite_id INT NULL,
    details NVARCHAR(MAX) NULL,
    ip VARCHAR(45) NULL,
    cree_le DATETIME2(0) NOT NULL
);
CREATE INDEX IX_audit_log_date ON audit_log (cree_le DESC);
CREATE TABLE parametres (
    cle VARCHAR(60) NOT NULL CONSTRAINT PK_parametres PRIMARY KEY,
    valeur NVARCHAR(500) NOT NULL
);
GO

INSERT INTO roles (code, nom) VALUES
    ('administrateur', N'Administrateur'),
    ('pharmacien', N'Pharmacien'),
    ('caissier', N'Caissier'),
    ('magasinier', N'Magasinier');

-- L'administrateur a tous les droits par construction : aucune ligne necessaire.
INSERT INTO role_permissions (role_id, permission)
SELECT r.id, p.permission
FROM roles r
INNER JOIN (VALUES
    ('pharmacien', 'medicaments.voir'), ('pharmacien', 'medicaments.gerer'), ('pharmacien', 'medicaments.supprimer'),
    ('pharmacien', 'categories.gerer'), ('pharmacien', 'fournisseurs.voir'), ('pharmacien', 'fournisseurs.gerer'),
    ('pharmacien', 'clients.voir'), ('pharmacien', 'clients.gerer'), ('pharmacien', 'clients.supprimer'),
    ('pharmacien', 'achats.voir'), ('pharmacien', 'achats.creer'), ('pharmacien', 'achats.annuler'),
    ('pharmacien', 'stocks.voir'), ('pharmacien', 'stocks.ajuster'),
    ('pharmacien', 'ventes.voir'), ('pharmacien', 'ventes.creer'), ('pharmacien', 'ventes.annuler'),
    ('pharmacien', 'ventes.encaisser'), ('pharmacien', 'retours.creer'),
    ('pharmacien', 'depenses.voir'), ('pharmacien', 'depenses.gerer'), ('pharmacien', 'rapports.voir'),
    ('caissier', 'medicaments.voir'), ('caissier', 'clients.voir'), ('caissier', 'clients.gerer'),
    ('caissier', 'ventes.voir'), ('caissier', 'ventes.creer'), ('caissier', 'ventes.encaisser'),
    ('magasinier', 'medicaments.voir'), ('magasinier', 'medicaments.gerer'), ('magasinier', 'categories.gerer'),
    ('magasinier', 'fournisseurs.voir'), ('magasinier', 'fournisseurs.gerer'),
    ('magasinier', 'achats.voir'), ('magasinier', 'achats.creer'),
    ('magasinier', 'stocks.voir'), ('magasinier', 'stocks.ajuster')
) AS p(code, permission) ON p.code = r.code;
GO
