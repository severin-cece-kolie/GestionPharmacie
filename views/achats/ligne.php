<tr>
  <td><select name="lignes[<?= h($i) ?>][medicament_id]" aria-label="Médicament" required><option value="">Choisir</option><?php foreach ($products as $id => $nom): ?><option value="<?= h($id) ?>"<?= (string) $id === ($row['medicament_id'] ?? '') ? ' selected' : '' ?>><?= h($nom) ?></option><?php endforeach ?></select></td>
  <td><input type="text" name="lignes[<?= h($i) ?>][numero_lot]" value="<?= h($row['numero_lot'] ?? '') ?>" maxlength="60" aria-label="Numéro de lot" required></td>
  <td><input type="date" name="lignes[<?= h($i) ?>][date_expiration]" value="<?= h($row['date_expiration'] ?? '') ?>" aria-label="Expiration" required></td>
  <td><input type="number" name="lignes[<?= h($i) ?>][quantite]" value="<?= h($row['quantite'] ?? '') ?>" min="1" aria-label="Quantité" required></td>
  <td><input type="text" inputmode="decimal" name="lignes[<?= h($i) ?>][prix_achat]" value="<?= h($row['prix_achat'] ?? '') ?>" aria-label="Prix d'achat unitaire" required></td>
  <td><button class="btn btn-icon danger" type="button" data-remove aria-label="Retirer la ligne"><?= icon('trash') ?></button></td>
</tr>
