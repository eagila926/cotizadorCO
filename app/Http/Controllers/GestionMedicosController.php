<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMedicoRequest;
use App\Http\Requests\UpdateMedicoRequest;
use App\Models\Medico;
use App\Models\User;
use App\Services\FirmaMedicoService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;

class GestionMedicosController extends Controller
{
    public function __construct(
        private FirmaMedicoService $firmas
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Listado de médicos
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Medico::class);

        $user = $request->user();

        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'firma' => [
                'nullable',
                'in:con_firma,sin_firma,autorizada',
            ],
            'visitador' => [
                'nullable',
                'integer',
            ],
        ]);

        $query = Medico::query()->with('usuario');

        // El visitador solo puede visualizar sus médicos.
        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id_user);
        }

        // Filtro administrativo por visitador.
        if (
            $user->isAdmin()
            && !empty($filtros['visitador'])
        ) {
            $query->where(
                'user_id',
                $filtros['visitador']
            );
        }

        // Estadísticas generales del ámbito permitido.
        $totalMedicos = (clone $query)->count();

        $conFirma = (clone $query)
            ->whereNotNull('firma_path')
            ->whereNotNull('firma_autorizada_at')
            ->count();

        $sinFirma = $totalMedicos - $conFirma;

        $autorizados = (clone $query)
            ->where('firma', 1)
            ->count();

        // Buscar por nombre, identificación o correo.
        if (!empty($filtros['q'])) {
            $tokens = preg_split(
                '/\s+/',
                trim($filtros['q']),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            foreach ($tokens as $token) {
                $token = addcslashes($token, '\\%_');

                $query->where(function ($sub) use ($token) {
                    $sub->where(
                        'full_name',
                        'like',
                        "%{$token}%"
                    )->orWhere(
                        'cedula',
                        'like',
                        "%{$token}%"
                    )->orWhere(
                        'correo',
                        'like',
                        "%{$token}%"
                    );
                });
            }
        }

        // Filtro por estado de firma.
        switch ($filtros['firma'] ?? null) {
            case 'con_firma':
                $query->whereNotNull('firma_path')
                    ->whereNotNull('firma_autorizada_at');
                break;

            case 'sin_firma':
                $query->where(function ($sub) {
                    $sub->whereNull('firma_path')
                        ->orWhereNull('firma_autorizada_at');
                });
                break;

            case 'autorizada':
                $query->where('firma', 1);
                break;
        }

        $medicos = $query
            ->orderBy('full_name')
            ->paginate(20)
            ->withQueryString();

        $visitadores = $user->isAdmin()
            ? $this->obtenerVisitadores()
            : collect();

        return response()->view(
            'gestion-medicos.index',
            compact(
                'medicos',
                'visitadores',
                'totalMedicos',
                'conFirma',
                'sinFirma',
                'autorizados'
            )
        )->header(
            'Cache-Control',
            'private, no-store'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Formulario de registro
    |--------------------------------------------------------------------------
    */

    public function create(Request $request)
    {
        Gate::authorize('create', Medico::class);

        $medico = new Medico();

        $visitadores = $request->user()->isAdmin()
            ? $this->obtenerVisitadores()
            : collect();

        return view(
            'gestion-medicos.create',
            compact('medico', 'visitadores')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Registrar médico
    |--------------------------------------------------------------------------
    */

    public function store(StoreMedicoRequest $request)
    {
        $user = $request->user();

        $data = $request->validated();

        $rutaNueva = null;

        try {
            if ($request->hasFile('firma_imagen')) {
                $rutaNueva = $this->firmas->guardar(
                    $request->file('firma_imagen')
                );
            }

            DB::transaction(function () use (
                $user,
                $data,
                $rutaNueva
            ) {
                $medico = new Medico();

                $medico->fill(
                    Arr::only($data, [
                        'cedula',
                        'full_name',
                        'centro_medico',
                        'correo',
                        'direccion',
                        'telefono',
                    ])
                );

                // Ignorar cualquier user_id enviado
                // manualmente por un visitador.
                $medico->user_id = $user->isAdmin()
                    ? $data['user_id']
                    : $user->id_user;

                $medico->firma = false;

                if ($rutaNueva) {
                    $this->firmas->asociar(
                        $medico,
                        $user,
                        $rutaNueva,
                        $data['firma_autorizacion_referencia']
                    );
                }

                $medico->save();
            });

        } catch (Throwable $e) {
            $this->firmas->eliminar($rutaNueva);

            throw $e;
        }

        return redirect()
            ->route('gestion-medicos.index')
            ->with(
                'success',
                'Médico registrado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Formulario de edición
    |--------------------------------------------------------------------------
    */

    public function edit(Request $request, Medico $medico)
    {
        Gate::authorize('update', $medico);

        $visitadores = $request->user()->isAdmin()
            ? $this->obtenerVisitadores()
            : collect();

        return response()->view(
            'gestion-medicos.edit',
            compact('medico', 'visitadores')
        )->header(
            'Cache-Control',
            'private, no-store'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Actualizar médico
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateMedicoRequest $request,
        Medico $medico
    ) {
        $user = $request->user();

        $data = $request->validated();

        $rutaNueva = null;

        try {
            if ($request->hasFile('firma_imagen')) {
                $rutaNueva = $this->firmas->guardar(
                    $request->file('firma_imagen')
                );
            }

            DB::transaction(function () use (
                $user,
                $data,
                $medico,
                $rutaNueva
            ) {
                $registro = Medico::query()
                    ->where('cedula', $medico->cedula)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Volver a comprobar los permisos
                // por si el médico fue reasignado.
                Gate::authorize('update', $registro);

                $registro->fill(
                    Arr::only($data, [
                        'full_name',
                        'centro_medico',
                        'correo',
                        'direccion',
                        'telefono',
                    ])
                );

                if ($user->isAdmin()) {
                    $registro->user_id = $data['user_id'];
                }

                // Solo actualizar la autorización de la
                // imagen cuando se carga una nueva.
                if ($rutaNueva) {
                    $this->firmas->asociar(
                        $registro,
                        $user,
                        $rutaNueva,
                        $data['firma_autorizacion_referencia']
                    );
                }

                $registro->save();
            });

        } catch (Throwable $e) {
            $this->firmas->eliminar($rutaNueva);

            throw $e;
        }

        return redirect()
            ->route('gestion-medicos.index')
            ->with(
                'success',
                'Datos del médico actualizados correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Visualizar firma privada
    |--------------------------------------------------------------------------
    */

    public function visualizarFirma(Medico $medico)
    {
        Gate::authorize('gestionarFirma', $medico);

        return $this->firmas->visualizar($medico);
    }

    /*
    |--------------------------------------------------------------------------
    | Revocar autorización
    |--------------------------------------------------------------------------
    */

    public function revocarFirma(Medico $medico)
    {
        Gate::authorize('revocarFirma', $medico);

        DB::transaction(function () use ($medico) {
            $registro = Medico::query()
                ->where('cedula', $medico->cedula)
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('revocarFirma', $registro);

            $this->firmas->revocar($registro);
        });

        return redirect()
            ->route('gestion-medicos.edit', $medico)
            ->with(
                'success',
                'Autorización de firma revocada correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Obtener visitadores activos
    |--------------------------------------------------------------------------
    */

    private function obtenerVisitadores()
    {
        return User::query()
            ->where('rol', User::ROLE_VISITADOR)
            ->where('estado', 1)
            ->orderBy('nombre')
            ->orderBy('apellido')
            ->get([
                'id_user',
                'nombre',
                'apellido',
                'correo',
            ]);
    }
}