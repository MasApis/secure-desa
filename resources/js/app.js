import './bootstrap';

// CSP di produksi memblokir handler inline (script-src 'self'), jadi konfirmasi
// hapus dipasang lewat atribut data-confirm, bukan onsubmit="return confirm(...)".
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
