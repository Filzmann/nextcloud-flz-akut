(function () {
    'use strict'
    const l10n = window.OCA.FlzAkut.Shared.l10n
    const apiClient = new window.OCA.FlzAkut.Shared.api.ApiClient({appId: 'flz_akut'})
    const esc = value => String(value ?? '').replace(/[&<>"']/g, character => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character]))

    const form = document.getElementById('flz-akut-profile-form')
    const status = document.getElementById('flz-akut-profile-status')
    const input = document.getElementById('flz-akut-profile-kuerzel')
    const suggestionsBox = document.getElementById('flz-akut-profile-suggestions')
    if (!form || !input) return

    const clearSuggestions = () => { if (suggestionsBox) suggestionsBox.innerHTML = '' }

    if (suggestionsBox) suggestionsBox.addEventListener('click', event => {
        const button = event.target && event.target.closest ? event.target.closest('[data-suggestion]') : null
        if (!button) return
        input.value = String(button.dataset.suggestion || '')
        clearSuggestions()
        if (typeof form.requestSubmit === 'function') form.requestSubmit()
    })

    form.addEventListener('submit', async event => {
        event.preventDefault()
        clearSuggestions()
        try {
            let data, httpError = null
            try {
                data = await apiClient.request('/api/profile/kuerzel', {method: 'PUT', body: JSON.stringify({kuerzel: input.value.trim()})})
            } catch (error) {
                // Kollision (HTTP 409) liefert error.data mit freien Vorschlägen
                httpError = error
                data = error && error.data ? error.data : null
            }
            // Kollision: freie Vorschläge als anklickbare Buttons anbieten
            if (data && Array.isArray(data.suggestions) && data.suggestions.length && suggestionsBox) {
                status.textContent = data.error || l10n.t('Kürzel bereits vergeben.')
                suggestionsBox.innerHTML = data.suggestions.map(s => `<button type="button" class="flz-akut-suggestion" data-suggestion="${esc(s)}">${esc(s)}</button>`).join(' ')
                return
            }
            if (httpError || !data || data.ok === false) throw new Error((data && data.error) || l10n.t('Speichern fehlgeschlagen.'))
            status.textContent = l10n.t('Kürzel gespeichert.')
        } catch (error) {
            status.textContent = error.message
        }
    })
})()
