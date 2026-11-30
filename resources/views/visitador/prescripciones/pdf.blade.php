<!DOCTYPE html>
<html lang="es">

<head>

    <meta charset="UTF-8">

    <title>Fórmula médica</title>

    <style>

        @page {
            margin: 25px 30px 45px 30px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #24362c;
            margin: 0;
            padding: 0;
        }

        /* ENCABEZADO */

        .header {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .header td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 52%;
            padding: 10px 12px 10px 0;
        }

        .logo {
            max-width: 290px;
            max-height: 95px;
        }

        .brand-name {
            color: #00843d;
            font-size: 28px;
            font-weight: bold;
        }

        .brand-subtitle {
            color: #e6007e;
            font-size: 11px;
        }

        .title-cell {
            width: 48%;
            background: #00662e;
            color: #ffffff;
            padding: 22px 10px;
            border-bottom: 5px solid #e6007e;
            text-align: center;
        }

        .document-title {
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .document-subtitle {
            font-size: 8px;
            color: #d4ebdc;
        }

        /* DATOS DEL PACIENTE */

        .fields-table {
            width: 100%;
            border-collapse: collapse;
        }

        .fields-table td {
            vertical-align: top;
            padding: 5px 8px;
        }

        .field-value {
            font-size: 10px;
            color: #24362c;
            border-bottom: 1px solid #00843d;
            padding: 5px 0;
            min-height: 18px;
            word-wrap: break-word;
        }

        .field-label {
            font-size: 7.5px;
            color: #00662e;
            letter-spacing: 0.6px;
            padding-top: 3px;
        }

        /* FÓRMULA */

        .section-title {
            background: #00662e;
            color: #ffffff;
            padding: 7px 10px;
            font-size: 10px;
            font-weight: bold;
            margin-top: 14px;
            margin-bottom: 10px;
        }

        .formula-name {
            font-size: 15px;
            color: #00662e;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .formula-code {
            color: #65776c;
            font-size: 9px;
            margin-bottom: 10px;
        }

        /* COMPOSICIÓN */

        .composition {
            width: 100%;
            border-collapse: collapse;
        }

        .composition thead {
            display: table-header-group;
        }

        .composition tr {
            page-break-inside: avoid;
        }

        .composition th {
            background: #edf5ee;
            color: #00662e;
            padding: 6px 8px;
            text-align: left;
            font-size: 9px;
            border-bottom: 1px solid #b9d5bf;
        }

        .composition td {
            padding: 5px 8px;
            border-bottom: 1px solid #dce6df;
            font-size: 10px;
        }

        .composition .quantity {
            text-align: right;
            white-space: nowrap;
        }

        .composition .number {
            width: 25px;
            color: #65776c;
        }

        /* TRATAMIENTO */

        .treatment-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            page-break-inside: avoid;
        }

        .treatment-table td {
            background: #edf5ee;
            border: 1px solid #d4e5d8;
            padding: 10px 6px;
            text-align: center;
            width: 33.33%;
        }

        .treatment-label {
            font-size: 8px;
            color: #536b5b;
            margin-bottom: 5px;
        }

        .treatment-value {
            color: #00662e;
            font-size: 17px;
            font-weight: bold;
        }

        /* POSOLOGÍA */

        .posology-box {
            border: 1px solid #c9dfce;
            margin-top: 12px;
            padding: 10px;
            line-height: 1.5;
        }

        .posology-title {
            color: #00662e;
            font-weight: bold;
            font-size: 10px;
            margin-bottom: 6px;
        }

        .posology-text {
            font-size: 10px;
            word-wrap: break-word;
        }

        .indications {
            border-top: 1px solid #d6e3d9;
            margin-top: 10px;
            padding-top: 10px;
        }

        /* FIRMA Y SELLO */

        .signature-box {
            text-align: center;
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .signature-image {
            max-width: 220px;
            max-height: 100px;
        }

        .signature-line {
            width: 250px;
            border-top: 1px solid #00662e;
            margin: 6px auto;
        }

        .doctor-name {
            font-weight: bold;
            color: #00662e;
            font-size: 11px;
            margin-bottom: 4px;
        }

        .doctor-info {
            font-size: 9px;
            line-height: 1.5;
            color: #536b5b;
        }

        /* PIE DE PÁGINA */

        .footer {
            position: fixed;
            bottom: -28px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 7px;
            color: #607068;
        }

        .footer-line {
            border-top: 3px solid #00662e;
            border-bottom: 2px solid #e6007e;
            margin-bottom: 6px;
        }

        .footer-reference {
            margin-top: 3px;
            font-size: 6.5px;
        }

        .salto-pagina {
            page-break-after: always;
        }

        .commercial-info {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 12px;
        }

        .commercial-info td {
            border: 1px solid #d4e5d8;
            padding: 8px;
            background: #edf5ee;
        }

    </style>

</head>

<body>

@php

    $nombrePaciente = trim(
        ($paciente['nombres'] ?? '')
        . ' '
        . ($paciente['apellidos'] ?? '')
    );

    $tipoDocumento = $paciente['tipo_identificacion'] ?? '';

    if ($tipoDocumento === 'PA') {
        $tipoDocumento = 'P';
    }

@endphp

<!-- ENCABEZADO INSTITUCIONAL -->
@foreach($grupos as $indice => $cantidadGrupo)

<table class="header">

    <tr>

        <td class="logo-cell">

            @if(!empty($logoBase64))

                <img
                    src="{{ $logoBase64 }}"
                    class="logo"
                    alt="Escollanos Colombia"
                >

            @else

                <div class="brand-name">
                    Escollanos S.A.S.
                </div>

                <div class="brand-subtitle">
                    Medicamentos Biológicos
                </div>

            @endif

        </td>

        <td class="title-cell">

            <div class="document-title">
                FÓRMULA MÉDICA
            </div>

            <div class="document-subtitle">
                PRESCRIPCIÓN ORTOMOLECULAR
            </div>

        </td>

    </tr>

</table>

<!-- FECHA Y CIUDAD -->

<table class="fields-table">

    <tr>

        <td style="width: 45%;"></td>

        <td style="width: 22%;">

            <div class="field-value">
                {{ $fechaEmision->format('d/m/Y') }}
            </div>

            <div class="field-label">
                FECHA
            </div>

        </td>

        <td style="width: 33%;">

            <div class="field-value">
                {{ $prescripcion->ciudad_prescripcion }}
            </div>

            <div class="field-label">
                CIUDAD
            </div>

        </td>

    </tr>

</table>

<!-- DATOS DEL PACIENTE -->

<table class="fields-table">

    <tr>

        <td colspan="3">

            <div class="field-value">
                {{ $nombrePaciente }}
            </div>

            <div class="field-label">
                NOMBRES Y APELLIDOS DEL PACIENTE
            </div>

        </td>

    </tr>

    <tr>

        <td style="width: 23%;">

            <div class="field-value">

                @if(isset($paciente['edad']))
                    {{ $paciente['edad'] }} años
                @else
                    No registrada
                @endif

            </div>

            <div class="field-label">
                EDAD
            </div>

        </td>

        <td style="width: 25%;">

            <div class="field-value">
                {{ $tipoDocumento }}
            </div>

            <div class="field-label">
                TIPO DE DOCUMENTO
            </div>

        </td>

        <td style="width: 52%;">

            <div class="field-value">
                {{ $paciente['identificacion'] ?? '' }}
            </div>

            <div class="field-label">
                NÚMERO DE DOCUMENTO
            </div>

        </td>

    </tr>

    <tr>

        <td colspan="2">

            <div class="field-value">
                {{ $paciente['direccion'] ?? '' }}
            </div>

            <div class="field-label">
                DIRECCIÓN
            </div>

        </td>

        <td>

            <div class="field-value">
                {{ $paciente['telefono'] ?? '' }}
            </div>

            <div class="field-label">
                TELÉFONO
            </div>

        </td>

    </tr>

</table>

<table class="commercial-info">

    <tr>

        <td style="width: 33%;">

            <strong>SO:</strong>

            {{ $prescripcion->so }}

        </td>

        <td style="width: 34%;">

            <strong>
                {{ $prescripcion->presentacion === 'sobres'
                    ? 'Cajas:'
                    : 'Frascos:' }}
            </strong>

            {{ $cantidadGrupo }}

        </td>

        <td style="width: 33%;">

            <strong>Documento:</strong>

            {{ $indice + 1 }} de {{ count($grupos) }}

        </td>

    </tr>

</table>

<!-- FÓRMULA PRESCRITA -->

<div class="section-title">
    FÓRMULA PRESCRITA
</div>

<div class="formula-name">
    {{ $prescripcion->nombre_formula }}
</div>

<div class="formula-code">
    Código: {{ $prescripcion->codigo_formula }}
</div>

<!-- COMPOSICIÓN DE LA FÓRMULA -->

<table class="composition">

    <thead>

        <tr>

            <th class="number">
                #
            </th>

            <th>
                PRINCIPIO ACTIVO
            </th>

            <th style="text-align: right;">
                CONCENTRACIÓN DIARIA
            </th>

        </tr>

    </thead>

    <tbody>

        @forelse($composicion as $index => $item)

            @php

                $cantidad = $item['cantidad'] ?? null;

                $cantidadFormateada = is_numeric($cantidad)

                    ? rtrim(
                        rtrim(
                            number_format(
                                (float) $cantidad,
                                6,
                                '.',
                                ''
                            ),
                            '0'
                        ),
                        '.'
                    )

                    : (string) $cantidad;

            @endphp

            <tr>

                <td class="number">
                    {{ $index + 1 }}
                </td>

                <td>
                    {{ $item['nombre'] ?? $item['activo'] ?? '' }}
                </td>

                <td class="quantity">

                    {{ $cantidadFormateada }}

                    {{ $item['unidad'] ?? '' }}

                </td>

            </tr>

        @empty

            <tr>

                <td colspan="3">

                    No existen activos registrados.

                </td>

            </tr>

        @endforelse

    </tbody>

</table>

<!-- TRATAMIENTO -->

<table class="treatment-table">

    <tr>

        <td>

            <div class="treatment-label">
                DURACIÓN
            </div>

            <div class="treatment-value">
                {{ $prescripcion->dias_tratamiento }} días
            </div>

        </td>

        <td>

            <div class="treatment-label">

                {{ $prescripcion->presentacion === 'sobres'
                    ? 'SOBRES DIARIOS'
                    : 'CÁPSULAS DIARIAS' }}

            </div>

            <div class="treatment-value">

                {{ $prescripcion->unidades_diarias }}

            </div>

        </td>

        <td>

            <div class="treatment-label">

                {{ $prescripcion->presentacion === 'sobres'
                    ? 'SOBRES POR TRATAMIENTO'
                    : 'CÁPSULAS POR TRATAMIENTO' }}

            </div>

            <div class="treatment-value">

                {{ $prescripcion->total_unidades }}

            </div>

        </td>

    </tr>

</table>

<!-- POSOLOGÍA -->

<div class="posology-box">

    <div class="posology-title">
        POSOLOGÍA
    </div>

    <div class="posology-text">

        {!! nl2br(e($prescripcion->posologia)) !!}

    </div>

    @if(!empty($prescripcion->indicaciones))

        <div class="indications">

            <div class="posology-title">
                INDICACIONES ADICIONALES
            </div>

            <div class="posology-text">

                {!! nl2br(e($prescripcion->indicaciones)) !!}

            </div>

        </div>

    @endif

</div>

<!-- FIRMA Y SELLO DEL MÉDICO -->

<div class="signature-box">

    @if(!empty($firmaBase64))

        <img
            src="{{ $firmaBase64 }}"
            class="signature-image"
            alt="Firma y sello del profesional"
        >

    @endif

    <div class="signature-line"></div>

    <div class="doctor-name">

        {{ mb_strtoupper(
            $profesional['nombre'] ?? '',
            'UTF-8'
        ) }}

    </div>

    @if(!empty($profesional['cedula']))

        <div class="doctor-info">

            Identificación:
            {{ $profesional['cedula'] }}

        </div>

    @endif

    @if(!empty($profesional['centro_medico']))

        <div class="doctor-info">

            {{ $profesional['centro_medico'] }}

        </div>

    @endif

    @if(!empty($profesional['direccion']))

        <div class="doctor-info">

            {{ $profesional['direccion'] }}

        </div>

    @endif

    @if(!empty($profesional['telefono']))

        <div class="doctor-info">

            Teléfono:
            {{ $profesional['telefono'] }}

        </div>

    @endif

    @if(!empty($profesional['correo']))

        <div class="doctor-info">

            {{ $profesional['correo'] }}

        </div>

    @endif

</div>

<!-- PIE DE PÁGINA -->

<div class="footer">

    <div class="footer-line"></div>

    Escollanos S.A.S. — Colombia

    <div class="footer-reference">

        Referencia de prescripción:
            {{ $prescripcion->uuid }}-{{ $indice + 1 }}

    </div>

</div>

@if(!$loop->last)
    <div class="salto-pagina"></div>
@endif

@endforeach

</body>

</html>