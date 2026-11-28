@extends('medico.layouts.app')

@section('title', 'Detalle de prescripción')

@section('content')

@php

    $p = $prescripcion;

    $paciente = $p->datos_paciente ?? [];

    $esInstitucional = str_starts_with(

        strtoupper(
            (string) $p->codigo_formula
        ),

        'FOTHESCO.'

    );

@endphp

<a

    href="{{ route('medico.prescripciones.historial') }}"

    class="back-link"

>

    &larr; Volver al historial

</a>

<!-- ENCABEZADO -->

<div class="page-header">

    <h1>{{ $p->nombre_formula }}</h1>

    <p class="text-muted">

        {{ $p->codigo_formula
            ?? 'Prescripción pendiente de confirmación' }}

    </p>

</div>

<!-- MENSAJES -->

@if(session('success'))

    <div class="success-message">

        {{ session('success') }}

    </div>

@endif

@if($errors->any())

    <div class="error-message">

        <strong>

            No fue posible completar la operación.

        </strong>

        <ul>

            @foreach($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </div>

@endif

<!-- ESTADO -->

@if($p->estado === 'anulada')

    <div class="error-message">

        Esta prescripción se encuentra anulada.

    </div>

@elseif($p->estado === 'emitida')

    <div class="success-message">

        <strong>

            Receta médica emitida correctamente.

        </strong>

        <p>

            El documento está disponible para visualizar
            o descargar.

        </p>

    </div>

@elseif($p->formula_id)

    <div class="success-message">

        <strong>

            Prescripción confirmada.

        </strong>

        <p>

            Puede continuar con la emisión
            de la receta médica.

        </p>

    </div>

@else

    <div class="alert" style="margin-bottom: 22px;">

        Revise los datos y confirme la prescripción
        para continuar.

    </div>

@endif

<!-- DATOS DE PRESCRIPCIÓN -->

<div class="card section-card">

    <h2>Datos de prescripción</h2>

    <div class="detail-grid">

        <div>

            <small>Fecha de registro</small>

            <p>

                {{ $p->created_at
                    ?->timezone('America/Bogota')
                    ->format('d/m/Y') }}

            </p>

        </div>

        <div>

            <small>Ciudad</small>

            <p>

                {{ $p->ciudad_prescripcion
                    ?? 'No registrada' }}

            </p>

        </div>

        <div>

            <small>Profesional responsable</small>

            <p>{{ $p->nombre_medico }}</p>

        </div>

        <div>

            <small>Estado</small>

            <p>

                @if($p->estado === 'anulada')

                    <span class="status status-danger">

                        Anulada

                    </span>

                @elseif($p->estado === 'emitida')

                    <span class="status status-success">

                        Emitida

                    </span>

                @elseif($p->formula_id)

                    <span class="status status-success">

                        Confirmada

                    </span>

                @else

                    <span class="status status-pending">

                        Borrador

                    </span>

                @endif

            </p>

        </div>

        @if($p->emitida_at)

            <div>

                <small>Fecha de emisión</small>

                <p>

                    {{ \Carbon\Carbon::parse(
                        $p->emitida_at
                    )->timezone(
                        'America/Bogota'
                    )->format('d/m/Y H:i') }}

                </p>

            </div>

        @endif

    </div>

</div>

<!-- PACIENTE -->

<div class="card section-card">

    <h2>Datos del paciente</h2>

    <div class="detail-grid">

        <div>

            <small>Nombre completo</small>

            <p>

                {{ $paciente['nombres'] ?? '' }}

                {{ $paciente['apellidos'] ?? '' }}

            </p>

        </div>

        <div>

            <small>Identificación</small>

            <p>

                {{ ($paciente['tipo_identificacion'] ?? '') === 'PA'
                    ? 'P'
                    : ($paciente['tipo_identificacion'] ?? '') }}

                {{ $paciente['identificacion'] ?? '' }}

            </p>

        </div>

        <div>

            <small>Edad registrada</small>

            <p>

                {{ isset($paciente['edad'])
                    ? $paciente['edad'] . ' años'
                    : 'No registrada' }}

            </p>

        </div>

        <div>

            <small>Teléfono</small>

            <p>

                {{ $paciente['telefono']
                    ?? 'No registrado' }}

            </p>

        </div>

        <div class="full-width">

            <small>Dirección</small>

            <p>

                {{ $paciente['direccion']
                    ?? 'No registrada' }}

            </p>

        </div>

    </div>

</div>

<!-- COMPOSICIÓN -->

<div class="card section-card">

    <div class="composition-header">

        <h2>Composición de la fórmula</h2>

        <span class="active-counter">

            {{ count($p->composicion ?? []) }}

            activos

        </span>

    </div>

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

                @forelse($p->composicion ?? [] as $index => $item)

                    <tr>

                        <td>{{ $index + 1 }}</td>

                        <td>

                            <strong>

                                {{ $item['nombre']
                                    ?? $item['activo']
                                    ?? '' }}

                            </strong>

                        </td>

                        <td>

                            {{ rtrim(rtrim(
                                number_format(
                                    (float) ($item['cantidad'] ?? 0),
                                    6,
                                    '.',
                                    ''
                                ),
                                '0'
                            ), '.') }}

                        </td>

                        <td>

                            {{ $item['unidad'] ?? '' }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="4">

                            No existen activos registrados.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<!-- TRATAMIENTO -->

<div class="card section-card">

    <h2>Tratamiento</h2>

    <div class="treatment-grid">

        <div class="result-card">

            <small>Cápsulas diarias</small>

            <strong>

                {{ $p->capsulas_diarias }}

            </strong>

            <span>Por día</span>

        </div>

        <div class="result-card">

            <small>Duración</small>

            <strong>

                {{ $p->dias_tratamiento }}

            </strong>

            <span>Días</span>

        </div>

        <div class="result-card result-primary">

            <small>Total cápsulas</small>

            <strong>

                {{ $p->total_capsulas }}

            </strong>

            <span>Unidades</span>

        </div>

    </div>

    <div class="posology-box">

        <strong>Posología</strong>

        <p>{{ $p->posologia }}</p>

        @if($p->indicaciones)

            <div class="additional-indications">

                <strong>

                    Indicaciones adicionales

                </strong>

                <p>{{ $p->indicaciones }}</p>

            </div>

        @endif

    </div>

</div>

<!-- FINALIZACIÓN -->

<div class="card section-card">

    <h2>Receta médica</h2>

    @if($p->estado === 'anulada')

        <div class="error-message">

            No es posible emitir una receta
            para una prescripción anulada.

        </div>

    @elseif($p->estado === 'emitida')

        <div class="document-card">

            <div class="document-icon">

                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="42"
                    height="42"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >

                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>

                    <path d="M14 2v6h6"/>

                    <path d="m9 15 2 2 4-4"/>

                </svg>

            </div>

            <div class="document-info">

                <strong>

                    Receta médica emitida

                </strong>

                <p>

                    {{ $p->nombre_formula }}

                </p>

                <small>

                    {{ $p->codigo_formula }}

                    · Documento PDF

                </small>

            </div>

        </div>

        <div class="document-actions">

            <a

                href="{{ route(
                    'medico.prescripciones.pdf',
                    $p->uuid
                ) }}"

                target="_blank"

                rel="noopener noreferrer"

                class="button button-outline"

            >

                Visualizar receta

            </a>

            <a

                href="{{ route(
                    'medico.prescripciones.descargar',
                    $p->uuid
                ) }}"

                class="button"

            >

                Descargar PDF

            </a>

        </div>

    @elseif(!$p->formula_id)

        <p class="text-muted">

            Confirme la composición para continuar
            con la emisión de la receta.

        </p>

        <form

            method="POST"

            class="processing-form"

            action="{{ route(
                'medico.prescripciones.guardar-formula',
                $p->uuid
            ) }}"

        >

            @csrf

            <button

                type="submit"

                class="button"

                data-processing="Confirmando prescripción..."

            >

                Confirmar prescripción

            </button>

        </form>

    @else

        <!-- FÓRMULA CONFIRMADA -->

        <div class="formula-registered">

            <small>

                Código de fórmula prescrita

            </small>

            <strong>

                {{ $p->codigo_formula }}

            </strong>

            @if($esInstitucional)

                <span class="formula-type">

                    Fórmula institucional

                </span>

                <p>

                    Se utilizará la fórmula institucional
                    existente sin modificar su composición.

                </p>

            @else

                <span class="formula-type">

                    Fórmula personalizada

                </span>

                <p>

                    La nueva fórmula se encuentra
                    correctamente registrada.

                </p>

            @endif

        </div>

        <form

            method="POST"

            class="processing-form"

            action="{{ route(
                'medico.prescripciones.emitir',
                $p->uuid
            ) }}"

        >

            @csrf

            <label class="confirmation-box">

                <input

                    type="checkbox"

                    name="confirmar_emision"

                    value="1"

                    required

                >

                <span>

                    Confirmo que he revisado los datos del
                    paciente, la composición y la posología,
                    y autorizo la emisión de esta receta
                    con mi firma registrada.

                </span>

            </label>

            <button

                type="submit"

                class="button"

                data-processing="Generando receta médica..."

            >

                Emitir receta médica

            </button>

        </form>

        <p class="text-muted helper-text">

            Una vez emitida, la receta quedará disponible
            para descargar desde el historial.

        </p>

    @endif

</div>

<!-- ACCIONES -->

<div class="action-bar">

    <a

        href="{{ route('medico.prescripciones.historial') }}"

        class="button button-outline"

    >

        Volver al historial

    </a>

</div>

@endsection


@push('styles')

<style>

    .section-card {
        margin-bottom: 22px;
    }

    .section-card h2 {
        margin-top: 0;
        margin-bottom: 20px;
    }

    .detail-grid {
        display: grid;
        grid-template-columns:
            repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .detail-grid small {
        color: #607078;
        font-size: 13px;
    }

    .detail-grid p {
        margin: 7px 0;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .composition-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 20px;
    }

    .composition-header h2 {
        margin: 0;
    }

    .active-counter {
        background: #e8f1ef;
        color: #245750;
        font-size: 13px;
        font-weight: 600;
        padding: 7px 12px;
        border-radius: 6px;
    }

    .treatment-grid {
        display: grid;
        grid-template-columns:
            repeat(3, minmax(0, 1fr));
        gap: 15px;
    }

    .result-card {
        background: #f3f7f6;
        border: 1px solid #dce5e2;
        border-radius: 8px;
        padding: 22px 15px;
        text-align: center;
    }

    .result-card small {
        display: block;
        color: #607078;
        margin-bottom: 12px;
    }

    .result-card strong {
        display: block;
        font-size: 34px;
        color: #245750;
        margin-bottom: 8px;
    }

    .result-card span {
        color: #607078;
        font-size: 13px;
    }

    .result-primary {
        background: #245750;
        border-color: #245750;
    }

    .result-primary small,
    .result-primary strong,
    .result-primary span {
        color: white;
    }

    .posology-box {
        background: #e8f1ef;
        padding: 18px;
        border-radius: 8px;
        margin-top: 20px;
        line-height: 1.6;
    }

    .posology-box p {
        margin-bottom: 0;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .additional-indications {
        border-top: 1px solid #cdded9;
        margin-top: 18px;
        padding-top: 18px;
    }

    .success-message {
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #065f46;
        padding: 18px;
        border-radius: 8px;
        margin-bottom: 22px;
        line-height: 1.6;
    }

    .success-message p {
        margin-bottom: 0;
    }

    .error-message {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #991b1b;
        padding: 18px;
        border-radius: 8px;
        margin-bottom: 22px;
        line-height: 1.6;
    }

    .error-message ul {
        margin-bottom: 0;
    }

    .status {
        display: inline-block;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-success {
        background: #dcfce7;
        color: #166534;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-danger {
        background: #fee2e2;
        color: #991b1b;
    }

    .formula-registered {
        background: #e8f1ef;
        border: 1px solid #d1e2dd;
        border-radius: 10px;
        padding: 22px;
        margin-bottom: 20px;
    }

    .formula-registered small {
        display: block;
        color: #607078;
        margin-bottom: 8px;
    }

    .formula-registered strong {
        display: block;
        color: #245750;
        font-size: 26px;
        overflow-wrap: anywhere;
    }

    .formula-registered p {
        color: #245750;
        line-height: 1.6;
        margin-bottom: 0;
    }

    .formula-type {
        display: inline-block;
        color: #245750;
        background: #ffffff;
        padding: 5px 10px;
        border-radius: 5px;
        font-size: 12px;
        margin-top: 12px;
    }

    .confirmation-box {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        background: #f4f6f9;
        border: 1px solid #dce3e8;
        border-radius: 8px;
        padding: 18px;
        margin-bottom: 20px;
        cursor: pointer;
    }

    .confirmation-box input {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        margin: 2px 0 0;
        accent-color: #245750;
    }

    .confirmation-box span {
        line-height: 1.6;
        font-size: 14px;
    }

    .document-card {
        display: flex;
        align-items: center;
        gap: 18px;
        border: 1px solid #d1e2dd;
        background: #f3f7f6;
        border-radius: 10px;
        padding: 22px;
        margin-bottom: 20px;
    }

    .document-icon {
        color: #245750;
        flex-shrink: 0;
    }

    .document-info {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .document-info strong {
        color: #245750;
        font-size: 17px;
    }

    .document-info p {
        margin: 6px 0;
    }

    .document-info small {
        color: #607078;
    }

    .document-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
    }

    .helper-text {
        font-size: 13px;
        line-height: 1.6;
    }

    .action-bar {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 30px;
    }

    @media (max-width: 768px) {

        .detail-grid {
            grid-template-columns: 1fr;
        }

        .treatment-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
        }

        .result-primary {
            grid-column: 1 / -1;
        }

        .result-card strong {
            font-size: 28px;
        }

        .formula-registered strong {
            font-size: 22px;
        }

        .document-actions {
            flex-direction: column;
        }

        .document-actions .button,
        .processing-form .button,
        .action-bar .button {
            width: 100%;
        }

    }

</style>

@endpush


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    document.querySelectorAll(
        '.processing-form'
    ).forEach(function (form) {

        const button = form.querySelector(
            'button[type="submit"]'
        );

        if (!button) {
            return;
        }

        form.addEventListener('submit', function (event) {

            if (button.disabled) {

                event.preventDefault();

                return;

            }

            button.disabled = true;

            button.textContent =
                button.dataset.processing
                || 'Procesando...';

        });

    });

});

</script>

@endpush