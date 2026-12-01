@extends('layouts.app')

@section('title', 'Gestión de médicos')

@section('content')

@php
    $esAdmin = auth()->user()->isAdmin();
@endphp

<div class="container-fluid px-0">

    {{-- Encabezado --}}
    <div class="d-flex flex-wrap justify-content-between
                align-items-center gap-3 mb-4">

        <div>
            <h2 class="fw-bold mb-1">
                <i class="bi bi-person-vcard me-2"></i>
                Gestión de médicos
            </h2>

            <p class="text-muted mb-0">
                {{ $esAdmin
                    ? 'Administración general de médicos y visitadores'
                    : 'Administra tus médicos asignados y sus firmas' }}
            </p>
        </div>

        <a href="{{ route('gestion-medicos.create') }}"
           class="btn btn-primary">
            <i class="bi bi-person-plus me-1"></i>
            Nuevo médico
        </a>

    </div>

    {{-- Mensajes --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Indicadores --}}
    <div class="row g-3 mb-4">

        @foreach([
            [
                'titulo' => 'Total médicos',
                'valor' => $totalMedicos,
                'icono' => 'people',
                'color' => '#8f7226'
            ],
            [
                'titulo' => 'Firmas registradas',
                'valor' => $conFirma,
                'icono' => 'file-earmark-check',
                'color' => '#198754'
            ],
            [
                'titulo' => 'Sin registro vigente',
                'valor' => $sinFirma,
                'icono' => 'file-earmark-x',
                'color' => '#dc3545'
            ],
            [
                'titulo' => 'Médicos habilitados',
                'valor' => $autorizados,
                'icono' => 'shield-check',
                'color' => '#0d6efd'
            ]
        ] as $indicador)

            <div class="col-6 col-lg-3">

                <div class="card h-100">
                    <div class="card-body">

                        <div class="d-flex justify-content-between
                                    align-items-center mb-2">

                            <small class="text-muted">
                                {{ $indicador['titulo'] }}
                            </small>

                            <i class="bi bi-{{ $indicador['icono'] }} fs-4"
                               style="color:{{ $indicador['color'] }}"></i>
                        </div>

                        <h3 class="fw-bold mb-0">
                            {{ $indicador['valor'] }}
                        </h3>

                    </div>
                </div>

            </div>

        @endforeach

    </div>

    {{-- Filtros --}}
    <div class="card mb-4">

        <div class="card-body">

            <form method="GET"
                  action="{{ route('gestion-medicos.index') }}">

                <div class="row g-3 align-items-end">

                    <div class="{{ $esAdmin ? 'col-lg-4' : 'col-lg-6' }}">

                        <label class="form-label fw-semibold">
                            Buscar médico
                        </label>

                        <div class="input-group">

                            <span class="input-group-text bg-white">
                                <i class="bi bi-search"></i>
                            </span>

                            <input type="search"
                                   name="q"
                                   class="form-control"
                                   value="{{ request('q') }}"
                                   placeholder="Nombre, cédula o correo"
                                   maxlength="150">

                        </div>

                    </div>

                    <div class="col-md-6 col-lg-3">

                        <label class="form-label fw-semibold">
                            Estado de firma
                        </label>

                        <select name="firma" class="form-select">

                            <option value="">
                                Todos los estados
                            </option>

                            <option value="con_firma"
                                @selected(request('firma') === 'con_firma')>
                                Firma registrada
                            </option>

                            <option value="sin_firma"
                                @selected(request('firma') === 'sin_firma')>
                                Sin registro vigente
                            </option>

                            <option value="autorizada"
                                @selected(request('firma') === 'autorizada')>
                                Médicos habilitados
                            </option>

                        </select>

                    </div>

                    @if($esAdmin)

                        <div class="col-md-6 col-lg-3">

                            <label class="form-label fw-semibold">
                                Visitador
                            </label>

                            <select name="visitador"
                                    class="form-select">

                                <option value="">
                                    Todos los visitadores
                                </option>

                                @foreach($visitadores as $visitador)

                                    <option value="{{ $visitador->id_user }}"
                                        @selected(
                                            (string) request('visitador')
                                            === (string) $visitador->id_user
                                        )>

                                        {{ $visitador->nombre }}
                                        {{ $visitador->apellido }}

                                    </option>

                                @endforeach

                            </select>

                        </div>

                    @endif

                    <div class="{{ $esAdmin ? 'col-lg-2' : 'col-lg-3' }}">

                        <div class="d-flex gap-2">

                            <button type="submit"
                                    class="btn btn-primary flex-grow-1">
                                <i class="bi bi-funnel me-1"></i>
                                Filtrar
                            </button>

                            <a href="{{ route('gestion-medicos.index') }}"
                               class="btn btn-outline-secondary"
                               title="Limpiar filtros">
                                <i class="bi bi-arrow-clockwise"></i>
                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>

    {{-- Listado --}}
    <div class="card">

        <div class="card-header d-flex justify-content-between
                    align-items-center">

            <span>
                <i class="bi bi-list-ul me-2"></i>
                Listado de médicos
            </span>

            <small class="text-muted">
                {{ $medicos->total() }} resultados
            </small>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>
                    <tr>
                        <th class="ps-3">Médico</th>
                        <th>Contacto</th>
                        <th>Centro médico</th>

                        @if($esAdmin)
                            <th>Visitador</th>
                        @endif

                        <th>Firma digitalizada</th>
                        <th>Habilitación</th>
                        <th class="text-end pe-3">Acciones</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($medicos as $medico)

                        <tr>

                            <td class="ps-3">

                                <div class="fw-semibold">
                                    {{ $medico->full_name }}
                                </div>

                                <small class="text-muted">
                                    CC: {{ $medico->cedula }}
                                </small>

                            </td>

                            <td>

                                <div class="small">
                                    <i class="bi bi-envelope me-1"></i>
                                    {{ $medico->correo ?: 'Sin correo' }}
                                </div>

                                <div class="small text-muted mt-1">
                                    <i class="bi bi-telephone me-1"></i>
                                    {{ $medico->telefono ?: 'Sin teléfono' }}
                                </div>

                            </td>

                            <td class="small">
                                {{ $medico->centro_medico ?: 'No registrado' }}
                            </td>

                            @if($esAdmin)

                                <td class="small">

                                    @if($medico->usuario)

                                        {{ $medico->usuario->nombre }}
                                        {{ $medico->usuario->apellido }}

                                    @else

                                        <span class="text-danger">
                                            Usuario no encontrado
                                        </span>

                                    @endif

                                </td>

                            @endif

                            <td>

                                @if($medico->tieneFirmaDigitalizada())

                                    <span class="badge text-bg-light
                                                 border text-success">

                                        <i class="bi bi-check-circle me-1"></i>
                                        Registrada

                                    </span>

                                @elseif($medico->firma_path)

                                    <span class="badge text-bg-danger">
                                        Revocada o incompleta
                                    </span>

                                @elseif($medico->firma)

                                    <span class="badge text-bg-secondary">
                                        Registro anterior
                                    </span>

                                @else

                                    <span class="badge text-bg-light border">
                                        Pendiente
                                    </span>

                                @endif

                            </td>

                            <td>

                                @if($medico->firma)

                                    <span class="badge text-bg-success">
                                        Habilitado
                                    </span>

                                @else

                                    <span class="badge text-bg-warning">
                                        No habilitado
                                    </span>

                                @endif

                            </td>

                            <td class="text-end pe-3">

                                <div class="d-flex justify-content-end gap-2">

                                    <a href="{{ route('gestion-medicos.edit', $medico) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Editar médico"
                                       aria-label="Editar médico">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    @if($medico->tieneFirmaDigitalizada())

                                        <a href="{{ route('gestion-medicos.firma', $medico) }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="Visualizar firma"
                                           aria-label="Visualizar firma">

                                            <i class="bi bi-file-earmark-image"></i>

                                        </a>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="{{ $esAdmin ? 7 : 6 }}"
                                class="text-center py-5">

                                <i class="bi bi-people fs-1 text-muted"></i>

                                <h5 class="mt-3">
                                    No se encontraron médicos
                                </h5>

                                <p class="text-muted">
                                    Registra un médico o modifica los filtros.
                                </p>

                                <a href="{{ route('gestion-medicos.create') }}"
                                   class="btn btn-primary">

                                    <i class="bi bi-plus-lg me-1"></i>
                                    Registrar médico

                                </a>

                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        @if($medicos->hasPages())

            <div class="card-footer bg-white">

                {{ $medicos->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

</div>

@endsection