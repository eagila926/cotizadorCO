@extends('medico.layouts.app')

@section('title', 'Inicio')

@section('content')

<!-- ENCABEZADO -->

<div class="page-header">

    <h1>
        Bienvenido/a,
        {{ $medico?->full_name
            ?? ($user->nombre . ' ' . $user->apellido) }}
    </h1>

    <p class="text-muted">
        Portal de prescripción ortomolecular.
    </p>

</div>

<!-- DATOS PROFESIONALES -->

@if($medico)

    <div class="card profile-card">

        <h3 class="profile-title">
            Datos profesionales
        </h3>

        <div class="profile-grid">

            <div>
                <small class="text-muted">
                    Identificación
                </small>

                <p>{{ $medico->cedula }}</p>
            </div>

            <div>
                <small class="text-muted">
                    Correo electrónico
                </small>

                <p>{{ $medico->correo }}</p>
            </div>

            <div>
                <small class="text-muted">
                    Centro médico
                </small>

                <p>
                    {{ $medico->centro_medico ?: 'No registrado' }}
                </p>
            </div>

            <div>
                <small class="text-muted">
                    Teléfono
                </small>

                <p>
                    {{ $medico->telefono ?: 'No registrado' }}
                </p>
            </div>

            <div>
                <small class="text-muted">
                    Dirección
                </small>

                <p>
                    {{ $medico->direccion ?: 'No registrada' }}
                </p>
            </div>

            <div>
                <small class="text-muted">
                    Firma profesional
                </small>

                <p>
                    @if($medico->firma)

                        <span class="status-registered">
                            Registrada
                        </span>

                    @else

                        <span class="status-pending">
                            Pendiente de registrar
                        </span>

                    @endif
                </p>
            </div>

        </div>

    </div>

@else

    <div class="alert profile-alert">

        <strong>
            Perfil profesional no disponible.
        </strong>

        <p>

            @if($perfilDuplicado ?? false)

                Existe más de un perfil profesional
                asociado a su correo electrónico.

            @else

                No se ha encontrado un perfil profesional
                asociado a su correo electrónico.

            @endif

            Contacte con el administrador del sistema.

        </p>

    </div>

@endif

<!-- OPCIONES DE PRESCRIPCIÓN -->

<div class="grid">

    <!-- FÓRMULAS PREDETERMINADAS -->

    <section class="card option-card">

        <div class="option-icon">

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="30"
                height="30"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <rect x="8" y="3" width="8" height="4" rx="1"/>
                <path d="M16 5h2a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h2"/>
                <path d="M8 12h8"/>
                <path d="M8 16h8"/>
            </svg>

        </div>

        <h2>
            Fórmulas predeterminadas
        </h2>

        <p class="text-muted">

            Seleccione una fórmula del catálogo institucional
            de Escollanos, consulte su composición y personalice
            los activos según las necesidades del paciente.

        </p>

        @if($medico)

            <a
                href="{{ route('medico.formulas.establecidas') }}"
                class="button"
            >
                Seleccionar fórmula
            </a>

        @else

            <button
                type="button"
                class="button"
                disabled
            >
                Perfil no disponible
            </button>

        @endif

    </section>

    <!-- FÓRMULAS PERSONALIZADAS -->

    <section class="card option-card">

        <div class="option-icon">

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="30"
                height="30"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M9 3h6"/>
                <path d="M10 3v7l-6 9a2 2 0 0 0 2 3h12a2 2 0 0 0 2-3l-6-9V3"/>
                <path d="M7 16h10"/>
            </svg>

        </div>

        <h2>
            Fórmulas personalizadas
        </h2>

        <p class="text-muted">

            Diseñe una fórmula desde cero seleccionando
            los activos disponibles y configurando sus
            concentraciones y unidades de medida.

        </p>

        @if($medico)

            <a
                href="{{ route('medico.formulas.crear') }}"
                class="button"
            >
                Crear fórmula
            </a>

        @else

            <button
                type="button"
                class="button"
                disabled
            >
                Perfil no disponible
            </button>

        @endif

    </section>

    <section class="card option-card">

        <div class="option-icon">

            <svg
                xmlns="http://www.w3.org/2000/svg"
                width="30"
                height="30"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>
            </svg>

        </div>

        <h2>Historial de prescripciones</h2>

        <p class="text-muted">

            Consulte las fórmulas prescritas,
            los pacientes registrados y el estado
            de sus prescripciones.

        </p>

        @if($medico)

            <a
                href="{{ route('medico.prescripciones.historial') }}"
                class="button"
            >
                Ver historial
            </a>

        @else

            <button type="button" class="button" disabled>

                Perfil no disponible

            </button>

        @endif

    </section>

</div>

@endsection


@push('styles')

<style>

    /* ==============================
       PERFIL PROFESIONAL
    ============================== */

    .profile-card {
        margin-bottom: 28px;
    }

    .profile-title {
        margin: 0 0 22px;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 22px;
    }

    .profile-grid small {
        font-size: 13px;
    }

    .profile-grid p {
        margin: 7px 0;
        overflow-wrap: anywhere;
        font-size: 15px;
        font-weight: 500;
    }

    .profile-alert {
        margin-bottom: 24px;
    }

    .profile-alert p {
        margin-bottom: 0;
        line-height: 1.6;
    }

    /* ==============================
       ESTADO DE FIRMA
    ============================== */

    .status-registered {
        display: inline-block;
        color: #166534;
        background: #dcfce7;
        border-radius: 5px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
    }

    .status-pending {
        display: inline-block;
        color: #92400e;
        background: #fef3c7;
        border-radius: 5px;
        padding: 5px 10px;
        font-size: 13px;
        font-weight: 600;
    }

    /* ==============================
       TARJETAS DE OPCIONES
    ============================== */

    .option-card {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        padding: 28px;
        transition:
            border-color .2s ease,
            box-shadow .2s ease,
            transform .2s ease;
    }

    .option-card:hover {
        border-color: #245750;
        box-shadow: 0 5px 18px rgba(0, 0, 0, .06);
        transform: translateY(-2px);
    }

    .option-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 60px;
        height: 60px;
        border-radius: 12px;
        background: #e8f1ef;
        color: #245750;
        margin-bottom: 20px;
    }

    .option-card h2 {
        margin: 0 0 10px;
        font-size: 23px;
        line-height: 1.3;
    }

    .option-card p {
        flex: 1;
        line-height: 1.7;
        margin: 0 0 24px;
    }

    .option-card .button {
        width: 100%;
        margin-top: auto;
    }

    /* ==============================
       RESPONSIVE
    ============================== */

    @media (max-width: 992px) {

        .profile-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

    }

    @media (max-width: 768px) {

        .profile-grid {
            grid-template-columns: 1fr;
            gap: 14px;
        }

        .option-card {
            padding: 22px;
        }

        .option-card h2 {
            font-size: 21px;
        }

        .option-card .button {
            width: 100%;
        }

        .option-icon {
            width: 50px;
            height: 50px;
            margin-bottom: 16px;
        }

    }

.grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
}

@media (max-width: 992px) {
    .grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 768px) {
    .grid {
        grid-template-columns: 1fr;
    }
}
</style>

@endpush