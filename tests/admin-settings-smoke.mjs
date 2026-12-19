import fs from 'node:fs'

const template = fs.readFileSync(new URL('../templates/admin.php', import.meta.url), 'utf8')
const formPartial = fs.readFileSync(new URL('../templates/partials/frontend/permission-form.php', import.meta.url), 'utf8')
const firstStart = fs.readFileSync(new URL('../templates/first-start.php', import.meta.url), 'utf8')
const script = fs.readFileSync(new URL('../js/admin-settings.js', import.meta.url), 'utf8')
const firstStartScript = fs.readFileSync(new URL('../js/first-start.js', import.meta.url), 'utf8')
const info = fs.readFileSync(new URL('../appinfo/info.xml', import.meta.url), 'utf8')

// Das Berechtigungsformular liegt im gemeinsamen Partial (Admin + Erststart).
for (const expected of ['<table', '<caption', 'scope="col"', 'scope="row"', 'Berechtigungsmatrix', 'type="checkbox"', 'data-capability', 'aria-label', 'role="status"', 'Berechtigungen speichern']) {
    if (!formPartial.includes(expected)) throw new Error(`Berechtigungsformular fehlt: ${expected}`)
}
if (!template.includes("permission-form.php")) throw new Error('Admin-Seite bindet das gemeinsame Berechtigungsformular ein.')
if (!firstStart.includes("permission-form.php")) throw new Error('Erststart-Seite bindet das gemeinsame Berechtigungsformular ein.')
for (const t of [template, firstStart]) {
    for (const reg of ["script(Application::APP_ID, 'shared/api-client')", "script(Application::APP_ID, 'shared/l10n')"]) {
        if (!t.includes(reg)) throw new Error(`Seite registriert ${reg} nicht.`)
    }
}
for (const expected of ['id="flz-akut-first-start"', "script(Application::APP_ID, 'first-start')", 'flz-akut-first-start-defer', 'Später einrichten', 'Erststart']) {
    if (!firstStart.includes(expected)) throw new Error(`Erststart-Seite fehlt: ${expected}`)
}
for (const expected of ["method: 'PUT'", '/api/admin/permissions', 'flz-akut-permission-settings', 'window.location.href']) {
    if (!firstStartScript.includes(expected)) throw new Error(`Erststart-Skript fehlt: ${expected}`)
}
if (!firstStartScript.includes("/api/admin/permissions/defer") || !firstStartScript.includes("method: 'POST'")) throw new Error('Erststart-Skript fehlt: Defer-Endpunkt')
for (const expected of ['id="flz-akut-mail-template-form"', 'id="flz-akut-mail-template"', 'Mail-Vorlage speichern', '{team}', '{recipients}', '{shifts}', '{date}', '<textarea', 'id="flz-akut-office-day-form"', 'id="flz-akut-office-day-start"', 'name="officeDayStart"', 'type="time"', 'Bürotagbeginn', '06:00']) {
    if (!template.includes(expected)) throw new Error(`Admin-Oberfläche fehlt: ${expected}`)
}
for (const expected of ['permissions', 'Shared.api.ApiClient', "method: 'PUT'", '/api/admin/mail-template', 'template', 'flz-akut-mail-template-form', '/api/admin/office-day-start', 'officeDayStart', 'flz-akut-office-day-form']) {
    if (!script.includes(expected)) throw new Error(`Admin-Speichervertrag fehlt: ${expected}`)
}
for (const expected of ['OCA\\FlzAkut\\Settings\\Admin', 'OCA\\FlzAkut\\Settings\\AdminSection']) {
    if (!info.includes(expected)) throw new Error(`Nextcloud-Adminregistrierung fehlt: ${expected}`)
}

console.log('flz_akut admin settings smoke passed')
