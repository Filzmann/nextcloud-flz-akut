'use strict'
const l10n = window.OCA.FlzAkut.Shared.l10n
const apiClient = new window.OCA.FlzAkut.Shared.api.ApiClient({appId: 'flz_akut'})
const api = (path, options, fallback) => apiClient.request(path, options).then(data => {
    if (data && data.ok === false) throw new Error(data.error || fallback)
    return data
}, error => { throw new Error((error && error.data && error.data.error) || fallback) })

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
            if (status) status.textContent = l10n.t('Grundeinstellungen werden gespeichert …')
            try {
                await api('/api/admin/permissions', {method: 'PUT', body: JSON.stringify({permissions})}, l10n.t('Die Grundeinstellungen konnten nicht gespeichert werden.'))
                window.location.href = appUrl
            } catch (error) {
                if (status) status.textContent = error instanceof Error ? error.message : l10n.t('Die Grundeinstellungen konnten nicht gespeichert werden.')
            }
        })
    }

    const deferForm = document.getElementById('flz-akut-first-start-defer')
    const deferStatus = document.getElementById('flz-akut-first-start-status')
    if (deferForm) {
        deferForm.addEventListener('submit', async event => {
            event.preventDefault()
            if (deferStatus) deferStatus.textContent = l10n.t('Erststart wird verschoben …')
            try {
                const result = await api('/api/admin/permissions/defer', {method: 'POST'}, l10n.t('Der Erststart konnte nicht verschoben werden.'))
                if (result.ok !== true) throw new Error(result.error || l10n.t('Der Erststart konnte nicht verschoben werden.'))
                window.location.href = appUrl
            } catch (error) {
                if (deferStatus) deferStatus.textContent = error instanceof Error ? error.message : l10n.t('Der Erststart konnte nicht verschoben werden.')
            }
        })
    }
})
