@extends('medico.layouts.app')

@section('title', 'Historial de prescripciones')

@section('content')

<a href="{{ route('medico.dashboard') }}" class="back-link">
    &larr; Volver al inicio
</a>

<div class="page-header">
    <h1>Historial de prescripciones</h1>

    <p class="text-muted">
        Consulte las prescripciones registradas.
    </p>
</div>

<div class="card" style="margin-bottom: 22px;">

    <form method="GET"
          action="{{ route('medico.prescripciones.historial') }}">

        <div class="filter-grid">

            <input
                type="search"
                name="q"
                class="search-input"
                placeholder="Buscar paciente, documento o fórmula..."
                value="{{ $q }}"
            >

            <select name="estado" class="search-input">

                <option value="">Todos los estados</option>

                <option value="borrador"
                    @selected($estado === 'borrador')>
                    Borrador
                </option>

                <option value="emitida"
                    @selected($estado === 'emitida')>
                    Emitida
                </option>

                <option value="anulada"
                    @selected($estado === 'anulada')>
                    Anulada
                </option>

            </select>

            <button type="submit" class="button">
                Buscar
            </button>

            <a href="{{ route('medico.prescripciones.historial') }}"
               class="button button-outline">

                Limpiar

            </a>

        </div>

    </form>

</div>

<div class="card">

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Paciente</th>
                    <th>Fórmula</th>
                    <th>Cápsulas</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>

                @forelse($prescripciones as $p)

                    <tr>

                        <td>
                            {{ $p->created_at
                                ?->timezone('America/Bogota')
                                ->format('d/m/Y') }}
                        </td>

                        <td>
                            <strong>
                                {{ $p->datos_paciente['nombres'] ?? '' }}
                                {{ $p->datos_paciente['apellidos'] ?? '' }}
                            </strong>

                            <small class="patient-document">

                                {{ $p->datos_paciente['identificacion'] ?? '' }}

                            </small>
                        </td>

                        <td>

                            {{ $p->nombre_formula }}

                            <small class="patient-document">
                                {{ $p->codigo_formula ?? 'Pendiente de emisión' }}
                            </small>

                        </td>

                        <td>
                            {{ $p->total_capsulas }}
                        </td>

                        <td>

                            <span class="status status-{{ $p->estado }}">
                                {{ ucfirst($p->estado) }}
                            </span>

                        </td>

                        <td>

                            <a href="{{ route(
                                'medico.prescripciones.detalle',
                                $p->uuid
                            ) }}"
                               class="button button-outline">

                                Ver detalle

                            </a>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6">
                            No existen prescripciones registradas.
                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    @if($prescripciones->hasPages())

        <div class="pagination-medica">

            @if($prescripciones->onFirstPage())
                <span>Anterior</span>
            @else
                <a href="{{ $prescripciones->previousPageUrl() }}"
                   class="button button-outline">
                    Anterior
                </a>
            @endif

            <span>
                Página {{ $prescripciones->currentPage() }}
                de {{ $prescripciones->lastPage() }}
            </span>

            @if($prescripciones->hasMorePages())
                <a href="{{ $prescripciones->nextPageUrl() }}"
                   class="button button-outline">
                    Siguiente
                </a>
            @endif

        </div>

    @endif

</div>

@endsection

@push('styles')

<style>

    .filter-grid {
        display: grid;
        grid-template-columns: 2fr 1fr auto auto;
        gap: 12px;
        align-items: center;
    }

    .patient-document {
        display: block;
        color: #607078;
        font-size: 12px;
        margin-top: 5px;
    }

    .status {
        display: inline-block;
        padding: 6px 10px;
        border-radius: 5px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-borrador {
        color: #92400e;
        background: #fef3c7;
    }

    .status-emitida {
        color: #166534;
        background: #dcfce7;
    }

    .status-anulada {
        color: #991b1b;
        background: #fee2e2;
    }

    .pagination-medica {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-top: 22px;
        gap: 10px;
    }

    @media (max-width: 768px) {

        .filter-grid {
            grid-template-columns: 1fr;
        }

        table {
            min-width: 750px;
        }

    }

</style>

@endpush