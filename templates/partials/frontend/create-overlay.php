  <dialog id="flz-akut-create-dialog" aria-labelledby="new-shift-title">
    <form id="flz-akut-create">
      <h2 id="new-shift-title"><?php p($l->t('Offene Schichten aufnehmen')); ?></h2>
      <div class="table-scroll flz-table-wrap"><table id="flz-akut-create-table" class="flz-table"><thead><tr><th><?php p($l->t('ASN-Team')); ?></th><th><?php p($l->t('Datum')); ?></th><th><?php p($l->t('Von')); ?></th><th><?php p($l->t('Bis')); ?></th><th><?php p($l->t('Kommentar')); ?></th><th><span class="hidden-visually"><?php p($l->t('Zeile entfernen')); ?></span></th></tr></thead><tbody id="flz-akut-create-rows"></tbody></table></div>
      <div class="button-row flz-buttonset">
        <button type="button" id="flz-akut-add-row"><?php p($l->t('+ Zeile hinzufügen')); ?></button>
        <button type="submit"><?php p($l->t('Schichten aufnehmen')); ?></button>
        <button type="button" id="flz-akut-close-create"><?php p($l->t('Schließen')); ?></button>
      </div>
