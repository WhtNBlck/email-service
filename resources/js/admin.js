const root = document.querySelector('[data-admin-status]');

if (root) {
    const setText = (field, value) => {
        const node = root.querySelector(`[data-field="${field}"]`);
        if (node) {
            node.textContent = value === null || value === undefined ? '—' : String(value);
        }
    };

    const refresh = async () => {
        const response = await fetch('/admin/status', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            return;
        }

        const body = await response.json();
        Object.entries(body.health ?? {}).forEach(([key, value]) => setText(key, value));
        Object.entries(body.stats ?? {}).forEach(([key, value]) => {
            if (key === 'deliveries_by_status') {
                Object.entries(value).forEach(([status, count]) => {
                    const node = root.querySelector(`[data-status="${status}"]`);
                    if (node) {
                        node.textContent = String(count);
                    }
                });
                return;
            }
            setText(key, value);
        });
    };

    window.setInterval(refresh, 15000);
}
