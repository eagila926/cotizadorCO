@extends('medico.layouts.app')

@section('title', 'Registro del paciente')

@section('content')

<a
    href="{{ route('medico.formulas.posologia') }}"
    class="back-link"
>
    &larr; Volver al tratamiento
</a>

<div class="page-header">

    <h1>Registro del paciente</h1>

    <p class="text-muted">
        Complete los datos del paciente para registrar
        la prescripción médica.
    </p>

</div>

<!-- RESUMEN DEL TRATAMIENTO -->

<div class="card section-card">

    <h2 class="section-title">
        {{ $nombreFormula }}
    </h2>

    @if($codigoOriginal)

        <p class="text-muted">

            Fórmula institucional de referencia:

            <strong>{{ $codigoOriginal }}</strong>

        </p>

    @endif

    <div class="summary-grid">

        <div class="summary-item">

            <small>Cápsulas diarias</small>

            <strong>{{ $capsulasDiarias }}</strong>

        </div>

        <div class="summary-item">

            <small>Duración del tratamiento</small>

            <strong>30 días</strong>

        </div>

        <div class="summary-item summary-primary">

            <small>Total cápsulas</small>

            <strong>{{ $totalCapsulas }}</strong>

        </div>

    </div>

    <div class="posology">

        <strong>Posología</strong>

        <p>{{ $posologia }}</p>

        @if($indicaciones)

            <p>{{ $indicaciones }}</p>

        @endif

    </div>

</div>

<form
    id="form-paciente"
    method="POST"
    action="{{ route('medico.prescripciones.guardar') }}"
>

    @csrf

    <input type="hidden" name="uuid" value="{{ $uuid }}">

    <!-- DATOS DE PRESCRIPCIÓN -->

    <div class="card section-card">

        <h2 class="section-title">
            Datos de prescripción
        </h2>

        <div class="patient-grid">

            <div class="field">

                <label for="fecha_prescripcion">

                    Fecha de registro

                </label>

                <input
                    type="text"
                    id="fecha_prescripcion"
                    class="search-input readonly-input"
                    value="{{ now('America/Bogota')->format('d/m/Y') }}"
                    readonly
                >

                <small class="field-help">

                    La fecha definitiva se asignará al emitir la receta.

                </small>

            </div>

            <div class="field">

                <label for="ciudad_prescripcion">

                    Ciudad donde se prescribe *

                </label>

                <input
                    type="text"
                    id="ciudad_prescripcion"
                    name="ciudad_prescripcion"
                    class="search-input"
                    maxlength="100"
                    placeholder="Ej. Bogotá"
                    required
                >

            </div>

        </div>

    </div>

    <!-- IDENTIFICACIÓN DEL PACIENTE -->

    <div class="card section-card">

        <h2 class="section-title">
            Datos del paciente
        </h2>

        <div class="patient-grid">

            <div class="field">

                <label for="tipo_identificacion">

                    Tipo de documento *

                </label>

                <select
                    id="tipo_identificacion"
                    name="tipo_identificacion"
                    class="search-input"
                    required
                >

                    <option value="CC">
                        CC - Cédula de ciudadanía
                    </option>

                    <option value="CE">
                        CE - Cédula de extranjería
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

            <div class="field">

                <label for="identificacion">

                    Número de documento *

                </label>

                <div class="identification-group">

                    <input
                        type="text"
                        id="identificacion"
                        name="identificacion"
                        class="search-input"
                        maxlength="30"
                        autocomplete="off"
                        placeholder="Número de identificación"
                        required
                    >

                    <button
                        type="button"
                        id="btn-buscar"
                        class="button"
                    >
                        Buscar
                    </button>

                </div>

                <small class="field-help">

                    Consulte si el paciente ya se encuentra registrado.

                </small>

            </div>

            <!-- NOMBRES -->

            <div class="field">

                <label for="nombres">

                    Nombres *

                </label>

                <input
                    type="text"
                    id="nombres"
                    name="nombres"
                    class="search-input"
                    maxlength="100"
                    autocomplete="off"
                    placeholder="Nombres del paciente"
                    required
                >

            </div>

            <!-- APELLIDOS -->

            <div class="field">

                <label for="apellidos">

                    Apellidos *

                </label>

                <input
                    type="text"
                    id="apellidos"
                    name="apellidos"
                    class="search-input"
                    maxlength="100"
                    autocomplete="off"
                    placeholder="Apellidos del paciente"
                    required
                >

            </div>

            <!-- FECHA DE NACIMIENTO -->

            <div class="field">

                <label for="fecha_nacimiento">

                    Fecha de nacimiento *

                </label>

                <input
                    type="date"
                    id="fecha_nacimiento"
                    name="fecha_nacimiento"
                    class="search-input"
                    max="{{ now('America/Bogota')->format('Y-m-d') }}"
                    required
                >

            </div>

            <!-- EDAD -->

            <div class="field">

                <label for="edad">

                    Edad

                </label>

                <input
                    type="text"
                    id="edad"
                    class="search-input readonly-input"
                    placeholder="Cálculo automático"
                    readonly
                >

                <small class="field-help">

                    Calculada a partir de la fecha de nacimiento.

                </small>

            </div>

            <!-- DIRECCIÓN -->

            <div class="field full-width">

                <label for="direccion">

                    Dirección del paciente *

                </label>

                <input
                    type="text"
                    id="direccion"
                    name="direccion"
                    class="search-input"
                    maxlength="255"
                    autocomplete="off"
                    placeholder="Ingrese la dirección del paciente"
                    required
                >

            </div>

            <!-- TELÉFONO -->

            <div class="field full-width">

                <label for="telefono">

                    Teléfono celular *

                </label>

                <input
                    type="tel"
                    id="telefono"
                    name="telefono"
                    class="search-input"
                    maxlength="30"
                    autocomplete="off"
                    placeholder="Número de contacto"
                    required
                >

            </div>

        </div>

        <div
            id="mensaje-paciente"
            class="patient-message"
            role="status"
            hidden
        ></div>

    </div>

    <!-- CONSENTIMIENTO -->

    <div class="card section-card">

        <h2 class="section-title">

            Protección de datos personales

        </h2>

        <div class="consent-notice">

            <p>

                El profesional debe verificar que cuenta
                con la autorización o documentación
                correspondiente para el tratamiento de
                los datos personales del paciente.

            </p>

            <p>

                Esta sección registra la constancia del
                profesional y no sustituye el documento
                de autorización del paciente.

            </p>

        </div>

        <label class="consent-checkbox">

            <input
                type="checkbox"
                id="consentimiento"
                name="consentimiento"
                value="1"
                required
            >

            <span>

                Declaro que cuento con la autorización
                documentada correspondiente del paciente
                o de su representante autorizado.

            </span>

        </label>

        <div class="field" style="margin-top: 20px;">

            <label for="consentimiento_referencia">

                Referencia de la autorización *

            </label>

            <input
                type="text"
                id="consentimiento_referencia"
                name="consentimiento_referencia"
                class="search-input"
                maxlength="255"
                placeholder="Código o referencia del documento"
                required
            >

        </div>

    </div>

    <!-- PROFESIONAL RESPONSABLE -->

    <div class="card section-card">

        <h3 class="section-title">

            Profesional responsable

        </h3>

        <strong>{{ $medico->full_name }}</strong>

        <p class="text-muted">

            Identificación: {{ $medico->cedula }}

        </p>

    </div>

    <!-- MENSAJES -->

    <div
        id="mensaje-error"
        class="error-message"
        role="alert"
        hidden
    ></div>

    <div
        id="mensaje-exito"
        class="success-message"
        role="status"
        hidden
    ></div>

    <!-- ACCIONES -->

    <div class="action-bar">

        <a
            href="{{ route('medico.formulas.posologia') }}"
            class="button button-outline"
        >
            Volver al tratamiento
        </a>

        <button
            type="submit"
            id="btn-guardar"
            class="button"
        >
            Registrar prescripción
        </button>

    </div>

</form>

@endsection


@push('styles')

<style>

    [hidden] {
        display: none !important;
    }

    .section-card {
        margin-bottom: 22px;
    }

    .section-title {
        margin: 0 0 22px;
    }

    /* RESUMEN DEL TRATAMIENTO */

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .summary-item {
        background: #f3f7f6;
        border: 1px solid #dce5e2;
        border-radius: 8px;
        padding: 20px 12px;
        text-align: center;
    }

    .summary-item small {
        display: block;
        color: #607078;
        margin-bottom: 12px;
    }

    .summary-item strong {
        display: block;
        color: #245750;
        font-size: 30px;
    }

    .summary-primary {
        background: #245750;
        border-color: #245750;
    }

    .summary-primary small,
    .summary-primary strong {
        color: white;
    }

    .posology {
        background: #e8f1ef;
        border-radius: 8px;
        padding: 16px;
        margin-top: 20px;
        line-height: 1.6;
    }

    .posology p {
        margin-bottom: 0;
    }

    /* FORMULARIO */

    .patient-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 22px;
    }

    .field {
        min-width: 0;
    }

    .field label {
        display: block;
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .field-help {
        display: block;
        font-size: 12px;
        color: #607078;
        line-height: 1.5;
        margin-top: 7px;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .identification-group {
        display: flex;
        align-items: stretch;
        gap: 8px;
    }

    .identification-group input {
        min-width: 0;
    }

    .identification-group .button {
        flex-shrink: 0;
    }

    .readonly-input {
        background: #f0f4f3 !important;
        color: #245750;
        cursor: default;
    }

    input[type="date"].search-input {
        min-width: 0;
        min-height: 46px;
    }

    .patient-message {
        background: #e8f1ef;
        color: #245750;
        padding: 12px;
        border-radius: 6px;
        margin-top: 20px;
        font-size: 14px;
        line-height: 1.6;
    }

    /* CONSENTIMIENTO */

    .consent-notice {
        background: #f4f6f9;
        border: 1px solid #dce3e8;
        border-radius: 8px;
        padding: 16px;
        font-size: 14px;
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .consent-notice p:first-child {
        margin-top: 0;
    }

    .consent-notice p:last-child {
        margin-bottom: 0;
    }

    .consent-checkbox {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        line-height: 1.6;
        cursor: pointer;
    }

    .consent-checkbox input {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
        accent-color: #245750;
        margin-top: 3px;
    }

    /* MENSAJES */

    .error-message,
    .success-message {
        padding: 16px;
        border-radius: 8px;
        line-height: 1.6;
        margin-bottom: 22px;
        white-space: pre-line;
    }

    .error-message {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .success-message {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }

    /* ACCIONES */

    .action-bar {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 30px;
    }

    /* RESPONSIVE */

    @media (max-width: 768px) {

        .patient-grid {
            grid-template-columns: 1fr;
            gap: 18px;
        }

        .summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .summary-primary {
            grid-column: 1 / -1;
        }

        .summary-item strong {
            font-size: 26px;
        }

        .action-bar {
            flex-direction: column;
        }

        .action-bar .button {
            width: 100%;
        }

    }

</style>

@endpush


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    /*
    |--------------------------------------------------------------------------
    | Configuración
    |--------------------------------------------------------------------------
    */

    const URL_BUSCAR =
        {{ Illuminate\Support\Js::from(
            route('medico.pacientes.buscar')
        ) }};

    const URL_GUARDAR =
        {{ Illuminate\Support\Js::from(
            route('medico.prescripciones.guardar')
        ) }};

    const UUID =
        {{ Illuminate\Support\Js::from($uuid) }};

    const HOY_COLOMBIA =
        {{ Illuminate\Support\Js::from(
            now('America/Bogota')->format('Y-m-d')
        ) }};

    const CSRF = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');

    const form =
        document.getElementById('form-paciente');

    const ciudad =
        document.getElementById('ciudad_prescripcion');

    const tipo =
        document.getElementById('tipo_identificacion');

    const identificacion =
        document.getElementById('identificacion');

    const nombres =
        document.getElementById('nombres');

    const apellidos =
        document.getElementById('apellidos');

    const fechaNacimiento =
        document.getElementById('fecha_nacimiento');

    const edad =
        document.getElementById('edad');

    const direccion =
        document.getElementById('direccion');

    const telefono =
        document.getElementById('telefono');

    const consentimiento =
        document.getElementById('consentimiento');

    const referencia =
        document.getElementById('consentimiento_referencia');

    const btnBuscar =
        document.getElementById('btn-buscar');

    const btnGuardar =
        document.getElementById('btn-guardar');

    const mensajePaciente =
        document.getElementById('mensaje-paciente');

    const errorBox =
        document.getElementById('mensaje-error');

    const successBox =
        document.getElementById('mensaje-exito');

    let guardando = false;

    let buscando = false;

    let registrado = false;


    /*
    |--------------------------------------------------------------------------
    | Calcular edad automáticamente
    |--------------------------------------------------------------------------
    */

    function calcularEdad() {

        if (!fechaNacimiento.value) {

            edad.value = '';

            return;

        }

        const nacimiento =
            fechaNacimiento.value.split('-').map(Number);

        const hoy =
            HOY_COLOMBIA.split('-').map(Number);

        const [anioNacimiento, mesNacimiento, diaNacimiento] =
            nacimiento;

        const [anioActual, mesActual, diaActual] = hoy;

        if (fechaNacimiento.value > HOY_COLOMBIA) {

            edad.value = '';

            fechaNacimiento.setCustomValidity(
                'La fecha de nacimiento no puede ser futura.'
            );

            return;

        }

        fechaNacimiento.setCustomValidity('');

        let edadCalculada =
            anioActual - anioNacimiento;

        if (

            mesActual < mesNacimiento

            ||

            (
                mesActual === mesNacimiento
                && diaActual < diaNacimiento
            )

        ) {

            edadCalculada--;

        }

        if (edadCalculada < 0) {

            edad.value = '';

            return;

        }

        edad.value = edadCalculada === 1
            ? '1 año'
            : `${edadCalculada} años`;

    }

    fechaNacimiento.addEventListener(
        'change',
        calcularEdad
    );

    fechaNacimiento.addEventListener(
        'input',
        calcularEdad
    );


    /*
    |--------------------------------------------------------------------------
    | Peticiones al servidor
    |--------------------------------------------------------------------------
    */

    async function enviar(url, datos) {

        const response = await fetch(url, {

            method: 'POST',

            headers: {

                'Content-Type': 'application/json',

                'Accept': 'application/json',

                'X-CSRF-TOKEN': CSRF,

                'X-Requested-With': 'XMLHttpRequest',

            },

            body: JSON.stringify(datos),

        });

        if (response.status === 419) {

            throw new Error(
                'La sesión ha expirado.'
            );

        }

        const contentType =
            response.headers.get('content-type') || '';

        if (!contentType.includes('application/json')) {

            throw new Error(
                'No se recibió una respuesta válida del servidor.'
            );

        }

        const data = await response.json();

        if (!response.ok) {

            const mensaje = data.errors
                ? Object.values(data.errors)
                    .flat()
                    .join('\n')
                : data.message;

            throw new Error(
                mensaje || 'No se pudo realizar la operación.'
            );

        }

        return data;
    }


    /*
    |--------------------------------------------------------------------------
    | Mensajes
    |--------------------------------------------------------------------------
    */

    function mostrarError(mensaje) {

        errorBox.textContent = mensaje;

        errorBox.hidden = false;

        successBox.hidden = true;

        errorBox.scrollIntoView({

            behavior: 'smooth',

            block: 'center',

        });

    }


    /*
    |--------------------------------------------------------------------------
    | Limpiar datos del paciente
    |--------------------------------------------------------------------------
    */

    function limpiarPaciente() {

        nombres.value = '';

        apellidos.value = '';

        fechaNacimiento.value = '';

        fechaNacimiento.setCustomValidity('');

        edad.value = '';

        direccion.value = '';

        telefono.value = '';

        consentimiento.checked = false;

        referencia.value = '';

        mensajePaciente.hidden = true;

    }

    tipo.addEventListener(
        'change',
        limpiarPaciente
    );

    identificacion.addEventListener(
        'input',
        limpiarPaciente
    );


    /*
    |--------------------------------------------------------------------------
    | Buscar paciente registrado
    |--------------------------------------------------------------------------
    */

    btnBuscar.addEventListener(
        'click',
        async function () {

            if (buscando || guardando || registrado) {
                return;
            }

            const documento =
                identificacion.value.trim();

            if (!documento) {

                mostrarError(
                    'Ingrese la identificación del paciente.'
                );

                identificacion.focus();

                return;

            }

            errorBox.hidden = true;

            buscando = true;

            const camposBusqueda = [

                tipo,
                identificacion,
                nombres,
                apellidos,
                fechaNacimiento,
                direccion,
                telefono,
                consentimiento,
                referencia,
                btnBuscar,
                btnGuardar,

            ];

            camposBusqueda.forEach(campo => {

                campo.disabled = true;

            });

            btnBuscar.textContent = 'Buscando...';

            try {

                const data = await enviar(
                    URL_BUSCAR,
                    {

                        tipo_identificacion: tipo.value,

                        identificacion: documento,

                    }
                );

                limpiarPaciente();

                if (data.encontrado) {

                    nombres.value =
                        data.paciente.nombres ?? '';

                    apellidos.value =
                        data.paciente.apellidos ?? '';

                    fechaNacimiento.value =
                        data.paciente.fecha_nacimiento ?? '';

                    direccion.value =
                        data.paciente.direccion ?? '';

                    telefono.value =
                        data.paciente.telefono ?? '';

                    calcularEdad();

                    mensajePaciente.textContent =
                        'Paciente encontrado. '
                        + 'Verifique y complete los datos antes de continuar.';

                } else {

                    mensajePaciente.textContent =
                        'Paciente nuevo. Complete los datos solicitados.';

                }

                mensajePaciente.hidden = false;

            } catch (error) {

                mostrarError(error.message);

            } finally {

                buscando = false;

                camposBusqueda.forEach(campo => {

                    campo.disabled = false;

                });

                btnBuscar.textContent = 'Buscar';

            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | Registrar prescripción
    |--------------------------------------------------------------------------
    */

    form.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();

            if (guardando || buscando || registrado) {
                return;
            }

            errorBox.hidden = true;

            successBox.hidden = true;

            calcularEdad();

            if (!form.reportValidity()) {
                return;
            }

            if (!fechaNacimiento.value || !edad.value) {

                mostrarError(
                    'Ingrese una fecha de nacimiento válida.'
                );

                return;

            }

            /*
             * La edad y fecha de prescripción
             * se determinan en el servidor.
             */

            const datos = {

                uuid: UUID,

                ciudad_prescripcion:
                    ciudad.value.trim(),

                tipo_identificacion:
                    tipo.value,

                identificacion:
                    identificacion.value.trim(),

                nombres:
                    nombres.value.trim(),

                apellidos:
                    apellidos.value.trim(),

                fecha_nacimiento:
                    fechaNacimiento.value,

                direccion:
                    direccion.value.trim(),

                telefono:
                    telefono.value.trim(),

                consentimiento:
                    consentimiento.checked,

                consentimiento_referencia:
                    referencia.value.trim(),

            };

            guardando = true;

            const campos = form.querySelectorAll(
                'input, select, button'
            );

            campos.forEach(campo => {

                campo.disabled = true;

            });

            btnGuardar.textContent = 'Registrando...';

            try {

                const data = await enviar(
                    URL_GUARDAR,
                    datos
                );

                if (!data.success) {

                    throw new Error(
                        data.message
                        || 'No se pudo registrar la prescripción.'
                    );

                }

                registrado = true;
 
                if (data.redirect) {

                    window.location.assign(data.redirect);

                    return;

                }

                successBox.textContent =
                    data.message;

                successBox.hidden = false;

                btnGuardar.textContent =
                    'Prescripción registrada';

                successBox.scrollIntoView({

                    behavior: 'smooth',

                    block: 'center',

                });

            } catch (error) {

                mostrarError(error.message);

            } finally {

                guardando = false;

                if (!registrado) {

                    campos.forEach(campo => {

                        campo.disabled = false;

                    });

                    btnGuardar.textContent =
                        'Registrar prescripción';

                }

            }

        }
    );

    /*
     * Inicialización.
     */

    calcularEdad();

});

</script>

@endpush