@extends('medico.layouts.app')

@section('title', 'Editor de fórmulas')

@section('content')

<a
    href="{{ $formula
        ? route('medico.formulas.detalle', $formula->id)
        : route('medico.dashboard') }}"
    class="back-link"
>
    &larr; Volver
</a>

<div class="page-header">

    <h1>
        {{ $formula
            ? 'Personalizar fórmula'
            : 'Crear fórmula personalizada' }}
    </h1>

    <p class="text-muted">
        Seleccione los activos y configure sus concentraciones.
    </p>

</div>

@if($formula)

    <div class="origin-notice">

        <strong>Fórmula original:</strong>

        {{ $formula->codigo }}
        — {{ $formula->nombre_etiqueta }}

        <p>
            Las modificaciones no afectarán
            la fórmula institucional original.
        </p>

    </div>

@endif

<!-- NOMBRE DE LA FÓRMULA -->

<div class="card section-card">

    <label for="nombre-formula">
        <strong>Nombre de la fórmula</strong>
    </label>

    <input
        type="text"
        id="nombre-formula"
        class="search-input"
        maxlength="150"
        value="{{ $formula?->nombre_etiqueta ?? '' }}"
        placeholder="Ingrese el nombre de la fórmula"
        style="margin-top: 12px;"
        required
    >

</div>

<!-- BUSCADOR DE ACTIVOS -->

<div class="card section-card">

    <h2 class="section-title">
        Agregar activos
    </h2>

    <div class="search-container">

        <input
            type="search"
            id="buscar-activo"
            class="search-input"
            placeholder="Buscar activo por nombre o código..."
            autocomplete="off"
        >

        <div
            id="resultados-busqueda"
            class="search-results"
            hidden
        ></div>

    </div>

    <p class="text-muted helper-text">
        Ingrese al menos dos caracteres para buscar.
    </p>

</div>

<!-- COMPOSICIÓN -->

<div class="card section-card">

    <div class="composition-header">

        <h2 class="section-title">
            Activos seleccionados
        </h2>

        <span id="contador-activos" class="counter">
            0 / {{ $maxActivos }}
        </span>

    </div>

    <div class="progress-track">
        <div id="progress-value" class="progress-value"></div>
    </div>

    <div id="limite-alerta" class="alert" hidden>

        Se ha alcanzado o superado el máximo permitido
        de {{ $maxActivos }} activos.

    </div>

    <div class="table-wrapper">

        <table class="composition-table">

            <thead>

                <tr>
                    <th>Activo</th>
                    <th>Concentración</th>
                    <th>Unidad</th>
                    <th>Mínimo</th>
                    <th>Máximo</th>
                    <th>Acción</th>
                </tr>

            </thead>

            <tbody id="tabla-activos">
            </tbody>

        </table>

    </div>

    <div id="sin-activos" class="empty-state" hidden>

        No existen activos seleccionados.

        Utilice el buscador para agregar componentes.

    </div>

    <p class="text-muted helper-text">
        Los límites mostrados corresponden a la parametrización
        del catálogo y requieren validación profesional.
    </p>

</div>

<!-- MENSAJES -->

<div id="mensaje-error" class="message-error" role="alert" hidden>
</div>

<div id="mensaje-exito" class="message-success" role="status" hidden>
</div>

<!-- ACCIONES -->

<div class="card">

    <h3 class="section-title">
        Profesional responsable
    </h3>

    <p>
        {{ $medico->full_name }}
    </p>

    <div class="editor-actions">

        <a
            href="{{ route('medico.dashboard') }}"
            class="button button-outline"
        >
            Cancelar
        </a>

        <button
            type="button"
            id="guardar-composicion"
            class="button"
        >
            Continuar al cálculo de cápsulas
        </button>

    </div>

</div>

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
        margin: 0 0 18px;
    }

    .origin-notice {
        border: 1px solid #cdded9;
        border-radius: 8px;
        background: #e8f1ef;
        padding: 16px;
        margin-bottom: 22px;
        line-height: 1.5;
    }

    .origin-notice p {
        margin-bottom: 0;
    }

    .search-container {
        position: relative;
    }

    .search-results {
        position: absolute;
        top: calc(100% + 5px);
        left: 0;
        right: 0;
        background: white;
        border: 1px solid var(--border);
        border-radius: 8px;
        box-shadow: 0 8px 25px rgba(0,0,0,.12);
        max-height: 320px;
        overflow-y: auto;
        z-index: 100;
    }

    .search-option {
        display: block;
        width: 100%;
        text-align: left;
        border: none;
        border-bottom: 1px solid #edf0f2;
        background: white;
        padding: 14px;
        cursor: pointer;
        font-size: 14px;
    }

    .search-option:hover {
        background: #e8f1ef;
    }

    .search-option strong {
        display: block;
        margin-bottom: 6px;
    }

    .search-option small {
        color: #607078;
    }

    .search-message {
        padding: 16px;
        color: #607078;
    }

    .helper-text {
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 0;
    }

    .composition-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .composition-header .section-title {
        margin: 0;
    }

    .counter {
        background: #e8f1ef;
        color: #245750;
        padding: 8px 14px;
        border-radius: 7px;
        font-weight: bold;
    }

    .counter.limit-reached {
        background: #fff3cd;
        color: #856404;
    }

    .progress-track {
        height: 8px;
        background: #e1e8e6;
        border-radius: 20px;
        margin: 20px 0;
        overflow: hidden;
    }

    .progress-value {
        height: 100%;
        width: 0;
        background: #245750;
        transition: width .2s ease;
    }

    .quantity-input {
        width: 120px;
        min-width: 90px;
        border: 1px solid #dce3e8;
        border-radius: 6px;
        font-size: 15px;
        padding: 10px;
    }

    .quantity-input:focus {
        border-color: #245750;
        outline: none;
    }

    .remove-button {
        border: 1px solid #dc2626;
        color: #dc2626;
        background: white;
        border-radius: 6px;
        padding: 9px 12px;
        cursor: pointer;
    }

    .remove-button:hover {
        background: #dc2626;
        color: white;
    }

    .empty-state {
        padding: 35px 15px;
        text-align: center;
        color: #607078;
        line-height: 1.6;
    }

    .message-error,
    .message-success {
        padding: 16px;
        border-radius: 8px;
        margin-bottom: 20px;
        white-space: pre-line;
        line-height: 1.5;
    }

    .message-error {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
    }

    .message-success {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
    }

    .editor-actions {
        display: flex;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 12px;
        margin-top: 24px;
    }

    @media (max-width: 768px) {

        .composition-table {
            min-width: 650px;
        }

        .quantity-input {
            width: 100px;
        }

        .editor-actions {
            flex-direction: column;
        }

        .editor-actions .button {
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
    | Variables iniciales
    |--------------------------------------------------------------------------
    */

    const MAX_ACTIVOS = {{ $maxActivos }};

    const FORMULA_ID = {{ Illuminate\Support\Js::from($formula?->id) }};

    const URL_BUSCAR =
        {{ Illuminate\Support\Js::from(route('medico.formulas.activos.buscar')) }};

    const URL_VALIDAR =
        {{ Illuminate\Support\Js::from(route('medico.formulas.validar')) }};

    const CSRF_TOKEN = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');

    let items = {{ Illuminate\Support\Js::from($items) }};

    const buscador =
        document.getElementById('buscar-activo');

    const resultados =
        document.getElementById('resultados-busqueda');

    const tabla =
        document.getElementById('tabla-activos');

    const contador =
        document.getElementById('contador-activos');

    const progreso =
        document.getElementById('progress-value');

    const limiteAlerta =
        document.getElementById('limite-alerta');

    const sinActivos =
        document.getElementById('sin-activos');

    const btnGuardar =
        document.getElementById('guardar-composicion');

    const nombreFormula =
        document.getElementById('nombre-formula');

    const errorBox =
        document.getElementById('mensaje-error');

    const successBox =
        document.getElementById('mensaje-exito');

    let searchTimer = null;

    let searchController = null;

    let searchVersion = 0;


    /*
    |--------------------------------------------------------------------------
    | Mensajes
    |--------------------------------------------------------------------------
    */

    function limpiarMensajes() {

        errorBox.hidden = true;
        successBox.hidden = true;

    }

    function mostrarError(mensaje) {

        successBox.hidden = true;

        errorBox.textContent = mensaje;

        errorBox.hidden = false;

    }

    function mostrarExito(mensaje) {

        errorBox.hidden = true;

        successBox.textContent = mensaje;

        successBox.hidden = false;

    }


    /*
    |--------------------------------------------------------------------------
    | Construcción segura de elementos
    |--------------------------------------------------------------------------
    */

    function crearCelda(texto) {

        const td = document.createElement('td');

        td.textContent = texto ?? '-';

        return td;

    }

    function cancelarBusqueda() {

        searchVersion++;

        clearTimeout(searchTimer);

        if (searchController) {
            searchController.abort();
        }

        resultados.hidden = true;

    }


    /*
    |--------------------------------------------------------------------------
    | Actualizar contador
    |--------------------------------------------------------------------------
    */

    function actualizarContador() {

        const total = items.length;

        contador.textContent =
            `${total} / ${MAX_ACTIVOS} activos`;

        progreso.style.width =
            `${Math.min(100, total / MAX_ACTIVOS * 100)}%`;

        const limite = total >= MAX_ACTIVOS;

        contador.classList.toggle(
            'limit-reached',
            limite
        );

        limiteAlerta.hidden = !limite;

        buscador.disabled = limite;

        if (limite) {
            cancelarBusqueda();
        }

        sinActivos.hidden = total > 0;

        btnGuardar.disabled =
            total === 0 || total > MAX_ACTIVOS;

    }


    /*
    |--------------------------------------------------------------------------
    | Renderizar composición
    |--------------------------------------------------------------------------
    */

    function renderizarTabla() {

        tabla.replaceChildren();

        items.forEach(function (item, index) {

            const fila = document.createElement('tr');

            // Nombre del activo

            const tdNombre = document.createElement('td');

            const nombre = document.createElement('strong');

            nombre.textContent = item.nombre;

            tdNombre.appendChild(nombre);

            if (item.disponible === false) {

                const aviso = document.createElement('small');

                aviso.style.display = 'block';
                aviso.style.color = '#991b1b';

                aviso.textContent =
                    'Activo no disponible en el catálogo.';

                tdNombre.appendChild(aviso);

            }

            fila.appendChild(tdNombre);

            // Concentración editable

            const tdCantidad = document.createElement('td');

            const input = document.createElement('input');

            input.type = 'number';

            input.className = 'quantity-input';

            input.min = '0.000001';

            input.step = 'any';

            input.value = item.cantidad ?? '';

            input.setAttribute(
                'aria-label',
                `Concentración de ${item.nombre}`
            );

            input.addEventListener('input', function () {

                items[index].cantidad = this.value;

                limpiarMensajes();

            });

            tdCantidad.appendChild(input);

            fila.appendChild(tdCantidad);

            // Unidad y límites

            fila.appendChild(
                crearCelda(item.unidad)
            );

            fila.appendChild(
                crearCelda(item.minimo)
            );

            fila.appendChild(
                crearCelda(item.maximo)
            );

            // Eliminar activo

            const tdAccion = document.createElement('td');

            const eliminar = document.createElement('button');

            eliminar.type = 'button';

            eliminar.className = 'remove-button';

            eliminar.textContent = 'Eliminar';

            eliminar.addEventListener('click', function () {

                items.splice(index, 1);

                limpiarMensajes();

                renderizarTabla();

            });

            tdAccion.appendChild(eliminar);

            fila.appendChild(tdAccion);

            tabla.appendChild(fila);

        });

        actualizarContador();

    }


    /*
    |--------------------------------------------------------------------------
    | Agregar activo
    |--------------------------------------------------------------------------
    */

    function agregarActivo(activo) {

        limpiarMensajes();

        if (items.length >= MAX_ACTIVOS) {

            mostrarError(
                'No puede agregar más de 15 activos.'
            );

            return;

        }

        const existe = items.some(function (item) {

            return Number(item.cod_odoo)
                === Number(activo.cod_odoo);

        });

        if (existe) {

            mostrarError(
                'El activo ya está incluido en la fórmula.'
            );

            return;

        }

        items.push({

            cod_odoo: Number(activo.cod_odoo),

            nombre: activo.nombre,

            cantidad: '',

            unidad: activo.unidad,

            minimo: activo.minimo,

            maximo: activo.maximo,

            disponible: true,

        });

        cancelarBusqueda();

        buscador.value = '';

        renderizarTabla();

        const inputs = tabla.querySelectorAll(
            '.quantity-input'
        );

        inputs[inputs.length - 1]?.focus();

    }


    /*
    |--------------------------------------------------------------------------
    | Mostrar resultados
    |--------------------------------------------------------------------------
    */

    function mostrarResultadoTexto(texto) {

        resultados.replaceChildren();

        const mensaje = document.createElement('div');

        mensaje.className = 'search-message';

        mensaje.textContent = texto;

        resultados.appendChild(mensaje);

        resultados.hidden = false;

    }

    function mostrarResultados(activos) {

        resultados.replaceChildren();

        if (!activos.length) {

            mostrarResultadoTexto(
                'No se encontraron activos.'
            );

            return;

        }

        activos.forEach(function (activo) {

            const opcion = document.createElement('button');

            opcion.type = 'button';

            opcion.className = 'search-option';

            const nombre = document.createElement('strong');

            nombre.textContent = activo.nombre;

            const detalle = document.createElement('small');

            detalle.textContent =
                `Unidad: ${activo.unidad} | `
                + `Mín: ${activo.minimo ?? '-'} | `
                + `Máx: ${activo.maximo ?? '-'}`;

            opcion.appendChild(nombre);

            opcion.appendChild(detalle);

            opcion.addEventListener('click', function () {

                agregarActivo(activo);

            });

            resultados.appendChild(opcion);

        });

        resultados.hidden = false;

    }


    /*
    |--------------------------------------------------------------------------
    | Buscar activos mediante AJAX
    |--------------------------------------------------------------------------
    */

    buscador.addEventListener('input', function () {

        cancelarBusqueda();

        const q = this.value.trim();

        if (q.length < 2 || items.length >= MAX_ACTIVOS) {
            return;
        }

        const version = searchVersion;

        searchTimer = setTimeout(async function () {

            searchController = new AbortController();

            mostrarResultadoTexto('Buscando activos...');

            try {

                const url = new URL(
                    URL_BUSCAR,
                    window.location.origin
                );

                url.searchParams.set('q', q);

                const response = await fetch(url, {

                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },

                    signal: searchController.signal

                });

                if (!response.ok) {

                    throw new Error(
                        'No se pudo consultar el catálogo.'
                    );

                }

                const activos = await response.json();

                if (version !== searchVersion) {
                    return;
                }

                mostrarResultados(activos);

            } catch (error) {

                if (
                    error.name !== 'AbortError'
                    && version === searchVersion
                ) {

                    mostrarResultadoTexto(
                        error.message
                    );

                }

            }

        }, 300);

    });


    /*
    |--------------------------------------------------------------------------
    | Cerrar buscador
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', function (event) {

        if (
            !resultados.contains(event.target)
            && event.target !== buscador
        ) {

            cancelarBusqueda();

        }

    });


    /*
    |--------------------------------------------------------------------------
    | Guardar composición
    |--------------------------------------------------------------------------
    */

    nombreFormula.addEventListener(
        'input',
        limpiarMensajes
    );

    btnGuardar.addEventListener('click', async function () {

        limpiarMensajes();

        const nombre = nombreFormula.value.trim();

        if (!nombre) {

            mostrarError(
                'Ingrese un nombre para la fórmula.'
            );

            nombreFormula.focus();

            return;

        }

        if (
            items.length === 0
            || items.length > MAX_ACTIVOS
        ) {

            mostrarError(
                'Debe seleccionar entre 1 y 15 activos.'
            );

            return;

        }

        for (const item of items) {

            const cantidad = Number(item.cantidad);

            if (
                item.cantidad === ''
                || !Number.isFinite(cantidad)
                || cantidad <= 0
            ) {

                mostrarError(
                    `Ingrese una concentración válida para ${item.nombre}.`
                );

                return;

            }

            if (item.disponible === false) {

                mostrarError(
                    `Revise el activo no disponible: ${item.nombre}.`
                );

                return;

            }

        }

        const textoOriginal = btnGuardar.textContent;

        btnGuardar.disabled = true;

        btnGuardar.textContent = 'Validando...';

        try {

            const response = await fetch(URL_VALIDAR, {

                method: 'POST',

                headers: {

                    'Content-Type': 'application/json',

                    'Accept': 'application/json',

                    'X-CSRF-TOKEN': CSRF_TOKEN,

                    'X-Requested-With': 'XMLHttpRequest'

                },

                body: JSON.stringify({

                    formula_id: FORMULA_ID,

                    nombre: nombre,

                    items: items.map(function (item) {

                        return {

                            cod_odoo: item.cod_odoo,

                            cantidad: item.cantidad,

                            unidad: item.unidad,

                        };

                    })

                })

            });

            if (response.status === 419) {

                throw new Error(
                    'La sesión ha expirado. Vuelva a iniciar sesión.'
                );

            }

            const data = await response.json();

            if (!response.ok) {

                const errores = data.errors
                    ? Object.values(data.errors)
                        .flat()
                        .join('\n')
                    : data.message;

                throw new Error(
                    errores || 'No se pudo validar la fórmula.'
                );

            }

            if (data.success && data.redirect) {

                window.location.assign(data.redirect);

                return;
            }

            mostrarExito(data.message);

        } catch (error) {

            mostrarError(error.message);

        } finally {

            btnGuardar.textContent = textoOriginal;

            actualizarContador();

        }

    });


    /*
    |--------------------------------------------------------------------------
    | Inicialización
    |--------------------------------------------------------------------------
    */

    renderizarTabla();

});

</script>

@endpush