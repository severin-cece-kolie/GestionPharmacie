-- Certaines bases contiennent deja des tables « utilisateurs » et « fournisseurs » d'une version
-- intermediaire, de structure differente. Elles sont conservees intactes, lignes comprises, sous
-- le nom « ..._ancien ». Sans effet sur les autres bases : la structure est verifiee avant tout.
IF COL_LENGTH('dbo.fournisseurs', 'date_ajout') IS NOT NULL
   AND EXISTS (SELECT 1 FROM sys.partitions WHERE object_id = OBJECT_ID('dbo.fournisseurs') AND index_id IN (0, 1) AND rows > 0)
    THROW 50001, N'La table fournisseurs existante contient des lignes : leur reprise doit etre preparee avant la migration.', 1;
GO

DECLARE @tables TABLE (nom SYSNAME);
IF COL_LENGTH('dbo.utilisateurs', 'nom_utilisateur') IS NOT NULL INSERT INTO @tables VALUES ('utilisateurs');
IF COL_LENGTH('dbo.fournisseurs', 'date_ajout') IS NOT NULL INSERT INTO @tables VALUES ('fournisseurs');

DECLARE @sql NVARCHAR(MAX) = N'';
-- Les noms de contraintes sont uniques dans la base : ils sont liberes aussi.
SELECT @sql += N'EXEC sp_rename N''dbo.' + REPLACE(QUOTENAME(o.name), '''', '''''') + N''', N'''
    + REPLACE(LEFT(o.name, 120), '''', '''''') + N'_ancien'', ''OBJECT'';'
FROM sys.objects o
INNER JOIN @tables t ON o.parent_object_id = OBJECT_ID('dbo.' + t.nom)
WHERE o.type IN ('PK', 'UQ', 'F', 'C', 'D');
SELECT @sql += N'EXEC sp_rename N''dbo.' + nom + N''', N''' + nom + N'_ancien'', ''OBJECT'';' FROM @tables;
EXEC sp_executesql @sql;
GO
