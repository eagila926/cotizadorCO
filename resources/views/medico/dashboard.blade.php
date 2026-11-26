<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Portal Médico | Escollanos</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #263238;
        }

        header {
            background: #245750;
            color: white;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        main {
            max-width: 1100px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .welcome {
            margin-bottom: 30px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .card {
            background: white;
            border: 1px solid #e0e5e9;
            border-radius: 12px;
            padding: 30px;
        }

        .card h2 {
            margin-top: 0;
        }

        .card p {
            line-height: 1.6;
            color: #607078;
        }

        .button {
            border: 0;
            border-radius: 6px;
            background: #245750;
            color: white;
            padding: 12px 20px;
            cursor: pointer;
        }

        .button:disabled {
            background: #a5b2af;
            cursor: not-allowed;
        }

        .logout {
            background: transparent;
            border: 1px solid white;
        }

        @media (max-width: 768px) {
            .cards {
                grid-template-columns: 1fr;
            }

            main {
                margin: 25px auto;
            }
        }
    </style>
</head>

<body>

<header>
    <strong>ESCOLLANOS | Portal Médico</strong>

    <form action="{{ route('logout') }}" method="POST">
        @csrf

        <button class="button logout" type="submit">
            Cerrar sesión
        </button>
    </form>
</header>

<main>

    <section class="welcome">

        <h1>
            Bienvenido/a,
            {{ $medico?->full_name
                ?? ($user->nombre . ' ' . $user->apellido) }}
        </h1>

        <p>Portal de prescripción ortomolecular.</p>

        @if($medico)

            <div class="card" style="margin-top: 20px;">

                <h2>Datos profesionales</h2>

                <p>
                    <strong>Identificación:</strong>
                    {{ $medico->cedula }}
                </p>

                <p>
                    <strong>Centro médico:</strong>
                    {{ $medico->centro_medico ?? 'No registrado' }}
                </p>

                <p>
                    <strong>Correo:</strong>
                    {{ $medico->correo }}
                </p>

                <p>
                    <strong>Teléfono:</strong>
                    {{ $medico->telefono ?? 'No registrado' }}
                </p>

                <p>
                    <strong>Dirección:</strong>
                    {{ $medico->direccion ?? 'No registrada' }}
                </p>

            </div>

        @else

            <div style="
                background: #fff3cd;
                border: 1px solid #ffe69c;
                padding: 15px;
                border-radius: 8px;
                color: #664d03;
                margin-top: 20px;
            ">

                <strong>Perfil profesional no disponible.</strong>

                @if($perfilDuplicado)

                    Existe más de un perfil profesional
                    asociado a su correo electrónico.

                @else

                    No se ha encontrado un médico asociado
                    a su correo electrónico.

                @endif

                Contacte con el administrador del sistema.

            </div>

        @endif

    </section>

    <div class="cards">

        <section class="card">
            <h2>Fórmulas predeterminadas</h2>

            <p>
                Seleccione una fórmula del catálogo
                institucional de Escollanos.
            </p>

            <button class="button" disabled>
                Próximamente
            </button>
        </section>

        <section class="card">
            <h2>Fórmulas personalizadas</h2>

            <p>
                Diseñe una fórmula seleccionando los
                activos y sus concentraciones.
            </p>

            <button class="button" disabled>
                Próximamente
            </button>
        </section>

    </div>

</main>

</body>
</html>