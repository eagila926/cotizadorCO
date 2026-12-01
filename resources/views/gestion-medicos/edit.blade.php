@extends('layouts.app')

@section('title', 'Editar médico')

@section('content')

<div class="row justify-content-center">

    <div class="col-12 col-xl-10">

        <nav aria-label="breadcrumb" class="mb-3">

            <ol class="breadcrumb">

                <li class="breadcrumb-item">
                    <a href="{{ route('home') }}">
                        Inicio
                    </a>
                </li>

                <li class="breadcrumb-item">
                    <a href="{{ route('gestion-medicos.index') }}">
                        Médicos
                    </a>
                </li>

                <li class="breadcrumb-item active">
                    Editar médico
                </li>

            </ol>

        </nav>

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-3 mb-4">

            <div>

                <h2 class="fw-bold mb-1">

                    <i class="bi bi-pencil-square me-2"></i>
                    Editar médico

                </h2>

                <p class="text-muted mb-0">
                    {{ $medico->full_name }}
                    — CC: {{ $medico->cedula }}
                </p>

            </div>

            <a href="{{ route('gestion-medicos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-1"></i>
                Volver al listado

            </a>

        </div>

        @if(session('success'))

            <div class="alert alert-success alert-dismissible fade show">

                <i class="bi bi-check-circle me-2"></i>

                {{ session('success') }}

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="alert"></button>

            </div>

        @endif

        {{-- Estado del médico --}}
        <div class="card mb-4">

            <div class="card-body">

                <div class="row g-3 align-items-center">

                    <div class="col-md-6">

                        <small class="text-muted">
                            Estado de habilitación
                        </small>

                        <div class="mt-1">

                            @if($medico->firma)

                                <span class="badge text-bg-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    Médico habilitado
                                </span>

                            @else

                                <span class="badge text-bg-warning">
                                    <i class="bi bi-clock me-1"></i>
                                    No habilitado
                                </span>

                            @endif

                        </div>

                    </div>

                    <div class="col-md-6">

                        <small class="text-muted">
                            Estado de firma digitalizada
                        </small>

                        <div class="mt-1">

                            @if($medico->tieneFirmaDigitalizada())

                                <span class="badge text-bg-success">
                                    <i class="bi bi-file-check me-1"></i>
                                    Firma registrada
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

                                <span class="badge text-bg-secondary">
                                    Sin firma registrada
                                </span>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        </div>

        {{-- Formulario principal --}}
        <form method="POST"
              action="{{ route('gestion-medicos.update', $medico) }}"
              enctype="multipart/form-data">

            @csrf
            @method('PUT')

            @include('gestion-medicos.partials.formulario')

        </form>

        {{-- Revocación exclusiva del administrador --}}
        @can('revocarFirma', $medico)

            @if($medico->firma || $medico->firma_autorizada_at)

                <div class="card border-danger mb-4">

                    <div class="card-header bg-white text-danger">

                        <i class="bi bi-shield-exclamation me-2"></i>
                        Administración de autorización

                    </div>

                    <div class="card-body">

                        <p class="text-muted">

                            Revocar la autorización impedirá
                            utilizar la firma del médico en nuevas
                            prescripciones mediante el flujo habilitado.

                            Las recetas emitidas anteriormente
                            conservarán su contenido original.

                        </p>

                        <form method="POST"
                              action="{{ route('gestion-medicos.firma.revocar', $medico) }}"
                              onsubmit="return confirm('¿Confirmas la revocación de la autorización de este médico?');">

                            @csrf
                            @method('PATCH')

                            <button type="submit"
                                    class="btn btn-outline-danger">

                                <i class="bi bi-shield-x me-1"></i>
                                Revocar autorización

                            </button>

                        </form>

                    </div>

                </div>

            @endif

        @endcan

    </div>

</div>

@endsection