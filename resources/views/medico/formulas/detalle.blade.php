@extends('medico.layouts.app')

@section('title', 'Detalle de fórmula')

@section('content')

<a
    href="{{ route('medico.formulas.establecidas') }}"
    class="back-link"
>

    &larr; Volver al catálogo

</a>

<div class="page-header">

    <p class="text-muted">

        {{ $formula->codigo }}

    </p>

    <h1>

        {{ $formula->nombre_etiqueta }}

    </h1>

    <p class="text-muted">

        Composición de la fórmula institucional.

    </p>

</div>

<div class="card">

    <div class="composition-header">

        <h2>Composición</h2>

        <span class="component-count">

            {{ $items->count() }} / 15 activos

        </span>

    </div>

    <div class="progress-track">

        <div
            class="progress-value"
            style="width: {{ min(100, ($items->count() / 15) * 100) }}%;"
        ></div>

    </div>

    @if($items->count() > 15)

        <div class="alert" style="margin-bottom: 20px;">

            Esta fórmula supera el máximo de 15 activos
            permitido para el portal médico.

        </div>

    @endif

    <div class="table-wrapper">

        <table>

            <thead>

                <tr>

                    <th>#</th>
                    <th>Activo</th>
                    <th>Concentración</th>
                    <th>Unidad</th>

                </tr>

            </thead>

            <tbody>

                @forelse($items as $index => $item)

                    <tr>

                        <td>

                            {{ $index + 1 }}

                        </td>

                        <td>

                            {{ $item->activo }}

                        </td>

                        <td>

                            {{ $item->cantidad !== null
                                ? rtrim(rtrim(
                                    number_format(
                                        (float) $item->cantidad,
                                        6,
                                        '.',
                                        ''
                                    ),
                                    '0'
                                ), '.')
                                : 'No registrada' }}

                        </td>

                        <td>

                            {{ $item->unidad }}

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="4">

                            No existen componentes disponibles
                            para esta fórmula.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

<div class="card" style="margin-top: 20px;">

    <h3>Prescripción médica</h3>

    <p class="text-muted">
        Profesional:
        <strong>{{ $medico->full_name }}</strong>
    </p>

    <p class="text-muted">
        Puede utilizar la composición original o
        personalizar los activos antes de continuar.
    </p>

    @if($errors->any())

        <div class="alert" style="margin: 20px 0;">

            <strong>
                No fue posible continuar con la fórmula.
            </strong>

            <ul>

                @foreach($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif

    <div class="prescripcion-options">

        <!-- PRESCRIBIR SIN MODIFICACIONES -->

        <div class="prescripcion-option">

            <h3>Prescribir fórmula</h3>

            <p class="text-muted">
                Utilice la composición institucional
                sin realizar modificaciones.
            </p>

            <form
                method="POST"
                action="{{ route(
                    'medico.formulas.prescribir',
                    $formula->id
                ) }}"
            >
                @csrf

                <button type="submit" class="button">
                    Prescribir sin cambios
                </button>
            </form>

        </div>

        <!-- PERSONALIZAR -->

        <div class="prescripcion-option">

            <h3>Personalizar fórmula</h3>

            <p class="text-muted">
                Modifique las concentraciones,
                agregue o elimine activos.
            </p>

            <a
                href="{{ route(
                    'medico.formulas.personalizar',
                    $formula->id
                ) }}"
                class="button button-outline"
            >
                Personalizar fórmula
            </a>

        </div>

    </div>

    <p class="text-muted" style="font-size: 13px;">

        En ambos casos se generará una fórmula nueva.
        La composición institucional permanecerá intacta.

    </p>

</div>

@endsection


@push('styles')

<style>

    .composition-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .composition-header h2 {
        margin: 0;
    }

    .component-count {
        color: #245750;
        font-weight: bold;
        background: #e8f1ef;
        padding: 8px 14px;
        border-radius: 6px;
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
        background: #245750;
        border-radius: 20px;
    }

    .actions {
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 20px;
    }

    @media (max-width: 768px) {

        .actions {
            flex-direction: column;
        }

        th,
        td {
            padding: 12px 8px;
            font-size: 13px;
        }

    }

    .prescripcion-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin: 24px 0;
}

.prescripcion-option {
    display: flex;
    flex-direction: column;
    border: 1px solid #dce3e8;
    border-radius: 10px;
    padding: 22px;
}

.prescripcion-option h3 {
    margin-top: 0;
}

.prescripcion-option p {
    flex: 1;
    line-height: 1.6;
    margin-bottom: 22px;
}

.prescripcion-option form,
.prescripcion-option .button {
    width: 100%;
}

@media (max-width: 768px) {

    .prescripcion-options {
        grid-template-columns: 1fr;
    }

}

</style>

@endpush