document.querySelectorAll('[data-tidal-action]').forEach(function(button) {
    button.addEventListener('click', async function() {
        const status = document.getElementById('tidal-service-status');
        const action = this.dataset.tidalAction;
        document.querySelectorAll('[data-tidal-action]').forEach(function(control) {
            control.disabled = true;
        });
        try {
            const response = await fetch('/api/hydro2/configuration/tidal/' + action, {
                method: 'POST',
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.message || 'Unable to update Tidal service.');
            }
            status.textContent = result.message;
            window.location.reload();
        } catch (error) {
            status.textContent = error.message || 'Unable to update Tidal service.';
            document.querySelectorAll('[data-tidal-action]').forEach(function(control) {
                control.disabled = false;
            });
        }
    });
});

document.getElementById('hydro2-configuration-form').addEventListener('submit', async function(event) {
    event.preventDefault();
    const status = document.getElementById('hydro2-configuration-status');
    try {
        const response = await fetch(this.action, {
            method: 'POST',
            body: new FormData(this),
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.message || 'Unable to save configuration.');
        }
        status.textContent = result.message;
        window.location.reload();
    } catch (error) {
        status.textContent = error.message || 'Unable to save configuration.';
    }
});
