'use strict'
const l10n = window.OCA.FlzAkut.Shared.l10n
const apiClient = new window.OCA.FlzAkut.Shared.api.ApiClient({appId: 'flz_akut'})
// Wie bisher: HTTP-Fehler werfen Error(data.error || Fallback); ok:false-Antworten ebenso.
const api = (path, options, fallback) => apiClient.request(path, options).then(data => {
    if (data && data.ok === false) throw new Error(data.error || fallback)
    return data
}, error => { throw new Error((error && error.data && error.data.error) || fallback) })

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('flz-akut-permission-settings')
    const status = document.getElementById('flz-akut-permission-settings-status')
    if (!form) return

    const capabilities = ['read', 'create', 'split', 'contact', 'assign', 'reopen', 'confirmHycare', 'confirmPaper']
    form.addEventListener('submit', async event => {
        event.preventDefault()
        const data = new FormData(form)
        const permissions = {}
        for (const capability of capabilities) permissions[capability] = data.getAll(`${capability}[]`).map(String)
        if (status) status.textContent = l10n.t('Berechtigungen werden gespeichert …')
        try {
            await api('/api/admin/permissions', {method: 'PUT', body: JSON.stringify({permissions})}, l10n.t('Die Berechtigungszuordnung konnte nicht gespeichert werden.'))
            if (status) status.textContent = l10n.t('Die Berechtigungszuordnung wurde gespeichert.')
        } catch (error) {
            if (status) status.textContent = error instanceof Error ? error.message : l10n.t('Die Berechtigungszuordnung konnte nicht gespeichert werden.')
        }
    })

    const officeDayForm = document.getElementById('flz-akut-office-day-form')
    const officeDayStatus = document.getElementById('flz-akut-office-day-status')
    if (officeDayForm) officeDayForm.addEventListener('submit', async event => {
        event.preventDefault()
        const data = new FormData(officeDayForm)
        if (officeDayStatus) officeDayStatus.textContent = l10n.t('Der Bürotagbeginn wird gespeichert …')
        try {
            await api('/api/admin/office-day-start', {method: 'PUT', body: JSON.stringify({officeDayStart: String(data.get('officeDayStart') || '')})}, l10n.t('Der Bürotagbeginn konnte nicht gespeichert werden.'))
            if (officeDayStatus) officeDayStatus.textContent = l10n.t('Der Bürotagbeginn wurde gespeichert.')
        } catch (error) {
            if (officeDayStatus) officeDayStatus.textContent = error instanceof Error ? error.message : l10n.t('Der Bürotagbeginn konnte nicht gespeichert werden.')
        }
    })

    // Demo-Pack (DC-01): Installation und Bereinigung erst nach ausdrücklicher Bestätigung.
    const demoStatus = document.getElementById('flz-akut-demo-status')
    const demoNotice = document.getElementById('flz-akut-demo-notice')
    const demoConfirm = document.getElementById('flz-akut-demo-confirm')
    const demoInstall = document.getElementById('flz-akut-demo-install')
    const demoCleanupConfirm = document.getElementById('flz-akut-demo-cleanup-confirm')
    const demoCleanup = document.getElementById('flz-akut-demo-cleanup')
    const demoNoticeSet = message => {
        if (!demoNotice) return
        demoNotice.hidden = false
        demoNotice.textContent = message
    }
    if (demoConfirm && demoInstall) {
        demoConfirm.addEventListener('change', () => { demoInstall.disabled = !demoConfirm.checked })
        demoInstall.addEventListener('click', async () => {
            if (demoInstall.disabled || !demoConfirm.checked) return
            if (demoStatus) demoStatus.textContent = l10n.t('Demo-Daten werden installiert …')
            try {
                await api('/api/admin/demo-pack/install', {method: 'POST', body: JSON.stringify({confirmed: true})}, l10n.t('Demo-Daten konnten nicht installiert werden.'))
                if (demoStatus) demoStatus.textContent = l10n.t('Demo-Pack ist aktiv.')
                demoNoticeSet(l10n.t('Die synthetischen Demodaten wurden installiert.'))
            } catch (error) {
                if (demoStatus) demoStatus.textContent = l10n.t('Demo-Pack ist nicht aktiv.')
                demoNoticeSet(error instanceof Error ? error.message : l10n.t('Demo-Daten konnten nicht installiert werden.'))
            }
        })
    }
    if (demoCleanupConfirm && demoCleanup) {
        demoCleanupConfirm.addEventListener('change', () => { demoCleanup.disabled = !demoCleanupConfirm.checked })
        demoCleanup.addEventListener('click', async () => {
            if (demoCleanup.disabled || !demoCleanupConfirm.checked) return
            if (demoStatus) demoStatus.textContent = l10n.t('Demo-Daten werden entfernt …')
            try {
                await api('/api/admin/demo-pack/cleanup', {method: 'POST', body: JSON.stringify({confirmed: true})}, l10n.t('Demo-Daten konnten nicht entfernt werden.'))
                if (demoStatus) demoStatus.textContent = l10n.t('Demo-Pack ist nicht aktiv.')
                demoNoticeSet(l10n.t('Die synthetischen Demodaten wurden entfernt.'))
            } catch (error) {
                demoNoticeSet(error instanceof Error ? error.message : l10n.t('Demo-Daten konnten nicht entfernt werden.'))
            }
        })
    }

    const templateForm = document.getElementById('flz-akut-mail-template-form')
    const templateStatus = document.getElementById('flz-akut-mail-template-status')
    if (templateForm) templateForm.addEventListener('submit', async event => {
        event.preventDefault()
        const data = new FormData(templateForm)
        if (templateStatus) templateStatus.textContent = l10n.t('Die Mail-Vorlage wird gespeichert …')
        try {
            await api('/api/admin/mail-template', {method: 'PUT', body: JSON.stringify({template: String(data.get('template') || '')})}, l10n.t('Die Mail-Vorlage konnte nicht gespeichert werden.'))
            if (templateStatus) templateStatus.textContent = l10n.t('Die Mail-Vorlage wurde gespeichert.')
        } catch (error) {
            if (templateStatus) templateStatus.textContent = error instanceof Error ? error.message : l10n.t('Die Mail-Vorlage konnte nicht gespeichert werden.')
        }
    })
})
