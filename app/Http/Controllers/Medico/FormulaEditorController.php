<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\Activo;
use App\Models\Formula;
use App\Models\FormulaItem;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class FormulaEditorController extends Controller
{
    private const PREFIJO = 'FOTHESCO.';

    private const MAX_ACTIVOS = 15;

    private const SESSION_KEY = 'medico.formula_borrador';

    private const COMPONENTES_EXCLUIDOS = [
        70274,
        70272,
        70275,
        70273,
        1101,
        1078,
        1077,
        1219,
        70276,
        70271,
        71497,
    ];

    private const UNIDADES_PERMITIDAS = [
        'mg',
        'mcg',
        'ui',
    ];

    /*
    |--------------------------------------------------------------------------
    | Validar perfil médico
    |--------------------------------------------------------------------------
    */

    private function obtenerMedico(Request $request)
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->isMedico()
            && $user->isActivo(),
            403
        );

        $perfiles = $user->perfilMedico()
            ->limit(2)
            ->get();

        abort_unless(
            $perfiles->count() === 1,
            403,
            'No existe un perfil médico único asociado.'
        );

        return $perfiles->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Consulta de fórmulas institucionales
    |--------------------------------------------------------------------------
    */

    private function consultaInstitucional()
    {
        return Formula::query()
            ->where('codigo', 'like', self::PREFIJO . '%')
            ->select([
                'id',
                'codigo',
                'nombre_etiqueta',
                'tomas_diarias',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Catálogo permitido de activos
    |--------------------------------------------------------------------------
    */

    private function consultaActivos()
    {
        return Activo::query()
            ->whereNotIn(
                'cod_odoo',
                self::COMPONENTES_EXCLUIDOS
            )
            ->whereRaw(
                'LOWER(TRIM(unidad)) IN (?, ?, ?)',
                self::UNIDADES_PERMITIDAS
            )
            ->select([
                'cod_odoo',
                'nombre',
                'minimo',
                'maximo',
                'unidad',
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Crear fórmula personalizada
    |--------------------------------------------------------------------------
    */

    public function crear(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        return response()
            ->view('medico.formulas.editor', [
                'medico' => $medico,
                'formula' => null,
                'items' => [],
                'maxActivos' => self::MAX_ACTIVOS,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Personalizar fórmula predeterminada
    |--------------------------------------------------------------------------
    */

    public function editar(Request $request, int $id)
    {
        $medico = $this->obtenerMedico($request);

        $formula = $this->consultaInstitucional()
            ->where('id', $id)
            ->firstOrFail();

        $itemsOriginales = FormulaItem::query()
            ->where('codigo', $formula->codigo)
            ->whereNotIn(
                'cod_odoo',
                self::COMPONENTES_EXCLUIDOS
            )
            ->select([
                'id',
                'cod_odoo',
                'activo',
                'cantidad',
                'unidad',
            ])
            ->orderBy('id')
            ->get();

        $activos = $this->consultaActivos()
            ->whereIn(
                'cod_odoo',
                $itemsOriginales->pluck('cod_odoo')
            )
            ->get()
            ->keyBy('cod_odoo');

        $items = $itemsOriginales->map(
            function ($item) use ($activos) {

                $activo = $activos->get($item->cod_odoo);

                return [
                    'cod_odoo' => (int) $item->cod_odoo,
                    'nombre' => $item->activo,
                    'cantidad' => $item->cantidad !== null
                        ? (string) $item->cantidad
                        : '',
                    'unidad' => $item->unidad,
                    'minimo' => $activo?->minimo,
                    'maximo' => $activo?->maximo,
                    'disponible' => $activo !== null,
                ];

            }
        )->values()->all();

        return response()
            ->view('medico.formulas.editor', [
                'medico' => $medico,
                'formula' => $formula,
                'items' => $items,
                'maxActivos' => self::MAX_ACTIVOS,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Buscar activos
    |--------------------------------------------------------------------------
    */

    public function buscarActivos(Request $request)
    {
        $this->obtenerMedico($request);

        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $q = trim($data['q']);

        $activos = $this->consultaActivos()
            ->where(function ($query) use ($q) {

                $query->where(
                    'nombre',
                    'like',
                    "%{$q}%"
                );

                if (ctype_digit($q)) {
                    $query->orWhere('cod_odoo', $q);
                }

            })
            ->orderBy('nombre')
            ->limit(20)
            ->get();

        return response()
            ->json($activos)
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Validar y guardar borrador en sesión
    |--------------------------------------------------------------------------
    */

    public function validarComposicion(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        $data = $request->validate([
            'formula_id' => [
                'nullable',
                'integer',
            ],

            'nombre' => [
                'required',
                'string',
                'max:150',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
                'max:' . self::MAX_ACTIVOS,
            ],

            'items.*.cod_odoo' => [
                'required',
                'integer',
                'distinct',
            ],

            'items.*.cantidad' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,6',
                'max:999999999999',
            ],

            'items.*.unidad' => [
                'required',
                'string',
                'max:20',
            ],

        ], [
            'items.required' =>
                'Debe seleccionar al menos un activo.',

            'items.max' =>
                'La fórmula no puede superar los 15 activos.',

            'items.*.cod_odoo.distinct' =>
                'No se permiten activos duplicados.',

            'items.*.cantidad.gt' =>
                'La concentración debe ser mayor a cero.',
        ]);

        $formulaOriginal = null;

        if (!empty($data['formula_id'])) {

            $formulaOriginal = $this->consultaInstitucional()
                ->where('id', $data['formula_id'])
                ->firstOrFail();
        }

        $codigos = collect($data['items'])
            ->pluck('cod_odoo');

        $activos = $this->consultaActivos()
            ->whereIn('cod_odoo', $codigos)
            ->get()
            ->keyBy('cod_odoo');

        $itemsValidados = [];

        foreach ($data['items'] as $index => $item) {

            $activo = $activos->get(
                $item['cod_odoo']
            );

            if (!$activo) {

                throw ValidationException::withMessages([
                    "items.$index.cod_odoo" =>
                        'El activo seleccionado no está disponible.',
                ]);
            }

            $unidadIngresada = strtolower(
                trim($item['unidad'])
            );

            $unidadRegistrada = strtolower(
                trim($activo->unidad)
            );

            if ($unidadIngresada !== $unidadRegistrada) {

                throw ValidationException::withMessages([
                    "items.$index.unidad" =>
                        'La unidad de ' . $activo->nombre
                        . ' no coincide con el catálogo.',
                ]);
            }

            $itemsValidados[] = [
                'cod_odoo' => (int) $activo->cod_odoo,
                'nombre' => $activo->nombre,
                'cantidad' => (string) $item['cantidad'],
                'unidad' => $activo->unidad,
                'minimo' => $activo->minimo,
                'maximo' => $activo->maximo,
            ];
        }

        /*
         * Guardamos únicamente un borrador.
         * Todavía no creamos registros en formulas
         * ni en formulas_items.
         */

        $request->session()->put(
            self::SESSION_KEY,
            [
                'user_id' => $request->user()->id_user,

                'cedula_medico' => $medico->cedula,

                'formula_original_id' =>
                    $formulaOriginal?->id,

                'codigo_original' =>
                    $formulaOriginal?->codigo,

                'nombre' => trim($data['nombre']),

                'items' => $itemsValidados,

                'estado' => 'borrador',

                'actualizado_at' =>
                    now()->toDateTimeString(),
            ]
        );

        // Eliminar cualquier cálculo de una composición anterior.

        $request->session()->forget('medico.tratamiento');

        return response()->json([

            'success' => true,

            'message' =>
                'Composición guardada correctamente.',

            'total_activos' =>
                count($itemsValidados),

            'redirect' =>
                route('medico.formulas.posologia'),

        ])->header('Cache-Control', 'private, no-store');


    }

    /*
    |--------------------------------------------------------------------------
    | Prescribir fórmula institucional sin modificaciones
    |--------------------------------------------------------------------------
    */

    public function prescribirOriginal(
    Request $request,
    int $id,
    \App\Services\FormulaInstitucionalService $institucional
) {

    $medico = $this->obtenerMedico($request);

    $formula = $institucional->obtener($id);

    $items = $institucional->obtenerComposicion(
        $formula
    );

    /*
     * Crear borrador directamente desde
     * la fórmula institucional.
     *
     * No llamar a validarComposicion().
     */

    $request->session()->put(
        'medico.formula_borrador',
        [

            'user_id' =>
                $request->user()->id_user,

            'cedula_medico' =>
                $medico->cedula,

            'formula_original_id' =>
                $formula->id,

            'codigo_original' =>
                $formula->codigo,

            'nombre' =>
                $formula->nombre_etiqueta,

            'items' => $items,

            'estado' => 'borrador',

            'actualizado_at' =>
                now()->toDateTimeString(),
        ]
    );

    $request->session()->forget([
        'medico.tratamiento',
        'medico.prescripcion_operacion',
    ]);

    return redirect()->route(
        'medico.formulas.posologia'
    );
}
}