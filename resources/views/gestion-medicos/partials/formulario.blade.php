@php
    $esAdmin = auth()->user()->isAdmin();
    $editando = $medico->exists;
@endphp

@if($errors->any())

    <div class="alert alert-danger">

        <div class="fw-semibold mb-2">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Revisa la información ingresada.
        </div>

        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>

    </div>

@endif

{{-- Información profesional --}}
<div class="card mb-4">

    <div class="card-header">
        <i class="bi bi-person-vcard me-2"></i>
        Información del profesional
    </div>

    <div class="card-body p-3 p-lg-4">

        <div class="row g-3">

            {{-- Cédula --}}
            <div class="col-md-4">

                <label for="cedula" class="form-label fw-semibold">
                    Cédula <span class="text-danger">*</span>
                </label>

                <input type="text"
                       id="cedula"
                       name="cedula"
                       class="form-control @error('cedula') is-invalid @enderror"
                       value="{{ $editando ? $medico->cedula : old('cedula') }}"
                       maxlength="20"
                       required
                       @readonly($editando)>

                @if($editando)

                    <div class="form-text">
                        La identificación no puede modificarse.
                    </div>

                @endif

                @error('cedula')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Nombre completo --}}
            <div class="col-md-8">

                <label for="full_name"
                       class="form-label fw-semibold">
                    Nombres y apellidos
                    <span class="text-danger">*</span>
                </label>

                <input type="text"
                       id="full_name"
                       name="full_name"
                       class="form-control @error('full_name') is-invalid @enderror"
                       value="{{ old('full_name', $medico->full_name) }}"
                       maxlength="150"
                       required>

                @error('full_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Correo --}}
            <div class="col-md-6">

                <label for="correo" class="form-label fw-semibold">
                    Correo electrónico
                </label>

                <input type="email"
                       id="correo"
                       name="correo"
                       class="form-control @error('correo') is-invalid @enderror"
                       value="{{ old('correo', $medico->correo) }}"
                       placeholder="medico@correo.com"
                       maxlength="150">

                @error('correo')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Teléfono --}}
            <div class="col-md-6">

                <label for="telefono" class="form-label fw-semibold">
                    Teléfono
                </label>

                <input type="tel"
                       id="telefono"
                       name="telefono"
                       class="form-control @error('telefono') is-invalid @enderror"
                       value="{{ old('telefono', $medico->telefono) }}"
                       maxlength="50">

                @error('telefono')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Centro médico --}}
            <div class="col-12">

                <label for="centro_medico"
                       class="form-label fw-semibold">
                    Centro médico
                </label>

                <input type="text"
                       id="centro_medico"
                       name="centro_medico"
                       class="form-control @error('centro_medico') is-invalid @enderror"
                       value="{{ old('centro_medico', $medico->centro_medico) }}"
                       maxlength="150">

                @error('centro_medico')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Dirección --}}
            <div class="col-12">

                <label for="direccion"
                       class="form-label fw-semibold">
                    Dirección
                </label>

                <input type="text"
                       id="direccion"
                       name="direccion"
                       class="form-control @error('direccion') is-invalid @enderror"
                       value="{{ old('direccion', $medico->direccion) }}"
                       maxlength="255">

                @error('direccion')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

            </div>

            {{-- Visitador --}}
            @if($esAdmin)

                <div class="col-12">

                    <label for="user_id"
                           class="form-label fw-semibold">
                        Visitador responsable
                        <span class="text-danger">*</span>
                    </label>

                    <select name="user_id"
                            id="user_id"
                            class="form-select @error('user_id') is-invalid @enderror"
                            required>

                        <option value="">
                            Seleccionar visitador
                        </option>

                        @foreach($visitadores as $visitador)

                            <option value="{{ $visitador->id_user }}"
                                @selected(
                                    (string) old('user_id', $medico->user_id)
                                    === (string) $visitador->id_user
                                )>

                                {{ $visitador->nombre }}
                                {{ $visitador->apellido }}

                            </option>

                        @endforeach

                    </select>

                    @error('user_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                    <div class="form-text">
                        Selecciona el visitador activo responsable del médico.
                    </div>

                </div>

            @else

                <div class="col-12">

                    <div class="alert alert-light border mb-0">

                        <i class="bi bi-person-check me-2"></i>

                        Visitador responsable:

                        <strong>
                            {{ auth()->user()->nombre }}
                            {{ auth()->user()->apellido }}
                        </strong>

                    </div>

                </div>

            @endif

        </div>

    </div>

</div>

{{-- Firma digitalizada --}}
<div class="card mb-4">

    <div class="card-header">

        <i class="bi bi-pen me-2"></i>
        Firma y sello del médico

    </div>

    <div class="card-body p-3 p-lg-4">

        <div class="row g-4">

            {{-- Firma actual --}}
            @if($editando && $medico->tieneFirmaDigitalizada())

                <div class="col-lg-5">

                    <label class="form-label fw-semibold">
                        Firma registrada actualmente
                    </label>

                    <div class="border rounded-3 p-3 bg-white text-center">

                        <img src="{{ route('gestion-medicos.firma', $medico) }}"
                             alt="Firma registrada"
                             class="img-fluid"
                             style="max-height:180px;object-fit:contain;">

                    </div>

                    <div class="small text-muted mt-3">

                        <div class="mb-1">

                            <strong>Fecha de registro:</strong>

                            {{ $medico->firma_autorizada_at
                                ?->format('d/m/Y H:i') }}

                        </div>

                        <div class="mb-1">

                            <strong>Referencia:</strong>

                            {{ $medico->firma_autorizacion_referencia }}

                        </div>

                        @if($medico->firma_actualizada_at)

                            <div>

                                <strong>Última actualización:</strong>

                                {{ $medico->firma_actualizada_at
                                    ->format('d/m/Y H:i') }}

                            </div>

                        @endif

                    </div>

                </div>

            @endif

            {{-- Cargar firma --}}
            <div class="{{ $editando && $medico->tieneFirmaDigitalizada()
                            ? 'col-lg-7' : 'col-12' }}">

                <label for="firma_imagen"
                       class="form-label fw-semibold">

                    {{ $editando && $medico->tieneFirmaDigitalizada()
                        ? 'Reemplazar imagen de firma'
                        : 'Cargar imagen de firma' }}

                </label>

                <label for="firma_imagen"
                       id="firmaUploadArea"
                       class="w-100 p-4 rounded-3 text-center mb-3"
                       style="border:2px dashed #C9A84C;
                              background:#fffdf7;
                              cursor:pointer;">

                    <div id="firmaPlaceholder">

                        <i class="bi bi-cloud-arrow-up fs-1"
                           style="color:#8f7226;"></i>

                        <div class="fw-semibold mt-2">
                            Seleccionar imagen
                        </div>

                        <div class="small text-muted mt-1">
                            PNG o JPG — Máximo 2 MB
                        </div>

                        <div class="small text-muted">
                            Resolución máxima: 2400 × 2400 píxeles
                        </div>

                    </div>

                    <img id="firmaPreview"
                         alt="Vista previa de la nueva firma"
                         class="img-fluid d-none"
                         style="max-height:220px;object-fit:contain;">

                </label>

                <input type="file"
                       name="firma_imagen"
                       id="firma_imagen"
                       class="form-control @error('firma_imagen') is-invalid @enderror"
                       accept="image/png,image/jpeg">

                @error('firma_imagen')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <div id="firmaClientError"
                     class="text-danger small mt-2 d-none"
                     role="alert"></div>

                <div id="firmaFileInfo"
                     class="small text-muted mt-2 d-none"></div>

                <button type="button"
                        id="quitarFirma"
                        class="btn btn-sm btn-outline-danger mt-2 d-none">

                    <i class="bi bi-x-circle me-1"></i>
                    Quitar imagen seleccionada

                </button>

                @if($editando)

                    <div class="form-text mt-2">
                        Si no seleccionas una imagen nueva,
                        se conservará el registro actual.
                    </div>

                @endif

            </div>

        </div>

        {{-- Autorización --}}
        <div id="firmaAuthorization"
             class="mt-4 {{ $errors->has('firma_autorizacion')
                            || $errors->has('firma_autorizacion_referencia')
                            ? '' : 'd-none' }}">

            <div class="p-3 rounded-3 border"
                 style="background:#fffcf2;">

                <h6 class="fw-bold mb-3">

                    <i class="bi bi-shield-check me-1"></i>
                    Autorización del médico

                </h6>

                <div class="form-check mb-3">

                    <input type="checkbox"
                           name="firma_autorizacion"
                           id="firma_autorizacion"
                           value="1"
                           class="form-check-input
                                  @error('firma_autorizacion') is-invalid @enderror"
                           @checked(old('firma_autorizacion'))>

                    <label for="firma_autorizacion"
                           class="form-check-label">

                        Confirmo que dispongo de autorización
                        verificable del médico para almacenar
                        su firma digitalizada.

                    </label>

                    @error('firma_autorizacion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror

                </div>

                <label for="firma_autorizacion_referencia"
                       class="form-label fw-semibold">

                    Referencia de autorización
                    <span class="text-danger">*</span>

                </label>

                <input type="text"
                       name="firma_autorizacion_referencia"
                       id="firma_autorizacion_referencia"
                       class="form-control
                              @error('firma_autorizacion_referencia') is-invalid @enderror"
                       value="{{ old('firma_autorizacion_referencia') }}"
                       placeholder="Referencia del documento de autorización"
                       maxlength="255">

                @error('firma_autorizacion_referencia')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror

                <div class="form-text">

                    Registra una referencia que permita localizar
                    la autorización original del profesional.

                </div>

            </div>

        </div>

        <div class="alert alert-light border mt-3 mb-0">

            <i class="bi bi-info-circle me-2"></i>

            La firma se almacenará de forma privada.
            Su registro no autoriza automáticamente
            la emisión de prescripciones médicas.

        </div>

    </div>

</div>

{{-- Botones --}}
<div class="d-flex flex-column flex-sm-row
            justify-content-end gap-2 mb-4">

    <a href="{{ route('gestion-medicos.index') }}"
       class="btn btn-outline-secondary">

        <i class="bi bi-arrow-left me-1"></i>
        Cancelar

    </a>

    <button type="submit"
            class="btn btn-primary">

        <i class="bi bi-check-lg me-1"></i>

        {{ $editando ? 'Guardar cambios' : 'Registrar médico' }}

    </button>

</div>

@push('scripts')

<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('firma_imagen');
    const preview = document.getElementById('firmaPreview');
    const placeholder = document.getElementById('firmaPlaceholder');
    const authorization = document.getElementById('firmaAuthorization');
    const checkbox = document.getElementById('firma_autorizacion');
    const referencia = document.getElementById('firma_autorizacion_referencia');
    const removeButton = document.getElementById('quitarFirma');
    const fileInfo = document.getElementById('firmaFileInfo');
    const clientError = document.getElementById('firmaClientError');

    let objectUrl = null;

    function liberarUrl() {

        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }

    }

    function limpiarSeleccion(limpiarAutorizacion = true) {

        liberarUrl();

        input.value = '';

        preview.removeAttribute('src');
        preview.classList.add('d-none');

        placeholder.classList.remove('d-none');

        fileInfo.textContent = '';
        fileInfo.classList.add('d-none');

        removeButton.classList.add('d-none');
        authorization.classList.add('d-none');

        checkbox.required = false;
        referencia.required = false;

        if (limpiarAutorizacion) {
            checkbox.checked = false;
            referencia.value = '';
        }

    }

    function mostrarError(mensaje) {

        limpiarSeleccion();

        clientError.textContent = mensaje;
        clientError.classList.remove('d-none');

    }

    input.addEventListener('change', function () {

        clientError.classList.add('d-none');
        clientError.textContent = '';

        const file = this.files[0];

        if (!file) {
            limpiarSeleccion();
            return;
        }

        const formatosPermitidos = [
            'image/png',
            'image/jpeg'
        ];

        if (!formatosPermitidos.includes(file.type)) {

            mostrarError(
                'Selecciona una imagen PNG o JPG válida.'
            );

            return;
        }

        if (file.size > 2 * 1024 * 1024) {

            mostrarError(
                'La imagen no puede superar los 2 MB.'
            );

            return;
        }

        liberarUrl();

        objectUrl = URL.createObjectURL(file);

        const urlActual = objectUrl;
        const imagen = new Image();

        imagen.onload = function () {

            if (objectUrl !== urlActual) {
                return;
            }

            if (
                imagen.width > 2400 ||
                imagen.height > 2400
            ) {

                mostrarError(
                    'La resolución máxima es de 2400 × 2400 píxeles.'
                );

                return;
            }

            preview.src = urlActual;

            preview.classList.remove('d-none');
            placeholder.classList.add('d-none');

            fileInfo.textContent =
                file.name +
                ' — ' +
                (file.size / 1024).toFixed(1) +
                ' KB — ' +
                imagen.width +
                ' × ' +
                imagen.height +
                ' px';

            fileInfo.classList.remove('d-none');
            removeButton.classList.remove('d-none');

            authorization.classList.remove('d-none');

            checkbox.required = true;
            referencia.required = true;

        };

        imagen.onerror = function () {

            if (objectUrl === urlActual) {
                mostrarError('No se pudo leer la imagen.');
            }

        };

        imagen.src = urlActual;

    });

    removeButton.addEventListener('click', function () {

        limpiarSeleccion();

        clientError.classList.add('d-none');

    });

    window.addEventListener('pagehide', liberarUrl);

});
</script>

@endpush