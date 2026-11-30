@extends('medico.layouts.app')

@section('title', 'Resumen del tratamiento')

@section('content')

<a
    href="{{ route('medico.dashboard') }}"
    class="back-link"
>
    &larr; Volver al inicio
</a>

<div class="page-header">

    <h1>Resumen del tratamiento</h1>

    <p class="text-muted">
        Revise la composición y las indicaciones
        de la fórmula.
    </p>

</div>

<!-- COMPOSICIÓN DE LA FÓRMULA -->

<div class="card section-card">

    <h2 class="section-title">
        {{ $nombreFormula }}
    </h2>

    @if($codigoOriginal)

        <p class="text-muted">
            Fórmula base:
            <strong>{{ $codigoOriginal }}</strong>
        </p>

        <div class="origin-notice">
            Si conserva la composición institucional,
            se utilizará la fórmula existente.

            Si modifica los activos o concentraciones,
            se generará una nueva fórmula independiente.
        </div>

    @else

        <p class="text-muted">
            Fórmula personalizada.
        </p>

    @endif

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>#</th>
                    <th>Activo</th>
                    <th>Cantidad diaria</th>
                    <th>Unidad</th>
                </tr>
            </thead>

            <tbody>

                @foreach($items as $index => $item)

                    <tr>

                        <td>{{ $index + 1 }}</td>

                        <td>
                            <strong>
                                {{ $item['nombre'] }}
                            </strong>
                        </td>

                        <td>

                            {{ rtrim(
                                rtrim(
                                    number_format(
                                        (float) $item['cantidad'],
                                        6,
                                        '.',
                                        ''
                                    ),
                                    '0'
                                ),
                                '.'
                            ) }}

                        </td>

                        <td>{{ $item['unidad'] }}</td>

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

</div>

<!-- RESULTADOS DEL TRATAMIENTO -->

<div class="card section-card">

    <h2 class="section-title">
        Cantidad del tratamiento
    </h2>

    @if($resumen)

        <div class="result-grid">

            <div class="result-card">

                <div class="result-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="28"
                        height="28"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path d="m10.5 20.5 10-10a5 5 0 0 0-7-7l-10 10a5 5 0 0 0 7 7Z"/>
                        <path d="m8.5 8.5 7 7"/>
                    </svg>

                </div>

                <small>
                    Cápsulas diarias
                </small>

                <strong id="resultado-diarias">

                    {{ $resumen['capsulas_diarias'] }}

                </strong>

                <span>cápsulas por día</span>

            </div>

            <div class="result-card">

                <div class="result-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="28"
                        height="28"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="3" y="5" width="18" height="16" rx="2"/>
                        <path d="M16 3v4M8 3v4M3 10h18"/>
                    </svg>

                </div>

                <small>
                    Duración del tratamiento
                </small>

                <strong>
                    30
                </strong>

                <span>días</span>

            </div>

            <div class="result-card main-result">

                <div class="result-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="28"
                        height="28"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="5" y="7" width="14" height="14" rx="2"/>
                        <path d="M8 3h8v4H8z"/>
                        <path d="M9 13h6M12 10v6"/>
                    </svg>

                </div>

                <small>
                    Total del tratamiento
                </small>

                <strong id="resultado-total">

                    {{ $resumen['total_capsulas'] }}

                </strong>

                <span>cápsulas totales</span>

            </div>

        </div>

        <p class="text-muted helper-text">

            Cantidades calculadas automáticamente
            para un tratamiento de 30 días.

            Resultado preliminar sujeto a revisión técnica.

        </p>

    @else

        <div class="error-message">

            {{ $errorCalculo
                ?? 'No fue posible calcular la fórmula.' }}

        </div>

    @endif

</div>

<!-- POSOLOGÍA -->

<div class="card section-card">

    <h2 class="section-title">

        Posología e indicaciones

    </h2>

    @if($resumen)

        <div class="posology-summary">

            <small>
                Posología calculada
            </small>

            <p id="posologia-calculada">

                {{ $posologia }}

            </p>

        </div>

    @endif

    <label for="indicaciones">

        <strong>
            Indicaciones adicionales
        </strong>

        <small class="text-muted">
            (Opcional)
        </small>

    </label>

    <textarea
        id="indicaciones"
        class="search-input"
        rows="4"
        maxlength="2000"
        placeholder="Ingrese horarios, indicaciones de administración u otras observaciones."
        style="margin-top: 12px;"
    >{{ $indicaciones }}</textarea>

    <p class="text-muted helper-text">

        Las indicaciones adicionales se incorporarán
        a la receta médica.

    </p>

</div>

<!-- PROFESIONAL RESPONSABLE -->

<div class="card section-card">

    <h3 class="section-title">

        Profesional responsable

    </h3>

    <strong>
        {{ $medico->full_name }}
    </strong>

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
        href="{{ route('medico.dashboard') }}"
        class="button button-outline"
    >
        Volver al inicio
    </a>

    <button
        type="button"
        id="btn-guardar"
        class="button"
        @if(!$resumen) disabled @endif
    >
        Continuar con datos del paciente
    </button>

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
        margin-top: 0;
        margin-bottom: 20px;
    }

    .origin-notice {
        background: #e8f1ef;
        border: 1px solid #d1e2dd;
        border-radius: 8px;
        padding: 14px;
        color: #245750;
        font-size: 14px;
        line-height: 1.6;
        margin-bottom: 20px;
    }

    .result-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }

    .result-card {
        background: #f3f7f6;
        border: 1px solid #dce5e2;
        padding: 25px 15px;
        border-radius: 10px;
        text-align: center;
    }

    .result-icon {
        color: #245750;
        margin-bottom: 16px;
    }

    .result-card small {
        display: block;
        font-size: 13px;
        color: #607078;
        margin-bottom: 12px;
        min-height: 30px;
    }

    .result-card strong {
        display: block;
        font-size: 42px;
        color: #245750;
        overflow-wrap: anywhere;
        margin-bottom: 8px;
    }

    .result-card span {
        font-size: 13px;
        color: #607078;
    }

    .main-result {
        background: #245750;
        border-color: #245750;
    }

    .main-result .result-icon,
    .main-result small,
    .main-result strong,
    .main-result span {
        color: #ffffff;
    }

    .posology-summary {
        background: #e8f1ef;
        border: 1px solid #d1e2dd;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 24px;
        color: #245750;
    }

    .posology-summary small {
        font-size: 13px;
    }

    .posology-summary p {
        font-size: 18px;
        font-weight: 600;
        margin: 10px 0 0;
        line-height: 1.6;
    }

    textarea.search-input {
        resize: vertical;
        font-family: inherit;
        line-height: 1.6;
        min-height: 100px;
    }

    .helper-text {
        font-size: 13px;
        line-height: 1.6;
        margin-bottom: 0;
    }

    .error-message,
    .success-message {
        padding: 16px;
        border-radius: 8px;
        margin: 18px 0;
        line-height: 1.5;
        white-space: pre-line;
    }

    .error-message {
        background: #fef2f2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .success-message {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }

    .action-bar {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 30px;
    }

    @media (max-width: 768px) {

        .result-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .main-result {
            grid-column: 1 / -1;
        }

        .result-card {
            padding: 20px 12px;
        }

        .result-card strong {
            font-size: 34px;
        }

        .result-card small {
            font-size: 12px;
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

    const URL_GUARDAR =
        {{ Illuminate\Support\Js::from(
            route('medico.formulas.tratamiento.guardar')
        ) }};

    const CSRF_TOKEN = document
        .querySelector('meta[name="csrf-token"]')
        .getAttribute('content');

    const indicaciones =
        document.getElementById('indicaciones');

    const btnGuardar =
        document.getElementById('btn-guardar');

    const errorBox =
        document.getElementById('mensaje-error');

    const successBox =
        document.getElementById('mensaje-exito');

    let guardando = false;

    indicaciones.addEventListener('input', function () {

        successBox.hidden = true;

        errorBox.hidden = true;

    });

    btnGuardar.addEventListener('click', async function () {

        if (guardando || btnGuardar.disabled) {
            return;
        }

        errorBox.hidden = true;

        successBox.hidden = true;

        guardando = true;

        btnGuardar.disabled = true;

        indicaciones.disabled = true;

        btnGuardar.textContent = 'Guardando...';

        try {

            const response = await fetch(URL_GUARDAR, {

                method: 'POST',

                headers: {

                    'Content-Type': 'application/json',

                    'Accept': 'application/json',

                    'X-CSRF-TOKEN': CSRF_TOKEN,

                    'X-Requested-With': 'XMLHttpRequest'

                },

                // Únicamente se envían las indicaciones.
                // El cálculo se realiza en el servidor.

                body: JSON.stringify({

                    indicaciones:
                        indicaciones.value.trim(),

                })

            });

            if (response.status === 419) {

                throw new Error(
                    'La sesión ha expirado.'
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
                    mensaje || 'No se pudo guardar el tratamiento.'
                );
            }

            if (!data.success) {

                throw new Error(
                    data.message || 'No se pudo guardar el tratamiento.'
                );
            }

            document.getElementById(
                'resultado-diarias'
            ).textContent =
                data.resultado.capsulas_diarias;

            document.getElementById(
                'resultado-total'
            ).textContent =
                data.resultado.total_capsulas;

            document.getElementById(
                'posologia-calculada'
            ).textContent =
                data.resultado.posologia;

            if (data.success && data.redirect) {

    window.location.assign(data.redirect);

    return;

}

successBox.textContent = data.message;

successBox.hidden = false;

        } catch (error) {

            errorBox.textContent = error.message;

            errorBox.hidden = false;

        } finally {

            guardando = false;

            btnGuardar.disabled = false;

            indicaciones.disabled = false;

            btnGuardar.textContent =
                'Continuar con datos del paciente';

        }

    });

});

</script>

@endpush