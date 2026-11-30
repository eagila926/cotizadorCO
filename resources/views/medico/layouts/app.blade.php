<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Portal Médico') | Escollanos
    </title>

    <style>

        :root {
            --primary: #245750;
            --primary-dark: #19433d;
            --background: #f4f6f9;
            --text: #263238;
            --muted: #607078;
            --border: #dce3e8;
            --white: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: var(--background);
            color: var(--text);
        }

        header {
            background: var(--primary);
            color: white;
            padding: 18px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .brand {
            color: white;
            font-weight: bold;
            text-decoration: none;
        }

        .container {
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            margin-bottom: 12px;
        }

        .text-muted {
            color: var(--muted);
        }

        .card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .button {
            display: inline-block;
            border: 0;
            border-radius: 7px;
            background: var(--primary);
            color: white;
            padding: 12px 18px;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            text-align: center;
        }

        .button:hover {
            background: var(--primary-dark);
        }

        .button:disabled {
            background: #a5b2af;
            cursor: not-allowed;
        }

        .button-outline {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .button-outline:hover {
            color: white;
        }

        .logout {
            background: transparent;
            border: 1px solid white;
        }

        .search-input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 16px;
            outline: none;
        }

        .search-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(36,87,80,.1);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 15px;
            border-bottom: 1px solid var(--border);
        }

        th {
            background: #f0f4f3;
            font-size: 14px;
        }

        .alert {
            background: #fff3cd;
            border: 1px solid #ffe69c;
            border-radius: 8px;
            padding: 16px;
            color: #664d03;
        }

        .back-link {
            display: inline-block;
            color: var(--primary);
            text-decoration: none;
            margin-bottom: 20px;
            font-size: 14px;
        }

        @media (max-width: 768px) {

            .grid {
                grid-template-columns: 1fr;
            }

            .container {
                margin: 25px auto;
                padding: 0 14px;
            }

            .card {
                padding: 18px;
            }

            header {
                padding: 16px;
            }

            h1 {
                font-size: 25px;
            }

        }

    </style>

    @stack('styles')

</head>

<body>

    <header>

        <a href="{{ route('medico.dashboard') }}"
           class="brand">

            ESCOLLANOS | Portal Médico

        </a>

        <form action="{{ route('logout') }}" method="POST">

            @csrf

            <button type="submit" class="button logout">
                Cerrar sesión
            </button>

        </form>

    </header>

    <main class="container">

        @yield('content')

    </main>

    @stack('scripts')

</body>

</html>