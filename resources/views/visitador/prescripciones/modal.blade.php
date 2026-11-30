<style>
    #modalRecetaVisitador {
        overflow-y: auto !important;
    }

    #modalRecetaVisitador .modal-dialog {
        max-width: 900px;
        height: calc(100dvh - 40px) !important;
        max-height: calc(100dvh - 40px) !important;
        margin: 20px auto !important;
    }

    #modalRecetaVisitador .modal-content {
        display: flex !important;
        flex-direction: column !important;
        height: 100% !important;
        max-height: 100% !important;
        overflow: hidden !important;
    }

    #formRecetaVisitador {
        display: flex !important;
        flex-direction: column !important;
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow: hidden !important;
    }

    #modalRecetaVisitador .modal-header,
    #modalRecetaVisitador .modal-footer {
        flex-shrink: 0 !important;
    }

    #modalRecetaVisitador .modal-body {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 20px !important;
        overscroll-behavior: contain;
    }

    #modalRecetaVisitador .modal-body::-webkit-scrollbar {
        width: 8px;
    }

    #modalRecetaVisitador .modal-body::-webkit-scrollbar-track {
        background: #f1f1f1;
    }

    #modalRecetaVisitador .modal-body::-webkit-scrollbar-thumb {
        background: #b5a06a;
        border-radius: 8px;
    }

    #modalRecetaVisitador .modal-body::-webkit-scrollbar-thumb:hover {
        background: #947c40;
    }

    @media (max-width: 767px) {

        #modalRecetaVisitador .modal-dialog {
            width: calc(100% - 20px) !important;
            max-width: calc(100% - 20px) !important;
            height: calc(100dvh - 20px) !important;
            max-height: calc(100dvh - 20px) !important;
            margin: 10px auto !important;
        }

        #modalRecetaVisitador .modal-body {
            padding: 14px !important;
        }

        #modalRecetaVisitador .modal-footer {
            flex-wrap: wrap;
        }

        #modalRecetaVisitador .modal-footer .btn {
            flex: 1;
        }
    }
</style>

<div class="modal fade"
     id="modalRecetaVisitador"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-scrollable">

        <div class="modal-content">

            <form id="formRecetaVisitador"
                  method="POST"
                  autocomplete="off">

                @csrf

                <input type="hidden" name="uuid">
                <input type="hidden" name="cedula_medico">

                <div class="modal-header">

                    <h5 class="modal-title">
                        Generar receta médica
                    </h5>

                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <div id="rvError"
                         class="alert alert-danger d-none"
                         style="white-space:pre-line">
                    </div>

                    <div class="card bg-light mb-3">

                        <div class="card-body">

                            <strong id="rvFormula"></strong>

                            <div id="rvResumen"
                                 class="small mt-2">
                            </div>

                        </div>

                    </div>

                    <div class="row g-3">

                        <div class="col-md-6">

                            <label class="form-label">SO *</label>

                            <input type="text"
                                   name="so"
                                   pattern="[0-9]+"
                                   maxlength="50"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Frascos / cajas *
                            </label>

                            <input type="number"
                                   name="num_frascos"
                                   value="1"
                                   min="1"
                                   max="200"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-12">

                            <label class="form-label">
                                Médico asignado *
                            </label>

                            <input type="text"
                                   id="rvMedico"
                                   class="form-control"
                                   placeholder="Buscar nombre o cédula"
                                   required>

                            <div id="rvMedicos"
                                 class="list-group mt-1"
                                 style="max-height:200px;overflow:auto">
                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Fecha</label>

                            <input type="text"
                                   value="{{ now('America/Bogota')->format('d/m/Y') }}"
                                   class="form-control bg-light"
                                   readonly>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Ciudad *</label>

                            <input type="text"
                                   name="ciudad_prescripcion"
                                   maxlength="100"
                                   class="form-control"
                                   required>

                        </div>

                    </div>

                    <hr>

                    <h6>Datos del paciente</h6>

                    <div class="row g-3">

                        <div class="col-md-4">

                            <label class="form-label">
                                Tipo de documento *
                            </label>

                            <select name="tipo_identificacion"
                                    class="form-select"
                                    required>

                                <option value="CC">
                                    CC - Cédula
                                </option>

                                <option value="CE">
                                    CE - Extranjería
                                </option>

                                <option value="TI">
                                    TI - Tarjeta de identidad
                                </option>

                                <option value="RC">
                                    RC - Registro civil
                                </option>

                                <option value="PA">
                                    P - Pasaporte
                                </option>

                            </select>

                        </div>

                        <div class="col-md-8">

                            <label class="form-label">
                                Identificación *
                            </label>

                            <div class="input-group">

                                <input type="text"
                                       name="identificacion"
                                       maxlength="30"
                                       pattern="[A-Za-z0-9\-]+"
                                       class="form-control"
                                       required>

                                <button type="button"
                                        id="rvBuscarPaciente"
                                        class="btn btn-outline-primary">

                                    Buscar

                                </button>

                            </div>

                        </div>

                        <div class="col-12">

                            <div id="rvPacienteMensaje"
                                 class="small text-muted">
                            </div>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Nombres *</label>

                            <input type="text"
                                   name="nombres"
                                   maxlength="100"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Apellidos *</label>

                            <input type="text"
                                   name="apellidos"
                                   maxlength="100"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">
                                Fecha de nacimiento *
                            </label>

                            <input type="date"
                                   name="fecha_nacimiento"
                                   max="{{ now('America/Bogota')->toDateString() }}"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-md-6">

                            <label class="form-label">Edad</label>

                            <input type="text"
                                   id="rvEdad"
                                   class="form-control bg-light"
                                   readonly>

                        </div>

                        <div class="col-12">

                            <label class="form-label">Dirección *</label>

                            <input type="text"
                                   name="direccion"
                                   maxlength="255"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="col-12">

                            <label class="form-label">Teléfono *</label>

                            <input type="tel"
                                   name="telefono"
                                   maxlength="30"
                                   class="form-control"
                                   required>

                        </div>

                    </div>

                    <hr>

                    <h6>Tratamiento</h6>

                    <label class="form-label">
                        Posología almacenada
                    </label>

                    <textarea id="rvPosologia"
                              class="form-control bg-light mb-3"
                              rows="2"
                              readonly></textarea>

                    <label class="form-label">
                        Indicaciones adicionales del médico
                    </label>

                    <textarea name="indicaciones"
                              class="form-control"
                              maxlength="2000"
                              rows="3"></textarea>

                    <hr>

                    <h6>Datos del paciente</h6>

                    <div class="form-check mb-3">

                        <input type="checkbox"
                               id="rvConsentimiento"
                               name="consentimiento"
                               value="1"
                               class="form-check-input"
                               required>

                        <label class="form-check-label"
                               for="rvConsentimiento">

                            Declaro que cuento con la autorización
                            documentada para el tratamiento de los
                            datos personales del paciente.

                        </label>

                    </div>

                    <label class="form-label">
                        Referencia de autorización *
                    </label>

                    <input type="text"
                           name="consentimiento_referencia"
                           maxlength="255"
                           class="form-control"
                           required>

                </div>

                <div class="modal-footer">

                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Cancelar
                    </button>

                    <button type="submit"
                            id="rvGenerar"
                            class="btn btn-primary"
                            disabled>

                        Generar y descargar PDF

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const modalEl = document.getElementById('modalRecetaVisitador');
    const modal = new bootstrap.Modal(modalEl);

    const form = document.getElementById('formRecetaVisitador');

    const medico = document.getElementById('rvMedico');
    const medicos = document.getElementById('rvMedicos');

    const btnGenerar = document.getElementById('rvGenerar');
    const btnPaciente = document.getElementById('rvBuscarPaciente');

    const errorBox = document.getElementById('rvError');

    const campo = nombre => form.elements.namedItem(nombre);

    const base = @json(url('visitador/prescripciones'));

    const hoy = @json(now('America/Bogota')->toDateString());

    const csrf = campo('_token').value;

    let formulaId = null;
    let tratamientoListo = false;
    let ocupado = false;
    let timer = null;
    let version = 0;
    let busquedaMedico = 0;
    let busquedaPaciente = 0;

    function mostrarError(mensaje) {

        errorBox.textContent = mensaje;

        errorBox.classList.remove('d-none');
    }

    function limpiarError() {

        errorBox.textContent = '';

        errorBox.classList.add('d-none');
    }

    function actualizarBoton() {

        btnGenerar.disabled =
            ocupado
            || !tratamientoListo
            || !campo('cedula_medico').value;
    }

    function calcularEdad() {

        const nacimiento = campo('fecha_nacimiento').value;

        const edadInput = document.getElementById('rvEdad');

        if (!nacimiento || nacimiento > hoy) {

            edadInput.value = '';

            return;
        }

        const [a, m, d] = nacimiento.split('-').map(Number);

        const [ah, mh, dh] = hoy.split('-').map(Number);

        let edad = ah - a;

        if (mh < m || (mh === m && dh < d)) {
            edad--;
        }

        edadInput.value = edad + ' años';
    }

    function limpiarPaciente() {

        busquedaPaciente++;

        [
            'nombres',
            'apellidos',
            'fecha_nacimiento',
            'direccion',
            'telefono'
        ].forEach(nombre => {

            campo(nombre).value = '';
        });

        document.getElementById('rvEdad').value = '';

        document.getElementById('rvPacienteMensaje').textContent = '';
    }

    async function solicitar(url, datos = null) {

        const options = {

            method: datos === null ? 'GET' : 'POST',

            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },

            cache: 'no-store',
        };

        if (datos !== null) {

            options.headers['Content-Type'] = 'application/json';

            options.body = JSON.stringify(datos);
        }

        const response = await fetch(url, options);

        const contentType =
            response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {

            throw new Error(
                'Respuesta inválida del servidor. HTTP '
                + response.status
            );
        }

        const data = await response.json();

        if (!response.ok) {

            throw new Error(
                data.errors
                    ? Object.values(data.errors).flat().join('\n')
                    : data.message || 'No se pudo completar la operación.'
            );
        }

        return data;
    }

    /*
     * Abrir el modal desde la tabla existente.
     */

    document.querySelectorAll('.btn-receta-pdf')
        .forEach(button => {

            button.addEventListener('click', async function () {

                if (ocupado) return;

                const actual = ++version;

                busquedaMedico++;

                clearTimeout(timer);

                form.reset();

                limpiarError();

                limpiarPaciente();

                medicos.replaceChildren();

                formulaId = this.dataset.id;

                campo('uuid').value = crypto.randomUUID();

                campo('cedula_medico').value = '';

                medico.value = '';

                tratamientoListo = false;

                document.getElementById('rvFormula').textContent =
                    this.dataset.codigo;

                document.getElementById('rvResumen').textContent =
                    'Cargando tratamiento...';

                document.getElementById('rvPosologia').value = '';

                actualizarBoton();

                modal.show();

                try {

                    const data = await solicitar(
                        `${base}/formula/${formulaId}/tratamiento`
                    );

                    if (actual !== version) return;

                    const unidad = data.presentacion === 'sobres'
                        ? 'sobres'
                        : 'cápsulas';

                    document.getElementById('rvFormula').textContent =
                        `${data.codigo} — ${data.nombre}`;

                    document.getElementById('rvResumen').textContent =
                        `${data.unidades_diarias} ${unidad}/día | `
                        + `${data.dias_tratamiento} días | `
                        + `Total: ${data.total_unidades} ${unidad}`;

                    document.getElementById('rvPosologia').value =
                        data.posologia;

                    tratamientoListo = true;

                } catch (error) {

                    if (actual === version) {
                        mostrarError(error.message);
                    }

                } finally {

                    actualizarBoton();
                }

            });
        });

    /*
     * Autocomplete de médicos asignados.
     */

    medico.addEventListener('input', function () {

        const actual = ++busquedaMedico;

        campo('cedula_medico').value = '';

        limpiarPaciente();

        actualizarBoton();

        clearTimeout(timer);

        medicos.replaceChildren();

        const q = medico.value.trim();

        if (q.length < 2) return;

        timer = setTimeout(async () => {

            try {

                const data = await solicitar(
                    `${base}/medicos/buscar?q=${encodeURIComponent(q)}`
                );

                if (actual !== busquedaMedico) return;

                medicos.replaceChildren();

                if (!data.length) {

                    const mensaje = document.createElement('div');

                    mensaje.className = 'list-group-item text-muted';

                    mensaje.textContent =
                        'No hay médicos asignados con firma registrada.';

                    medicos.appendChild(mensaje);
                }

                data.forEach(item => {

                    const button = document.createElement('button');

                    button.type = 'button';

                    button.className =
                        'list-group-item list-group-item-action';

                    button.textContent =
                        `${item.label} — ${item.cedula}`;

                    button.addEventListener('click', () => {

                        busquedaMedico++;

                        campo('cedula_medico').value = item.cedula;

                        medico.value = item.label;

                        medicos.replaceChildren();

                        limpiarPaciente();

                        actualizarBoton();
                    });

                    medicos.appendChild(button);
                });

            } catch (error) {

                if (actual === busquedaMedico) {
                    mostrarError(error.message);
                }
            }

        }, 250);
    });

    /*
     * Buscar paciente del historial independiente.
     */

    btnPaciente.addEventListener('click', async () => {

        limpiarError();

        if (!campo('cedula_medico').value) {

            mostrarError('Seleccione primero el médico.');

            return;
        }

        if (!campo('identificacion').value.trim()) {

            mostrarError('Ingrese la identificación del paciente.');

            return;
        }

        if (!campo('consentimiento').checked) {

            mostrarError(
                'Confirme la autorización para consultar datos del paciente.'
            );

            return;
        }

        const actual = ++busquedaPaciente;

        btnPaciente.disabled = true;

        try {

            const data = await solicitar(
                `${base}/pacientes/buscar`,
                {
                    cedula_medico: campo('cedula_medico').value,
                    tipo_identificacion: campo('tipo_identificacion').value,
                    identificacion: campo('identificacion').value,
                    consentimiento: true,
                }
            );

            if (actual !== busquedaPaciente) return;

            limpiarPaciente();

            if (data.encontrado) {

                const paciente = data.paciente;

                [
                    'nombres',
                    'apellidos',
                    'fecha_nacimiento',
                    'direccion',
                    'telefono'
                ].forEach(nombre => {

                    campo(nombre).value = paciente[nombre] ?? '';
                });

                calcularEdad();
            }

            document.getElementById('rvPacienteMensaje').textContent =
                data.encontrado
                    ? 'Paciente encontrado. Verifique sus datos.'
                    : 'Paciente nuevo. Complete los datos.';

        } catch (error) {

            if (actual === busquedaPaciente) {
                mostrarError(error.message);
            }

        } finally {

            btnPaciente.disabled = false;
        }
    });

    campo('identificacion')
        .addEventListener('input', limpiarPaciente);

    campo('tipo_identificacion')
        .addEventListener('change', limpiarPaciente);

    campo('fecha_nacimiento')
        .addEventListener('change', calcularEdad);

    /*
     * Generar receta y descargar.
     */

    form.addEventListener('submit', async event => {

        event.preventDefault();

        if (
            ocupado
            || !tratamientoListo
            || !form.reportValidity()
            || !campo('cedula_medico').value
        ) return;

        limpiarError();

        const datos = Object.fromEntries(new FormData(form));

        delete datos._token;

        ocupado = true;

        const controles = Array.from(
            form.querySelectorAll('input, select, textarea, button')
        );

        const estados = controles.map(el => el.disabled);

        controles.forEach(el => el.disabled = true);

        btnGenerar.textContent = 'Generando PDF...';

        try {

            const data = await solicitar(
                `${base}/formula/${formulaId}/generar`,
                datos
            );

            if (!data.success || !data.download_url) {

                throw new Error(
                    'No se pudo obtener el documento.'
                );
            }

            window.location.assign(data.download_url);

            modal.hide();

        } catch (error) {

            mostrarError(error.message);

        } finally {

            ocupado = false;

            controles.forEach((el, index) => {

                el.disabled = estados[index];
            });

            btnGenerar.textContent = 'Generar y descargar PDF';

            actualizarBoton();
        }
    });

    modalEl.addEventListener('hide.bs.modal', event => {

        if (ocupado) {

            // Permitir cerrar una vez finalizada la operación
            // mediante el bloque finally.
            if (!btnGenerar.disabled) return;
        }

        version++;

        busquedaMedico++;

        busquedaPaciente++;

        clearTimeout(timer);
    });
});
</script>