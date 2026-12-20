import fs from 'node:fs'
const js=fs.readFileSync(new URL('../js/app.js',import.meta.url),'utf8')
const composedTemplate=()=>{const index=fs.readFileSync(new URL("../templates/index.php",import.meta.url),"utf8");return index.replace(/require __DIR__ \. .(\/partials\/[^\x27]+\.php).;/g,(_,p)=>fs.readFileSync(new URL("../templates"+p,import.meta.url),"utf8"));}
const template=composedTemplate()
const searchTemplate=fs.readFileSync(new URL('../templates/search.php',import.meta.url),'utf8')
const routes=fs.readFileSync(new URL('../appinfo/routes.php',import.meta.url),'utf8')
const css=fs.readFileSync(new URL('../css/app.css',import.meta.url),'utf8')
for(const contract of ['Shared.api.ApiClient','Shared.l10n',"actionButton('split'", "can('contact'", "can('assign'", "can('create'", 'SZ – heute bis nächster Büroarbeitstag','showModal','flz-akut-create-dialog','flz-akut-open-create','flz-akut-action-dialog','openActionDialog','flz-akut-add-row','data-row-remove','rowValues','asn-group','localeCompare','data-action="search"','Suchbogen öffnen','data-action="mail"',"l10n.t('Mail')",'window.open','/suchbogen?team=','documented-hycare','shift.assigned_uid','datalist','flz-akut-asn-suggestions-','sz-badge','>SZ<','type="range"','step="15"','cutRange','shift-range','type="search"','data-field="assistantUid"','data-field="maLabel"','data-field="comment"','maxlength="6"','pattern="','mediated-at','mediated-cell','as-line','as-field','reopen-icon','<svg','fmtDateTime','fmtMediated','fmtDate(shift.starts_at)','focusout','/update','document.activeElement','setSelectionRange','flz-akut-mail-dialog','flz-akut-mail-text','flz-akut-mail-copy','composeMail',"\$l->t('HyCare')","\$l->t('Akte')",'aria-pressed','mailTemplate','{shifts}','{sender}','fmtTimeShort','senderName','firstName','officeDayStart','timezone','Intl.DateTimeFormat','timeZone','zonedToUtc','parseZoned','daynight-icon','dayNight','flz-akut-search-summary','setInterval','POLL_INTERVAL_MS','visibilitychange','document.hidden','Live alle','search-shift-chip','sticky-left','sticky-right','contact-yes','contact-no','contact-${kind}','tel-ne','tel-ab',"'sms'",'sticky-tel','sticky-sms','contact-check','shift-contact','type="checkbox"','lastContactTime','state.contacts','contact-(yes|no)','contact-(tel-ab|tel-ne|sms)','flz-akut-sms-dialog','flz-akut-sms-text','absence-badge','recordContact','composeSms','state.absences','sticky-comment','as-comment','as-info','as-info-icon','data-action="as-info"','button type="button" class="as-info"','flz-akut-asinfo-edit','flz-akut-asinfo-save','setAsInfoEditable','asInfoEditMode','asComment','infoTitleText','TAG_LABELS','openAsInfoDialog','/meta','flz-akut-asinfo-close','markMailSent','/mail-sent','capacity-badge','state.capacities','capacityFor','capacityBadge','restrictionMatches',"split(',')","join(' + ')","join('+')",'shiftDays','manualRows','flz-akut-manual-add','flz-akut-manual-input','manual-remove'])if(!js.includes(contract)&&!template.includes(contract))throw new Error(`UI-Vertrag fehlt: ${contract}`)
if(js.includes('prompt(')||js.includes('alert(')||/\bconfirm\s*\(/.test(js))throw new Error('UI-Vertrag verletzt: Browser-Prompts (prompt/alert/confirm) sind nicht erlaubt; Sicherheitsabfragen laufen über eigene Dialoge.')
for(const contract of ["openActionDialog('reopenConfirm'",'Schicht erneut öffnen?','reopen-hint'])if(!js.includes(contract)&&!template.includes(contract))throw new Error(`Sicherheitsabfrage-Vertrag fehlt: ${contract}`)
if(js.includes("actionButton('assign'"))throw new Error('UI-Vertrag verletzt: Der AS-Eintrag läuft inline per Suchfeld, nicht mehr per Dialog-Button.')
if(js.includes('shift-status')||js.includes('assistantName'))throw new Error('UI-Vertrag verletzt: Die Statuszeile entfällt; nur das SZ-Badge bleibt vor dem Suchfeld.')
if(js.includes("actionButton('reopen'"))throw new Error('UI-Vertrag verletzt: Erneut öffnen ist nur noch das Stift-Icon im AS-Suchfeld.')
if(js.includes('besetzt am'))throw new Error('UI-Vertrag verletzt: Das Label „besetzt am“ ist entfernt; nur das kurze dd.mm/hh:mm bleibt sichtbar.')
for(const removed of ['>In HyCare eingetragen<','>In Akte eingetragen<','>HyCare ✓<','>Akte ✓<'])if(js.includes(removed)||template.includes(removed))throw new Error(`UI-Vertrag verletzt: Dokumentations-Buttons heißen nur noch HyCare/Akte (${removed}).`)
if(template.includes('flz-akut-search-sheet'))throw new Error('UI-Vertrag verletzt: Der Suchbogen darf nicht mehr auf der Hauptseite liegen.')
for(const contract of ['<main','flz-akut-search-sheet','flz-akut-action-dialog','flz-akut-search-head','flz-akut-search-body','flz-akut-asinfo-dialog','flz-akut-asinfo-form','flz-akut-asinfo-note','asinfo-tag','nur Tag','nur Nacht','nur Früh','nur Spät','data-orgsuite'])if(!searchTemplate.includes(contract))throw new Error(`Suchbogen-Seite fehlt: ${contract}`)
if(!routes.includes("'/suchbogen'"))throw new Error('Route /suchbogen fehlt.')
if(!routes.includes("shift#update")||!routes.includes("/api/shifts/{id}/update"))throw new Error('Update-Route für Inline-Felder fehlt.')
if(!routes.includes("admin_settings#save_mail_template")||!routes.includes("/api/admin/mail-template"))throw new Error('Route für die Mail-Vorlage fehlt.')
if(!routes.includes("admin_settings#save_office_day_start")||!routes.includes("/api/admin/office-day-start"))throw new Error('Route für den Bürotagbeginn fehlt.')
if(!routes.includes("shift#save_assistant_meta")||!routes.includes("/api/assistants/{assistantUid}/meta"))throw new Error('Route für AS-Info/Kommentar (direkt beim AS-Nutzer) fehlt.')
if(!routes.includes("shift#mail_sent")||!routes.includes("/api/shifts/{id}/mail-sent"))throw new Error('Route für den MTV-Marker (Mail versendet) fehlt.')
if(!routes.includes("profile#save_kuerzel")||!routes.includes("/api/profile/kuerzel"))throw new Error('Route für das persönliche Kürzel in den Profileinstellungen fehlt.')
if(!css.includes('#flz-akut-app{padding:24px}'))throw new Error('CSS-Vertrag fehlt: App-Root-Padding (24px) muss lokal bleiben; Basis-Deklarationen kommen aus shared/app-shell.')
// Shared-Bundle: App-Shell-Basis-CSS und registrierte Shared-Skripte
const sharedShell=fs.readFileSync(new URL('../js/shared/app-shell.js',import.meta.url),'utf8')
const sharedApi=fs.readFileSync(new URL('../js/shared/api-client.js',import.meta.url),'utf8')
if(!sharedShell.includes('.flz-app-shell{')||!sharedShell.includes('width:100%')||!sharedShell.includes('max-width:none')||!sharedShell.includes('overflow-y:auto'))throw new Error('shared/app-shell.js muss die App-Root-Basisregel liefern (width:100%;max-width:none;overflow-y:auto).')
if(!sharedApi.includes('requesttoken')||!sharedApi.includes('ApiClient'))throw new Error('shared/api-client.js muss requesttoken-Header und ApiClient liefern.')
for(const t of [template,searchTemplate]){
  for(const reg of ["script('flz_akut','shared/api-client')","script('flz_akut','shared/l10n')","script('flz_akut','shared/app-shell')","script('flz_akut','shared/components')"])if(!t.includes(reg))throw new Error(`Template registriert ${reg} nicht.`)
  if(!t.includes('<main id="flz-akut-app" class="flz-app-shell"'))throw new Error('App-Root braucht id="flz-akut-app" class="flz-app-shell".')
}
for(const contract of ['<main','aria-labelledby','role="status"','<table','<dialog','id="flz-akut-open-create"','id="flz-akut-action-dialog"','id="flz-akut-action-form"','id="flz-akut-create-rows"','id="flz-akut-add-row"','aria-haspopup="dialog"',"$l->t('Datum')","$l->t('Von')","$l->t('Bis')","$l->t('AS')","$l->t('Vermittelt')","$l->t('Kürzel')","$l->t('HyCare')","$l->t('Akte')","$l->t('Kommentar')",'id="flz-akut-mail-dialog"','id="flz-akut-mail-form"','id="flz-akut-mail-text"','id="flz-akut-mail-recipients"','id="flz-akut-mail-copy"','id="flz-akut-mail-close"','id="flz-akut-mail-sent"',"$l->t('Mail versendet')",'readonly','data-orgsuite','data-suite="flz"','data-current-app="flz_akut"'])if(!template.includes(contract))throw new Error(`Accessibility-/Suite-Vertrag fehlt: ${contract}`)
for(const contract of ['type="date"','type="time"'])if(!template.includes(contract)&&!js.includes(contract))throw new Error(`Accessibility-/Suite-Vertrag fehlt: ${contract}`)
if(template.includes('class="hint"'))throw new Error('UI-Vertrag verletzt: Der Hint-Satz im Lücke-Overlay soll entfernt sein.')
for(const contract of ['#flz-akut-app #flz-akut-create{display:flex;flex-direction:column;gap:10px;align-items:stretch}','#flz-akut-create-table{table-layout:fixed}','#flz-akut-create-table th','#flz-akut-create-table th,#flz-akut-create-table td{padding:2px 4px}','.button-row.flz-buttonset{display:flex','#flz-akut-create-table input[type=date]{width:8.5rem','#flz-akut-create-table input[type=time]{width:6.2rem;max-width:100%;padding:4px 1px 4px 4px}','padding:4px}','table-layout:fixed','#flz-akut-create-table th:nth-child(2){width:8.5rem}','#flz-akut-create-table th:nth-child(3),#flz-akut-create-table th:nth-child(4){width:6.2rem}','#flz-akut-create-table th:nth-child(6){width:6.5rem}','#flz-akut-create-table input[name=comment]{min-width:8rem}','::-webkit-calendar-picker-indicator{margin-left:0;padding:0;width:14px;min-width:14px}','#flz-akut-action-fields{display:flex;flex-direction:column','#flz-akut-app input[data-field]{width:100%;max-width:100%;box-sizing:border-box}','#flz-akut-app input[data-field=maLabel]{width:6rem','#flz-akut-app .sz-badge{display:inline-block','#flz-akut-app .mediated-at{white-space:nowrap','#flz-akut-app .as-line{display:flex','#flz-akut-app .as-field{position:relative','#flz-akut-app .reopen-icon{position:absolute','min-width:0','#flz-akut-mail-text{width:100%;box-sizing:border-box','#flz-akut-mail-dialog{border:1px solid var(--color-border)','.sticky-comment{right:0','.sticky-tel{right:calc','.sticky-tel,.sticky-sms,.contact-check,.as-info{white-space:nowrap}','#flz-akut-app label.contact-check{display:inline-flex;flex-direction:row','.as-info-icon{width:20px','.as-comment{width:100%','#flz-akut-asinfo-dialog{border:1px solid var(--color-border)','.flz-akut-suggestions .flz-akut-suggestion{margin:0 4px 4px 0}'])if(!css.includes(contract))throw new Error(`CSS-Vertrag fehlt: ${contract}`)
if(!template.includes('class="button-row flz-buttonset"'))throw new Error('Template-Vertrag fehlt: Buttons im Lücke-Overlay müssen in einer .button-row liegen.')
for(const selector of ['#flz-akut-create-dialog:not([open])','#flz-akut-action-dialog:not([open])','#flz-akut-mail-dialog:not([open])','#flz-akut-asinfo-dialog:not([open])','#flz-akut-sms-dialog:not([open])'])if(!css.includes(selector)||!css.includes('display:none'))throw new Error(`CSS-Vertrag fehlt: geschlossene Dialoge müssen display:none sein (${selector})`)
// Zweispaltigkeit des Mail-Overlays: Die nach Spezifität höchstwertige display-Regel für #flz-akut-mail-form muss flex sein.
{
    const spec = sel => {
        const a = (sel.match(/#[\w-]+/g) || []).length
        const b = (sel.match(/\.[\w-]+|\[[^\]]*\]|:[\w-]+/g) || []).length
        const rest = sel.replace(/#[\w-]+|\.[\w-]+|\[[^\]]*\]|:[\w-]+/g, ' ')
        const c = (rest.match(/\b[a-zA-Z][\w-]*/g) || []).length
        return [a, b, c]
    }
    const candidates = []
    for (const m of css.matchAll(/([^{}]+)\{([^{}]*)\}/g)) {
        for (const raw of m[1].split(',')) {
            const sel = raw.trim()
            if (!sel.includes('#flz-akut-mail-form') && sel !== '#flz-akut-app form') continue
            const display = /(?:^|;)\s*display\s*:\s*([^;]+)/.exec(m[2])
            if (display) candidates.push({sel, spec: spec(sel), display: display[1].trim()})
        }
    }
    if (!candidates.length) throw new Error('Keine display-Regel für das Mail-Formular gefunden.')
    candidates.sort((x, y) => (y.spec[0] - x.spec[0]) || (y.spec[1] - x.spec[1]) || (y.spec[2] - x.spec[2]))
    if (!candidates[0].display.startsWith('flex')) throw new Error(`Mail-Overlay wäre zweispaltig: höchstspezifische Regel "${candidates[0].sel}" setzt display:${candidates[0].display}.`)
}
console.log('flz_akut JavaScript smoke passed')
