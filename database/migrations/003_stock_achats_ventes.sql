-- Referentiels
CREATE TABLE categories (
    id INT IDENTITY(1,1) CONSTRAINT PK_categories PRIMARY KEY,
    nom NVARCHAR(80) NOT NULL CONSTRAINT UQ_categories_nom UNIQUE,
    description NVARCHAR(255) NULL
);
CREATE TABLE fournisseurs (
    id INT IDENTITY(1,1) CONSTRAINT PK_fournisseurs PRIMARY KEY,
    nom NVARCHAR(120) NOT NULL,
    telephone NVARCHAR(30) NULL,
    email NVARCHAR(150) NULL,
    adresse NVARCHAR(255) NULL,
    actif BIT NOT NULL CONSTRAINT DF_fournisseurs_actif DEFAULT 1
);
GO

-- Colonnes ajoutees aux tables existantes : toujours NULL ou avec une valeur par defaut.
ALTER TABLE medicaments ADD
    categorie_id INT NULL CONSTRAINT FK_medicaments_categories REFERENCES categories(id),
    seuil_alerte INT NOT NULL CONSTRAINT DF_medicaments_seuil DEFAULT 10 CONSTRAINT CK_medicaments_seuil CHECK (seuil_alerte >= 0),
    actif BIT NOT NULL CONSTRAINT DF_medicaments_actif DEFAULT 1;
ALTER TABLE ventes ADD
    statut VARCHAR(10) NOT NULL CONSTRAINT DF_ventes_statut DEFAULT 'validee' CONSTRAINT CK_ventes_statut CHECK (statut IN ('validee', 'annulee')),
    utilisateur_id INT NULL CONSTRAINT FK_ventes_utilisateurs REFERENCES utilisateurs(id),
    jeton CHAR(32) NULL,
    annulee_le DATETIME2(0) NULL,
    annulee_par INT NULL CONSTRAINT FK_ventes_annulee_par REFERENCES utilisateurs(id),
    motif_annulation NVARCHAR(255) NULL;
GO

-- Achats
CREATE TABLE achats (
    id INT IDENTITY(1,1) CONSTRAINT PK_achats PRIMARY KEY,
    fournisseur_id INT NOT NULL CONSTRAINT FK_achats_fournisseurs REFERENCES fournisseurs(id),
    numero_facture NVARCHAR(60) NULL,
    date_achat DATE NOT NULL,
    statut VARCHAR(10) NOT NULL CONSTRAINT DF_achats_statut DEFAULT 'recu' CONSTRAINT CK_achats_statut CHECK (statut IN ('recu', 'annule')),
    utilisateur_id INT NOT NULL CONSTRAINT FK_achats_utilisateurs REFERENCES utilisateurs(id),
    jeton CHAR(32) NULL,
    motif_annulation NVARCHAR(255) NULL,
    cree_le DATETIME2(0) NOT NULL
);

-- Lots : le stock reel. medicaments.quantite reste egal a la somme des lots.
CREATE TABLE lots (
    id INT IDENTITY(1,1) CONSTRAINT PK_lots PRIMARY KEY,
    medicament_id INT NOT NULL CONSTRAINT FK_lots_medicaments REFERENCES medicaments(id),
    numero_lot NVARCHAR(60) NOT NULL,
    date_expiration DATE NOT NULL,
    quantite INT NOT NULL CONSTRAINT CK_lots_quantite CHECK (quantite >= 0),
    -- NULL = cout inconnu (stock anterieur a la gestion des lots).
    prix_achat DECIMAL(18,2) NULL CONSTRAINT CK_lots_prix CHECK (prix_achat >= 0),
    achat_id INT NULL CONSTRAINT FK_lots_achats REFERENCES achats(id),
    cree_le DATETIME2(0) NOT NULL
);
CREATE TABLE achat_lignes (
    id INT IDENTITY(1,1) CONSTRAINT PK_achat_lignes PRIMARY KEY,
    achat_id INT NOT NULL CONSTRAINT FK_achat_lignes_achats REFERENCES achats(id),
    medicament_id INT NOT NULL CONSTRAINT FK_achat_lignes_medicaments REFERENCES medicaments(id),
    lot_id INT NOT NULL CONSTRAINT FK_achat_lignes_lots REFERENCES lots(id),
    quantite INT NOT NULL CONSTRAINT CK_achat_lignes_quantite CHECK (quantite > 0),
    prix_achat DECIMAL(18,2) NOT NULL CONSTRAINT CK_achat_lignes_prix CHECK (prix_achat >= 0)
);
CREATE TABLE mouvements_stock (
    id BIGINT IDENTITY(1,1) CONSTRAINT PK_mouvements_stock PRIMARY KEY,
    medicament_id INT NOT NULL CONSTRAINT FK_mouvements_medicaments REFERENCES medicaments(id),
    lot_id INT NOT NULL CONSTRAINT FK_mouvements_lots REFERENCES lots(id),
    type VARCHAR(20) NOT NULL CONSTRAINT CK_mouvements_type CHECK (type IN
        ('initial', 'achat', 'annulation_achat', 'vente', 'annulation_vente', 'retour', 'inventaire', 'perte', 'peremption')),
    quantite INT NOT NULL,
    motif NVARCHAR(255) NULL,
    reference_id INT NULL,
    utilisateur_id INT NULL CONSTRAINT FK_mouvements_utilisateurs REFERENCES utilisateurs(id),
    cree_le DATETIME2(0) NOT NULL
);

-- Lots servis pour chaque ligne de vente.
CREATE TABLE vente_medicament_lots (
    id INT IDENTITY(1,1) CONSTRAINT PK_vente_medicament_lots PRIMARY KEY,
    vente_medicament_id INT NOT NULL CONSTRAINT FK_vml_vente_medicaments REFERENCES vente_medicaments(id),
    lot_id INT NOT NULL CONSTRAINT FK_vml_lots REFERENCES lots(id),
    quantite INT NOT NULL CONSTRAINT CK_vml_quantite CHECK (quantite > 0),
    quantite_retournee INT NOT NULL CONSTRAINT DF_vml_retournee DEFAULT 0,
    quantite_restockee INT NOT NULL CONSTRAINT DF_vml_restockee DEFAULT 0,
    prix_achat DECIMAL(18,2) NULL,
    CONSTRAINT CK_vml_retours CHECK (quantite_retournee BETWEEN 0 AND quantite AND quantite_restockee BETWEEN 0 AND quantite_retournee)
);

-- Chaque encaissement ou remboursement. ventes.montant_paye reste egal a leur somme.
CREATE TABLE paiements (
    id INT IDENTITY(1,1) CONSTRAINT PK_paiements PRIMARY KEY,
    vente_id INT NOT NULL CONSTRAINT FK_paiements_ventes REFERENCES ventes(id),
    type VARCHAR(20) NOT NULL CONSTRAINT CK_paiements_type CHECK (type IN ('reprise', 'encaissement', 'remboursement')),
    mode VARCHAR(20) NOT NULL CONSTRAINT CK_paiements_mode CHECK (mode IN ('especes', 'mobile_money', 'carte', 'cheque', 'virement', 'non_precise')),
    montant DECIMAL(18,2) NOT NULL,
    utilisateur_id INT NULL CONSTRAINT FK_paiements_utilisateurs REFERENCES utilisateurs(id),
    cree_le DATETIME2(0) NOT NULL,
    CONSTRAINT CK_paiements_signe CHECK ((type = 'remboursement' AND montant < 0) OR (type <> 'remboursement' AND montant > 0))
);
CREATE TABLE retours (
    id INT IDENTITY(1,1) CONSTRAINT PK_retours PRIMARY KEY,
    vente_id INT NOT NULL CONSTRAINT FK_retours_ventes REFERENCES ventes(id),
    motif NVARCHAR(255) NOT NULL,
    montant_rembourse DECIMAL(18,2) NOT NULL CONSTRAINT CK_retours_montant CHECK (montant_rembourse >= 0),
    utilisateur_id INT NOT NULL CONSTRAINT FK_retours_utilisateurs REFERENCES utilisateurs(id),
    cree_le DATETIME2(0) NOT NULL
);
CREATE TABLE retour_lignes (
    id INT IDENTITY(1,1) CONSTRAINT PK_retour_lignes PRIMARY KEY,
    retour_id INT NOT NULL CONSTRAINT FK_retour_lignes_retours REFERENCES retours(id),
    vente_medicament_id INT NOT NULL CONSTRAINT FK_retour_lignes_vm REFERENCES vente_medicaments(id),
    quantite INT NOT NULL CONSTRAINT CK_retour_lignes_quantite CHECK (quantite > 0),
    remis_en_stock BIT NOT NULL
);
CREATE TABLE depenses (
    id INT IDENTITY(1,1) CONSTRAINT PK_depenses PRIMARY KEY,
    type VARCHAR(30) NOT NULL,
    libelle NVARCHAR(150) NOT NULL,
    montant DECIMAL(18,2) NOT NULL CONSTRAINT CK_depenses_montant CHECK (montant > 0),
    date_depense DATE NOT NULL,
    statut VARCHAR(10) NOT NULL CONSTRAINT DF_depenses_statut DEFAULT 'validee' CONSTRAINT CK_depenses_statut CHECK (statut IN ('validee', 'annulee')),
    motif_annulation NVARCHAR(255) NULL,
    utilisateur_id INT NOT NULL CONSTRAINT FK_depenses_utilisateurs REFERENCES utilisateurs(id),
    cree_le DATETIME2(0) NOT NULL
);
GO

-- Index
CREATE UNIQUE INDEX UQ_ventes_jeton ON ventes (jeton) WHERE jeton IS NOT NULL;
CREATE UNIQUE INDEX UQ_achats_jeton ON achats (jeton) WHERE jeton IS NOT NULL;
CREATE INDEX IX_medicaments_nom ON medicaments (nom);
CREATE INDEX IX_clients_nom ON clients (nom);
CREATE INDEX IX_ventes_client ON ventes (client_id);
CREATE INDEX IX_ventes_date ON ventes (date_vente);
CREATE INDEX IX_vente_medicaments_vente ON vente_medicaments (vente_id);
CREATE INDEX IX_vente_medicaments_medicament ON vente_medicaments (medicament_id);
CREATE INDEX IX_lots_medicament ON lots (medicament_id, date_expiration) INCLUDE (quantite);
CREATE INDEX IX_lots_expiration ON lots (date_expiration) WHERE quantite > 0;
CREATE INDEX IX_achat_lignes_achat ON achat_lignes (achat_id);
CREATE INDEX IX_achats_fournisseur ON achats (fournisseur_id);
CREATE INDEX IX_mouvements_medicament ON mouvements_stock (medicament_id, id);
CREATE INDEX IX_mouvements_lot ON mouvements_stock (lot_id);
CREATE INDEX IX_vml_ligne ON vente_medicament_lots (vente_medicament_id);
CREATE INDEX IX_vml_lot ON vente_medicament_lots (lot_id);
CREATE INDEX IX_paiements_vente ON paiements (vente_id);
CREATE INDEX IX_paiements_date ON paiements (cree_le);
CREATE INDEX IX_retours_vente ON retours (vente_id);
CREATE INDEX IX_retour_lignes_vm ON retour_lignes (vente_medicament_id);
CREATE INDEX IX_depenses_date ON depenses (date_depense);
GO

-- Reprise : le stock existant devient un lot « INITIAL », sans inventer de prix d'achat.
INSERT INTO lots (medicament_id, numero_lot, date_expiration, quantite, prix_achat, achat_id, cree_le)
SELECT id, N'INITIAL', date_expiration, quantite, NULL, NULL, SYSDATETIME()
FROM medicaments WHERE quantite > 0;

INSERT INTO mouvements_stock (medicament_id, lot_id, type, quantite, motif, cree_le)
SELECT medicament_id, id, 'initial', quantite, N'Reprise du stock existant', cree_le
FROM lots;

-- Reprise : chaque montant deja paye devient un paiement, a la date de la vente.
INSERT INTO paiements (vente_id, type, mode, montant, cree_le)
SELECT id, 'reprise', 'non_precise', montant_paye, date_vente
FROM ventes WHERE montant_paye > 0;
GO

-- Definition unique des totaux d'une vente.
CREATE VIEW vue_ventes AS
SELECT v.id, v.client_id, v.date_vente, v.statut, v.utilisateur_id, v.montant_paye,
       v.annulee_le, v.annulee_par, v.motif_annulation,
       t.total_brut, t.total_retours, t.nombre_articles,
       t.total_brut - t.total_retours AS total_net,
       CASE WHEN v.statut = 'annulee' OR t.total_brut - t.total_retours <= v.montant_paye THEN 0
            ELSE t.total_brut - t.total_retours - v.montant_paye END AS reste,
       CASE WHEN v.statut = 'annulee' THEN 'annulee'
            WHEN v.montant_paye >= t.total_brut - t.total_retours THEN 'payee'
            WHEN v.montant_paye > 0 THEN 'partielle'
            ELSE 'impayee' END AS etat
FROM ventes v
CROSS APPLY (
    SELECT ISNULL(SUM(CAST(vm.quantite AS DECIMAL(18,0)) * vm.prix_unitaire), 0) AS total_brut,
           ISNULL(SUM(ISNULL(r.quantite, 0) * vm.prix_unitaire), 0) AS total_retours,
           ISNULL(SUM(vm.quantite - ISNULL(r.quantite, 0)), 0) AS nombre_articles
    FROM vente_medicaments vm
    OUTER APPLY (
        SELECT CAST(SUM(rl.quantite) AS DECIMAL(18,0)) AS quantite
        FROM retour_lignes rl WHERE rl.vente_medicament_id = vm.id
    ) r
    WHERE vm.vente_id = v.id
) t;
GO
