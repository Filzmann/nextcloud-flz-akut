import assert from 'node:assert/strict'
import fs from 'node:fs'
import vm from 'node:vm'
import {fileURLToPath} from 'node:url'

// Runtime-Smoke für js/first-start.js: Speichern der Grundeinstellungen (PUT) und
// "Später einrichten" (POST defer) inkl. Redirect und Fehlerpfad.
const tick = () => new Promise(resolve => setImmediate(resolve))

function node() {
    return {textContent: '', handlers: {}, addEventListener(type, fn) { this.handlers[type] = fn }}
}

async function scenario(fetchImpl) {
    const form = node()
    form.values = {read: ['office', 'eb'], create: ['office'], split: [], contact: ['bl'], assign: [], reopen: [], confirmHycare: ['office'], confirmPaper: ['office']}
    const status = node()
    const deferForm = node()
    const deferStatus = node()
    const nodes = {'flz-akut-permission-settings': form, 'flz-akut-permission-settings-status': status, 'flz-akut-first-start-defer': deferForm, 'flz-akut-first-start-status': deferStatus}
    let domReady = null
    const doc = {getElementById: id => nodes[id] ?? null, addEventListener(type, fn) { if (type === 'DOMContentLoaded') domReady = fn }}
    const calls = []
    const win = {location: {href: ''}}
    const context = {
        document: doc,
        window: win,
        OC: {requestToken: 'synthetic-token', generateUrl: path => path},
        FormData: class { constructor(f) { this.form = f } getAll(name) { return this.form.values[name.replace(/\[\]$/, '')] ?? [] } },
        fetch: async (url, options) => { calls.push({url, options}); return fetchImpl(url, options) },
    }
    const path = fileURLToPath(new URL('../js/first-start.js', import.meta.url))
    // Echte Shared-Module (api-client, l10n) in den Kontext laden; api-client nutzt window.fetch
    doc.documentElement = {}
    win.fetch = context.fetch
    const sharedBase = new URL('../js/shared/', import.meta.url)
    for (const f of ['api-client.js', 'l10n.js']) {
        const sharedPath = fileURLToPath(new URL(f, sharedBase))
        vm.runInNewContext(fs.readFileSync(sharedPath, 'utf8'), context, {filename: sharedPath})
    }
    vm.runInNewContext(fs.readFileSync(path, 'utf8'), context, {filename: path})
    assert.ok(domReady, 'first-start.js registriert einen DOMContentLoaded-Handler.')
    domReady()
    await tick()
    return {form, status, deferForm, deferStatus, calls, win}
}

const okResponse = data => ({ok: true, status: 200, async text() { return JSON.stringify(data) }, async json() { return data }})

// 1) Speichern: PUT mit allen acht Rechten, dann Redirect auf die App.
{
    const s = await scenario(async () => okResponse({permissions: {}}))
    const event = {preventDefault() { this.prevented = true }}
    await s.form.handlers.submit(event)
    await tick()
    assert.equal(event.prevented, true)
    const put = s.calls.find(c => c.url === '/apps/flz_akut/api/admin/permissions')
    assert.ok(put, 'Speichern sendet PUT an den Permissions-Endpunkt.')
    assert.equal(put.options.method, 'PUT')
    assert.equal(put.options.headers.requesttoken, 'synthetic-token')
    const body = JSON.parse(put.options.body)
    assert.deepEqual(Object.keys(body.permissions).sort(), ['assign', 'confirmHycare', 'confirmPaper', 'contact', 'create', 'read', 'reopen', 'split'])
    assert.deepEqual(body.permissions.read, ['office', 'eb'])
    assert.deepEqual(body.permissions.split, [])
    assert.equal(s.win.location.href, '/apps/flz_akut/', 'Nach dem Speichern Redirect auf die App.')
}

// 2) "Später einrichten": POST defer, dann Redirect, ohne PUT.
{
    const s = await scenario(async () => okResponse({ok: true, firstStartDone: true}))
    await s.deferForm.handlers.submit({preventDefault() {}})
    await tick()
    const defer = s.calls.find(c => c.url === '/apps/flz_akut/api/admin/permissions/defer')
    assert.ok(defer, 'Defer sendet POST an den Defer-Endpunkt.')
    assert.equal(defer.options.method, 'POST')
    assert.ok(!s.calls.some(c => c.url === '/apps/flz_akut/api/admin/permissions' && c.options.method === 'PUT'), 'Defer verändert die Zuordnung nicht.')
    assert.equal(s.win.location.href, '/apps/flz_akut/')
}

// 3) Fehlerpfad: 422 ohne Redirect, Fehlermeldung im Status.
{
    const s = await scenario(async () => ({ok: false, status: 422, async text() { return JSON.stringify({error: 'Die Akut-Rechtezuordnung ist unvollständig.'}) }, async json() { return {error: 'Die Akut-Rechtezuordnung ist unvollständig.'} }}))
    await s.form.handlers.submit({preventDefault() {}})
    await tick()
    assert.equal(s.win.location.href, '', 'Bei Fehler kein Redirect.')
    assert.match(s.status.textContent, /unvollständig/)
}

console.log('flz_akut first-start smoke passed')
