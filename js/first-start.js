'use strict'
const translate = typeof window.t === 'function' ? window.t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

document.addEventListener('DOMContentLoaded', () => {
    const appUrl = OC.generateUrl('/apps/flz_akut/')
    const form = document.getElementById('flz-akut-permission-settings')
    const status = document.getElementById('flz-akut-permission-settings-status')
    if (form) {
        const capabilities = ['read', 'create', 'split', 'contact', 'assign', 'reopen', 'confirmHycare', 'confirmPaper']
        form.addEventListener('submit', async event => {
            event.preventDefault()
            const data = new FormData(form)
            const permissions = {}
            for (const capability of capabilities) permissions[capability] = data.getAll(`${capability}[]`).map(String)
            if (status) status.textContent = translate('flz_akut', 'Grundeinstellungen werden gespeichert …')
            try {
                const response = await fetch(OC.generateUrl('/apps/flz_akut/api/admin/permissions'), {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json', requesttoken: OC.requestToken},
                    body: JSON.stringify({permissions}),
                })
                const result = await response.json()
                if (!response.ok) throw new Error(result.error || translate('flz_akut', 'Die Grundeinstellungen konnten nicht gespeichert werden.'))
                window.location.href = appUrl
            } catch (error) {
                if (status) status.textContent = error instanceof Error ? error.message : translate('flz_akut', 'Die Grundeinstellungen konnten nicht gespeichert werden.')
            }
        })
    }

    const deferForm = document.getElementById('flz-akut-first-start-defer')
    const deferStatus = document.getElementById('flz-akut-first-start-status')
    if (deferForm) {
        deferForm.addEventListener('submit', async event => {
            event.preventDefault()
            if (deferStatus) deferStatus.textContent = translate('flz_akut', 'Erststart wird verschoben …')
            try {
                const response = await fetch(OC.generateUrl('/apps/flz_akut/api/admin/permissions/defer'), {
                    method: 'POST',
                    headers: {requesttoken: OC.requestToken},
                })
                const result = await response.json()
                if (!response.ok || result.ok !== true) throw new Error(result.error || translate('flz_akut', 'Der Erststart konnte nicht verschoben werden.'))
                window.location.href = appUrl
            } catch (error) {
                if (deferStatus) deferStatus.textContent = error instanceof Error ? error.message : translate('flz_akut', 'Der Erststart konnte nicht verschoben werden.')
            }
        })
    }
})
