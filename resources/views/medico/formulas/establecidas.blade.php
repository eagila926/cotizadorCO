@extends('medico.layouts.app')

@section('title', 'Fórmulas predeterminadas')

@section('content')

<a href="{{ route('medico.dashboard') }}"
   class="back-link">

    &larr; Volver al inicio

</a>

<div class="page-header">

    <h1>Fórmulas predeterminadas</h1>

    <p class="text-muted">
        Seleccione una fórmula del catálogo institucional
        de Escollanos.
    </p>

</div>

<div class="card" style="margin-bottom: 24px;">

    <label for="buscador">

        <strong>Buscar fórmula</strong>

    </label>

    <input
        type="search"
        id="buscador"
        class="search-input"
        placeholder="Buscar por código o nombre..."
        autocomplete="off"
        style="margin-top: 12px;"
    >

    <p class="text-muted" style="margin-bottom: 0;">

        <span id="contador">{{ $formulas->count() }}</span>
        fórmulas disponibles

    </p>

</div>

<div class="grid" id="catalogo">

    @forelse($formulas as $formula)

        <article
            class="card formula-card"
            data-codigo="{{ $formula->codigo }}"
            data-nombre="{{ $formula->nombre_etiqueta }}"
        >

            <small class="text-muted">

                {{ $formula->codigo }}

            </small>

            <h3 class="formula-name">

                {{ $formula->nombre_etiqueta }}

            </h3>

            <a
                href="{{ route(
                    'medico.formulas.detalle',
                    $formula->id
                ) }}"
                class="button"
            >

                Ver composición

            </a>

        </article>

    @empty

        <div class="card">

            No existen fórmulas institucionales disponibles.

        </div>

    @endforelse

</div>

<div
    class="card"
    id="sin-resultados"
    style="display: none; margin-top: 20px;"
>

    No se encontraron fórmulas con ese criterio de búsqueda.

</div>

@endsection


@push('styles')

<style>

    .formula-card {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        transition: box-shadow .2s, border-color .2s;
    }

    .formula-card:hover {
        border-color: #245750;
        box-shadow: 0 4px 12px rgba(0,0,0,.06);
    }

    .formula-name {
        flex: 1;
        line-height: 1.4;
        margin: 14px 0 22px;
    }

    .formula-card .button {
        width: 100%;
    }

</style>

@endpush


@push('scripts')

<script>

document.addEventListener('DOMContentLoaded', function () {

    const buscador = document.getElementById('buscador');

    const tarjetas = document.querySelectorAll('.formula-card');

    const contador = document.getElementById('contador');

    const sinResultados = document.getElementById('sin-resultados');

    function normalizar(texto) {

        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();

    }

    buscador.addEventListener('input', function () {

        const termino = normalizar(this.value);

        let total = 0;

        tarjetas.forEach(function (tarjeta) {

            const codigo = normalizar(tarjeta.dataset.codigo);

            const nombre = normalizar(tarjeta.dataset.nombre);

            const coincide =
                codigo.includes(termino)
                || nombre.includes(termino);

            tarjeta.style.display = coincide ? 'flex' : 'none';

            if (coincide) {
                total++;
            }

        });

        contador.textContent = total;

        sinResultados.style.display =
            total === 0 ? 'block' : 'none';

    });

});

</script>

@endpush