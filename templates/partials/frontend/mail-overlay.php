      <button type="button" id="flz-akut-action-close"><?php p($l->t('Abbrechen')); ?></button>
    </form>
  </dialog>
  <dialog id="flz-akut-mail-dialog" aria-labelledby="flz-akut-mail-title">
    <form id="flz-akut-mail-form">
      <h2 id="flz-akut-mail-title"><?php p($l->t('Mail an Team und Vertretung')); ?></h2>
      <p id="flz-akut-mail-recipients"></p>
      <label for="flz-akut-mail-text"><?php p($l->t('Mail-Text (zum Rauskopieren)')); ?></label>
      <textarea id="flz-akut-mail-text" readonly rows="14"></textarea>
