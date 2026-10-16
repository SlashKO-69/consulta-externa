import 'bootstrap';
import { Modal } from 'bootstrap';

// Confirmación con modal de Bootstrap para cualquier formulario con data-confirm
document.addEventListener('submit', function (e) {
    const form = e.target;
    const mensaje = form.dataset.confirm;
    const modalEl = document.getElementById('modalConfirmar');

    if (!mensaje || !modalEl) {
        return;
    }

    e.preventDefault();

    document.getElementById('modalConfirmarTexto').textContent = mensaje;

    const boton = document.getElementById('modalConfirmarOk');
    boton.className = 'btn btn-' + (form.dataset.confirmEstilo || 'danger');
    boton.onclick = function () {
        modal.hide();
        form.submit();
    };

    const modal = Modal.getOrCreateInstance(modalEl);
    modal.show();
});