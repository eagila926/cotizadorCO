<?php

namespace App\Http\Controllers\Medico;

use App\Http\Controllers\Controller;
use App\Models\Formula;
use App\Models\FormulaItem;
use Illuminate\Http\Request;

class FormulaEstablecidaController extends Controller
{
    private const PREFIJO = 'FOTHESCO.';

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
            403,
            'No tienes permisos para acceder a esta sección.'
        );

        $perfiles = $user->perfilMedico()
            ->limit(2)
            ->get();

        abort_unless(
            $perfiles->count() === 1,
            403,
            'No existe un perfil médico único asociado a esta cuenta.'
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
    | Mostrar catálogo de fórmulas predeterminadas
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $medico = $this->obtenerMedico($request);

        $formulas = $this->consultaInstitucional()
            ->orderBy('codigo')
            ->get();

        return response()
            ->view('medico.formulas.establecidas', [
                'medico' => $medico,
                'formulas' => $formulas,
            ])
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Buscar fórmulas institucionales
    |--------------------------------------------------------------------------
    */

    public function buscar(Request $request)
    {
        $this->obtenerMedico($request);

        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
        ]);

        $q = trim($data['q'] ?? '');

        $formulas = $this->consultaInstitucional()
            ->when($q !== '', function ($query) use ($q) {

                $query->where(function ($sub) use ($q) {

                    $sub->where(
                        'codigo',
                        'like',
                        "%{$q}%"
                    )->orWhere(
                        'nombre_etiqueta',
                        'like',
                        "%{$q}%"
                    );

                });

            })
            ->orderBy('codigo')
            ->limit(100)
            ->get()
            ->map(function ($formula) {

                return [
                    'id' => $formula->id,
                    'codigo' => $formula->codigo,
                    'nombre' => $formula->nombre_etiqueta,

                    'url' => route(
                        'medico.formulas.detalle',
                        $formula->id
                    ),
                ];

            });

        return response()
            ->json($formulas)
            ->header('Cache-Control', 'private, no-store');
    }

    /*
    |--------------------------------------------------------------------------
    | Mostrar composición de una fórmula institucional
    |--------------------------------------------------------------------------
    */

    public function show(Request $request, int $id)
    {
        $medico = $this->obtenerMedico($request);

        $formula = $this->consultaInstitucional()
            ->where('id', $id)
            ->firstOrFail();

        $items = FormulaItem::query()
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

        return response()
            ->view('medico.formulas.detalle', [
                'medico' => $medico,
                'formula' => $formula,
                'items' => $items,
            ])
            ->header('Cache-Control', 'private, no-store');
    }
}