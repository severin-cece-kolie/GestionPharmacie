<section class="panel narrow">
  <form class="panel-body" method="post" action="<?= h(url($meta['page'], $row === null ? ['action' => 'create'] : ['action' => 'edit', 'id' => $row['id']])) ?>">
    <?= csrfField() ?><?= $fieldsHtml ?>
    <?php if ($archivable && $row !== null): ?><div class="field"><label class="check"><input type="checkbox" name="actif" value="1"<?= (int) $values['actif'] ? ' checked' : '' ?>> Actif (décochez pour archiver sans supprimer)</label></div><?php endif ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Enregistrer</button><a class="btn" href="<?= h(url($meta['page'])) ?>">Annuler</a></div>
  </form>
</section>
