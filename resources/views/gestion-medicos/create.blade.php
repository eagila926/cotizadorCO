@extends('layouts.app')

@section('title', 'Registrar médico')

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
                    Registrar
                </li>

            </ol>

        </nav>

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center gap-3 mb-4">

            <div>

                <h2 class="fw-bold mb-1">

                    <i class="bi bi-person-plus me-2"></i>
                    Registrar médico

                </h2>

                <p class="text-muted mb-0">
                    Ingresa los datos del profesional y su firma digitalizada.
                </p>

            </div>

            <a href="{{ route('gestion-medicos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-1"></i>
                Volver al listado

            </a>

        </div>

        <form method="POST"
              action="{{ route('gestion-medicos.store') }}"
              enctype="multipart/form-data">

            @csrf

            @include('gestion-medicos.partials.formulario')

        </form>

    </div>

</div>

@endsection