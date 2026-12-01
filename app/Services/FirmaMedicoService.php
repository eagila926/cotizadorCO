<?php

namespace App\Services;

use App\Models\Medico;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class FirmaMedicoService
{
    private const DISCO = 'local';

    private const DIRECTORIO = 'firmas/medicos';

    /**
     * Guardar una nueva imagen de firma.
     */
    public function guardar(UploadedFile $archivo): string
    {
        $contenido = file_get_contents(
            $archivo->getRealPath()
        );

        if ($contenido === false) {
            throw new RuntimeException(
                'No se pudo leer la imagen.'
            );
        }

        $imagen = @imagecreatefromstring($contenido);

        if ($imagen === false) {
            throw ValidationException::withMessages([
                'firma_imagen' => 'La imagen no es válida.',
            ]);
        }

        // Conservar transparencia de las imágenes PNG.
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);

        // Normalizar la imagen a PNG.
        ob_start();

        try {
            $resultado = imagepng($imagen, null, 6);
            $png = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($imagen);
        }

        if (!$resultado || !$png) {
            throw new RuntimeException(
                'No se pudo procesar la firma.'
            );
        }

        $ruta = self::DIRECTORIO
            . '/'
            . Str::uuid()
            . '.png';

        $guardado = Storage::disk(self::DISCO)
            ->put($ruta, $png, [
                'visibility' => 'private',
            ]);

        if (!$guardado) {
            throw new RuntimeException(
                'No se pudo almacenar la firma.'
            );
        }

        return $ruta;
    }

    /**
     * Asociar la firma digitalizada con el médico.
     */
    public function asociar(
        Medico $medico,
        User $usuario,
        string $ruta,
        string $referencia
    ): void {
        $medico->firma_path = $ruta;

        $medico->firma_autorizada_at = now();

        $medico->firma_autorizacion_referencia =
            trim($referencia);

        $medico->firma_registrada_por =
            $usuario->id_user;

        $medico->firma_actualizada_at = now();

        // Cargar una imagen no equivale a aprobar
        // la emisión de prescripciones.
        $medico->firma = false;
    }

    /**
     * Comprobar si existe el archivo privado.
     */
    public function existe(Medico $medico): bool
    {
        return $medico->tieneFirmaDigitalizada()
            && $this->rutaValida($medico->firma_path)
            && Storage::disk(self::DISCO)
                ->exists($medico->firma_path);
    }

    /**
     * Visualizar la imagen desde una ruta protegida.
     */
    public function visualizar(Medico $medico)
    {
        abort_unless($this->existe($medico), 404);

        return Storage::disk(self::DISCO)->response(
            $medico->firma_path,
            'firma.png',
            [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'private, no-store, max-age=0',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline'
        );
    }

    /**
     * Obtener la imagen para un PDF autorizado.
     */
    public function base64(Medico $medico): ?string
    {
        if (!$medico->firma || !$this->existe($medico)) {
            return null;
        }

        $contenido = Storage::disk(self::DISCO)
            ->get($medico->firma_path);

        return $contenido
            ? 'data:image/png;base64,'
                . base64_encode($contenido)
            : null;
    }

    /**
     * Eliminar archivos no asociados por errores de guardado.
     */
    public function eliminar(?string $ruta): void
    {
        if ($ruta && $this->rutaValida($ruta)) {
            Storage::disk(self::DISCO)->delete($ruta);
        }
    }

    /**
     * Revocar autorización.
     */
    public function revocar(Medico $medico): void
    {
        $medico->firma = false;
        $medico->firma_autorizada_at = null;
        $medico->firma_actualizada_at = now();

        $medico->save();
    }

    private function rutaValida(string $ruta): bool
    {
        return preg_match(
            '#^firmas/medicos/[a-f0-9-]{36}\.png$#D',
            $ruta
        ) === 1;
    }
}