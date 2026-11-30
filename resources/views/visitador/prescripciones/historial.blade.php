@extends('layouts.app')

@section('title', 'Historial de prescripciones')

@section('content')

<div class="card">

    <div class="card-body">

        <div class="d-flex justify-content-between
                    align-items-center flex-wrap gap-2 mb-4">

            <h4 class="mb-0">
                Historial de prescripciones
            </h4>

            <a href="{{ route('fe.index') }}"
               class="btn btn-outline-secondary">

                Volver a fórmulas

            </a>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>
                        <th>Fecha</th>
                        <th>SO</th>
                        <th>Fórmula</th>
                        <th>Paciente</th>
                        <th>Médico</th>
                        <th>Cantidad</th>
                        <th>Estado</th>
                        <th>PDF</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse($prescripciones as $p)

                        <tr>

                            <td class="text-nowrap">

                                {{ $p->emitida_at
                                    ->copy()
                                    ->timezone('America/Bogota')
                                    ->format('d/m/Y') }}

                            </td>

                            <td>
                                {{ $p->so }}
                            </td>

                            <td>

                                <strong>
                                    {{ $p->codigo_formula }}
                                </strong>

                                <div class="small text-muted">

                                    {{ $p->nombre_formula }}

                                </div>

                            </td>

                            <td>

                                {{ $p->datos_paciente['nombres'] ?? '' }}

                                {{ $p->datos_paciente['apellidos'] ?? '' }}

                            </td>

                            <td>

                                {{ $p->nombre_medico }}

                            </td>

                            <td>

                                {{ $p->num_frascos }}

                                {{ $p->presentacion === 'sobres'
                                    ? 'caja(s)'
                                    : 'frasco(s)' }}

                            </td>

                            <td>

                                <span class="badge
                                    {{ $p->estado === 'emitida'
                                        ? 'bg-success'
                                        : 'bg-secondary' }}">

                                    {{ ucfirst($p->estado) }}

                                </span>

                            </td>

                            <td>

                                @if($p->estado === 'emitida')

                                    <a href="{{ route(
                                            'visitador.prescripciones.descargar',
                                            $p->uuid
                                        ) }}"
                                       class="btn btn-outline-primary btn-sm">

                                        Descargar

                                    </a>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="8"
                                class="text-center text-muted py-4">

                                No existen prescripciones registradas.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{ $prescripciones->links() }}

    </div>

</div>

@endsection