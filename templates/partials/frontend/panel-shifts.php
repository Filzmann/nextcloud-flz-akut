      <div class="button-row flz-buttonset">
        <button type="button" id="flz-akut-mail-sent"><?php p($l->t('Mail versendet')); ?></button>
        <button type="button" id="flz-akut-mail-copy"><?php p($l->t('In Zwischenablage kopieren')); ?></button>
        <button type="button" id="flz-akut-mail-close"><?php p($l->t('Schließen')); ?></button>
      </div>
    </form>
  </dialog>
  <section aria-labelledby="open-shifts-title"><h2 id="open-shifts-title"><?php p($l->t('Offene und vermittelte Schichten')); ?></h2><div class="table-scroll flz-table-wrap"><table class="flz-table"><thead><tr><th><?php p($l->t('Datum')); ?></th><th><?php p($l->t('Von')); ?></th><th><?php p($l->t('Bis')); ?></th><th><?php p($l->t('AS')); ?></th><th><?php p($l->t('Vermittelt')); ?></th><th><?php p($l->t('Kürzel')); ?></th><th><?php p($l->t('HyCare')); ?></th><th><?php p($l->t('Akte')); ?></th><th><?php p($l->t('Kommentar')); ?></th></tr></thead><tbody id="flz-akut-shifts"></tbody></table></div></section>
