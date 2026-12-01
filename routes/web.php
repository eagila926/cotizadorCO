<?php

use Illuminate\Support\Facades\Route;

// =====================================================
// CONTROLADORES GENERALES
// =====================================================

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\FormulaController;
use App\Http\Controllers\FormulasEstController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\MedicoController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PedidoFormulaController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\ActivoController;
use App\Http\Controllers\FormulaHomeoController;

// =====================================================
// CONTROLADORES DEL PORTAL MÉDICO
// =====================================================

use App\Http\Controllers\Medico\DashboardController
    as MedicoDashboardController;
use App\Http\Controllers\Medico\FormulaEstablecidaController;
use App\Http\Controllers\Medico\FormulaEditorController;
use App\Http\Controllers\Medico\FormulaCalculoController;
use App\Http\Controllers\Medico\PacienteController;
use App\Http\Controllers\Medico\PrescripcionController;
use App\Http\Controllers\Medico\HistorialController;
use App\Http\Controllers\Medico\FinalizarPrescripcionController;
use App\Http\Controllers\Medico\RecetaMedicaController;

// =====================================================
// MIDDLEWARE
// =====================================================

use App\Http\Middleware\ProduccionAccess;
use App\Http\Middleware\PedidosAccess;
use App\Http\Middleware\RecetasAccess;
use App\Http\Middleware\EtiquetasAccess;
use App\Http\Middleware\UsuariosAccess;

use App\Http\Controllers\Visitador\PrescripcionController
    as VisitadorPrescripcionController;

use App\Http\Controllers\GestionMedicosController;

/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/

// Recuperación de contraseña

Route::get(
    'password/forgot',
    [ForgotPasswordController::class, 'showLinkRequestForm']
)->name('password.request');

Route::post(
    'password/email',
    [ForgotPasswordController::class, 'sendResetLinkEmail']
)->name('password.email');

Route::get(
    'password/reset/{token}',
    [ResetPasswordController::class, 'showResetForm']
)->name('password.reset');

Route::post(
    'password/reset',
    [ResetPasswordController::class, 'reset']
)->name('password.update');

// Consulta pública de recetas existentes.
// Pendiente revisar autorización y seguridad del controlador.

Route::get(
    '/recetas/publica/{receta}',
    [RecetaController::class, 'publicShow']
)
    ->whereNumber('receta')
    ->name('recetas.public.show');

// Inicio de sesión

Route::middleware('guest')->group(function () {

    Route::get(
        '/login',
        [AuthController::class, 'showLoginForm']
    )->name('login');

    Route::post(
        '/login',
        [AuthController::class, 'login']
    )->name('login.post');

});


/*
|--------------------------------------------------------------------------
| PRESCRIPCIONES DEL VISITADOR
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Visitador'])

    ->prefix('visitador/prescripciones')

    ->name('visitador.prescripciones.')

    ->group(function () {

        Route::get(
            '/medicos/buscar',
            [VisitadorPrescripcionController::class, 'buscarMedicos']
        )
            ->middleware('throttle:60,1')
            ->name('medicos.buscar');

        Route::post(
            '/pacientes/buscar',
            [VisitadorPrescripcionController::class, 'buscarPaciente']
        )
            ->middleware('throttle:30,1')
            ->name('pacientes.buscar');

        Route::get(
            '/historial',
            [VisitadorPrescripcionController::class, 'historial']
        )->name('historial');

        Route::get(
            '/formula/{id}/tratamiento',
            [VisitadorPrescripcionController::class, 'tratamiento']
        )
            ->whereNumber('id')
            ->name('tratamiento');

        Route::post(
            '/formula/{id}/generar',
            [VisitadorPrescripcionController::class, 'generar']
        )
            ->whereNumber('id')
            ->middleware('throttle:10,1')
            ->name('generar');

        Route::get(
            '/{uuid}/descargar',
            [VisitadorPrescripcionController::class, 'descargar']
        )
            ->whereUuid('uuid')
            ->name('descargar');
    });

/*
|--------------------------------------------------------------------------
| GESTIÓN DE MÉDICOS
|--------------------------------------------------------------------------
|
| Acceso exclusivo:
| - Admin
| - Visitador
|
*/

Route::middleware(['auth', 'role:Admin,Visitador'])
    ->prefix('gestion-medicos')
    ->name('gestion-medicos.')
    ->group(function () {

        Route::get(
            '/',
            [GestionMedicosController::class, 'index']
        )->name('index');

        Route::get(
            '/crear',
            [GestionMedicosController::class, 'create']
        )->name('create');

        Route::post(
            '/',
            [GestionMedicosController::class, 'store']
        )->middleware('throttle:20,1')
            ->name('store');

        Route::get(
            '/{medico}/editar',
            [GestionMedicosController::class, 'edit']
        )->name('edit');

        Route::put(
            '/{medico}',
            [GestionMedicosController::class, 'update']
        )->middleware('throttle:30,1')
            ->name('update');

        Route::get(
            '/{medico}/firma',
            [
                GestionMedicosController::class,
                'visualizarFirma'
            ]
        )->middleware('throttle:60,1')
            ->name('firma');

        Route::patch(
            '/{medico}/revocar-firma',
            [
                GestionMedicosController::class,
                'revocarFirma'
            ]
        )->middleware('role:Admin')
            ->name('firma.revocar');

    });

/*
|--------------------------------------------------------------------------
| PORTAL EXCLUSIVO PARA MÉDICOS
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:Medico'])
    ->prefix('medico')
    ->name('medico.')
    ->group(function () {

        // Dashboard

        Route::get(
            '/dashboard',
            [MedicoDashboardController::class, 'index']
        )->name('dashboard');

        /*
        |--------------------------------------------------------------------------
        | Fórmulas médicas
        |--------------------------------------------------------------------------
        */

        Route::prefix('formulas')
            ->name('formulas.')
            ->group(function () {

                // Catálogo institucional

                Route::get(
                    '/establecidas',
                    [FormulaEstablecidaController::class, 'index']
                )->name('establecidas');

                Route::get(
                    '/establecidas/buscar',
                    [FormulaEstablecidaController::class, 'buscar']
                )->name('buscar');

                Route::get(
                    '/establecidas/{id}',
                    [FormulaEstablecidaController::class, 'show']
                )
                    ->whereNumber('id')
                    ->name('detalle');

                // Personalizar fórmula predeterminada

                Route::get(
                    '/establecidas/{id}/personalizar',
                    [FormulaEditorController::class, 'editar']
                )
                    ->whereNumber('id')
                    ->name('personalizar');
                
                Route::post(
                    '/establecidas/{id}/prescribir',
                    [
                        FormulaEditorController::class,
                        'prescribirOriginal'
                    ]
                )
                    ->whereNumber('id')
                    ->name('prescribir');

                // Crear fórmula personalizada

                Route::get(
                    '/crear',
                    [FormulaEditorController::class, 'crear']
                )->name('crear');

                // Buscar activos

                Route::get(
                    '/activos/buscar',
                    [FormulaEditorController::class, 'buscarActivos']
                )
                    ->middleware('throttle:120,1')
                    ->name('activos.buscar');

                // Validar y guardar composición

                Route::post(
                    '/validar-composicion',
                    [
                        FormulaEditorController::class,
                        'validarComposicion'
                    ]
                )->name('validar');

                // Mostrar pantalla de configuración del tratamiento.

                Route::get(
                    '/posologia',
                    [FormulaCalculoController::class, 'index']
                )->name('posologia');


                // Guardar configuración provisional.

                Route::post(
                    '/guardar-tratamiento',
                    [FormulaCalculoController::class, 'guardar']
                )->name('tratamiento.guardar');

            });

        /*
|--------------------------------------------------------------------------
| PACIENTES DEL PORTAL MÉDICO
|--------------------------------------------------------------------------
*/

Route::prefix('pacientes')
    ->name('pacientes.')
    ->group(function () {

        Route::post(
            '/buscar',
            [PacienteController::class, 'buscar']
        )
            ->middleware('throttle:30,1')
            ->name('buscar');

    });

    /*
    |--------------------------------------------------------------------------
    | PRESCRIPCIONES MÉDICAS
    |--------------------------------------------------------------------------
    */

    Route::prefix('prescripciones')
        ->name('prescripciones.')
        ->group(function () {

            Route::get(
                '/crear',
                [PrescripcionController::class, 'crear']
            )->name('crear');

            Route::post(
                '/guardar',
                [PrescripcionController::class, 'guardar']
            )
                ->middleware('throttle:10,1')
                ->name('guardar');

            Route::get(
                '/historial',
                [HistorialController::class, 'index']
            )->name('historial');

            Route::get(
                '/{uuid}/detalle',
                [HistorialController::class, 'show']
            )
                ->whereUuid('uuid')
                ->name('detalle');

            Route::post(
                '/{uuid}/guardar-formula',
                [
                    FinalizarPrescripcionController::class,
                    'guardarFormula'
                ]
            )
                ->whereUuid('uuid')
                ->middleware('throttle:10,1')
                ->name('guardar-formula');        
            
            /*
|--------------------------------------------------------------------------
| Emisión de recetas médicas
|--------------------------------------------------------------------------
*/

Route::post(

    '/{uuid}/emitir',

    [RecetaMedicaController::class, 'emitir']

        )
            ->whereUuid('uuid')
            ->middleware('throttle:10,1')
            ->name('emitir');


        Route::get(

            '/{uuid}/pdf',

            [RecetaMedicaController::class, 'visualizar']

        )
            ->whereUuid('uuid')
            ->name('pdf');


        Route::get(

            '/{uuid}/descargar',

            [RecetaMedicaController::class, 'descargar']

        )
            ->whereUuid('uuid')
            ->name('descargar');
                
        });

    });


    /*
|--------------------------------------------------------------------------
| RUTAS PROTEGIDAS
|--------------------------------------------------------------------------
|
| Requieren autenticación.
| MedicoRestriction se encarga de impedir que los médicos
| accedan a las rutas comerciales de este grupo.
|
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | DASHBOARD PRINCIPAL
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/',
        [HomeController::class, 'index']
    )->name('home');

    /*
    |--------------------------------------------------------------------------
    | DIAGNÓSTICO DOMPDF
    |--------------------------------------------------------------------------
    |
    | Acceso exclusivo para administradores.
    |
    */

    Route::get('/dompdf-check', function () {

        return response()->json([
            'pkg_dir_exists' => is_dir(
                base_path('vendor/barryvdh/laravel-dompdf')
            ),

            'class_Facade' => class_exists(
                \Barryvdh\DomPDF\Facade::class
            ),

            'class_Facade_Pdf' => class_exists(
                \Barryvdh\DomPDF\Facade\Pdf::class
            ),

            'class_ServiceProvider' => class_exists(
                \Barryvdh\DomPDF\ServiceProvider::class
            ),

            'bound_wrapper' => app()->bound('dompdf.wrapper'),
        ]);

    })
        ->middleware('role:Admin')
        ->name('dompdf.check');

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRACIÓN DE USUARIOS
    |--------------------------------------------------------------------------
    |
    | Acceso exclusivo para administradores.
    |
    */

    Route::prefix('usuarios')
        ->name('usuarios.')
        ->middleware(UsuariosAccess::class)
        ->group(function () {

            Route::get(
                '/',
                [UserController::class, 'index']
            )->name('index');

            Route::get(
                '/crear',
                [UserController::class, 'create']
            )->name('create');

            Route::post(
                '/',
                [UserController::class, 'store']
            )->name('store');

            Route::get(
                '/{usuario}/editar',
                [UserController::class, 'edit']
            )->name('edit');

            Route::put(
                '/{usuario}',
                [UserController::class, 'update']
            )->name('update');

        });

    /*
    |--------------------------------------------------------------------------
    | BÚSQUEDA DE MÉDICOS
    |--------------------------------------------------------------------------
    |
    | Disponible para los usuarios internos autenticados.
    | El portal médico no tendrá acceso a estas rutas.
    |
    */

    Route::get(
        '/buscar-medico',
        [FormulaController::class, 'buscarMedico']
    )->name('formulas.buscarMedico');

    Route::get(
        '/medicos/buscar',
        [MedicoController::class, 'buscar']
    )->name('medicos.buscar');

    /*
    |--------------------------------------------------------------------------
    | PRODUCCIÓN
    |--------------------------------------------------------------------------
    |
    | Roles permitidos:
    | - Admin
    | - Visitador
    | - Distribuidor
    | - Laboratorio
    | - Call
    |
    */

    Route::middleware(ProduccionAccess::class)
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | FÓRMULAS ORTOMOLECULARES
            |--------------------------------------------------------------------------
            */

            Route::prefix('formulas')
                ->name('formulas.')
                ->group(function () {

                    Route::view(
                        '/nuevas',
                        'formulas.nuevas'
                    )->name('nuevas');

                    Route::get(
                        '/recientes',
                        [FormulaController::class, 'recientes']
                    )->name('recientes');

                    Route::post(
                        '/buscar-producto',
                        [FormulaController::class, 'buscarProducto']
                    )->name('buscar');

                    Route::post(
                        '/agregar-temp',
                        [FormulaController::class, 'agregarTemp']
                    )->name('agregar');

                    Route::get(
                        '/listar-temp',
                        [FormulaController::class, 'listarTemp']
                    )->name('listar');

                    Route::post(
                        '/eliminar-temp',
                        [FormulaController::class, 'eliminarTemp']
                    )->name('eliminar');

                    Route::post(
                        '/eliminar-todos',
                        [FormulaController::class, 'eliminarTodos']
                    )->name('eliminarTodos');

                    // Cálculos de cápsulas y sobres

                    Route::get(
                        '/resumen-capsulas',
                        [FormulaController::class, 'resumenCapsulas']
                    )->name('resumen_capsulas');

                    Route::get(
                        '/resumen-sobres',
                        [FormulaController::class, 'resumenSobres']
                    )->name('resumen_sobres');

                    // Guardar fórmulas

                    Route::post(
                        '/guardar',
                        [FormulaController::class, 'guardar']
                    )->name('guardar');

                    Route::post(
                        '/guardar-sobres',
                        [FormulaController::class, 'guardarSobres']
                    )->name('guardar_sobres');

                    // Cargar fórmula para edición

                    Route::get(
                        '/{id}/editar',
                        [FormulaController::class, 'cargarParaEditar']
                    )->name('editar.cargar');

                });

            /*
            |--------------------------------------------------------------------------
            | FÓRMULAS HOMEOPÁTICAS
            |--------------------------------------------------------------------------
            */

            Route::prefix('formulas-homeopaticas')
                ->name('formulas-homeo.')
                ->group(function () {

                    Route::get(
                        '/nueva',
                        [FormulaHomeoController::class, 'index']
                    )->name('nueva');

                    Route::get(
                        '/establecidas',
                        [FormulaHomeoController::class, 'establecidas']
                    )->name('establecidas');

                    Route::get(
                        '/establecidas/buscar',
                        [FormulaHomeoController::class, 'buscarEstablecidas']
                    )->name('establecidas.buscar');

                    Route::post(
                        '/establecidas/agregar',
                        [FormulaHomeoController::class, 'agregarEstablecida']
                    )->name('establecidas.agregar');

                    Route::delete(
                        '/establecidas/limpiar',
                        [FormulaHomeoController::class, 'limpiarEstablecidas']
                    )->name('establecidas.limpiar');

                    Route::delete(
                        '/establecidas/{formula}',
                        [FormulaHomeoController::class, 'quitarEstablecida']
                    )->name('establecidas.quitar');

                    Route::post(
                        '/establecidas/recetas',
                        [FormulaHomeoController::class, 'recetasSeleccionadas']
                    )->name('establecidas.recetas');

                    Route::get(
                        '/buscar-activos',
                        [FormulaHomeoController::class, 'buscar']
                    )->name('buscar');

                    Route::get(
                        '/items',
                        [FormulaHomeoController::class, 'listar']
                    )->name('listar');

                    Route::post(
                        '/items',
                        [FormulaHomeoController::class, 'agregar']
                    )->name('agregar');

                    Route::delete(
                        '/items/{item}',
                        [FormulaHomeoController::class, 'eliminar']
                    )->name('eliminar');

                    Route::delete(
                        '/items',
                        [FormulaHomeoController::class, 'limpiar']
                    )->name('limpiar');

                    Route::post(
                        '/cancelar-edicion',
                        [FormulaHomeoController::class, 'cancelarEdicion']
                    )->name('cancelar-edicion');

                    Route::get(
                        '/{formula}/editar',
                        [FormulaHomeoController::class, 'editar']
                    )->name('editar');

                    Route::post(
                        '/{formula}/receta',
                        [FormulaHomeoController::class, 'receta']
                    )->name('receta');

                    Route::post(
                        '/',
                        [FormulaHomeoController::class, 'guardar']
                    )->name('guardar');

                });

            /*
            |--------------------------------------------------------------------------
            | FÓRMULAS ESTABLECIDAS
            |--------------------------------------------------------------------------
            */

            Route::prefix('formulas/establecidas')
                ->name('fe.')
                ->group(function () {

                    Route::get(
                        '/',
                        [FormulasEstController::class, 'index']
                    )->name('index');

                    Route::get(
                        '/buscar',
                        [FormulasEstController::class, 'buscar']
                    )->name('buscar');

                    Route::post(
                        '/add',
                        [FormulasEstController::class, 'add']
                    )->name('add');

                    Route::post(
                        '/update-tipo',
                        [FormulasEstController::class, 'updateTipo']
                    )->name('update');

                    Route::delete(
                        '/clear/all',
                        [FormulasEstController::class, 'clear']
                    )->name('clear');

                    Route::delete(
                        '/{id}',
                        [FormulasEstController::class, 'remove']
                    )->name('remove');

                    Route::get(
                        '/{id}/print',
                        [FormulasEstController::class, 'print']
                    )->name('print');

                    Route::post(
                        '/{id}/receta',
                        [FormulasEstController::class, 'recetaCreate']
                    )->name('receta.create');

                    Route::get(
                        '/{id}/excel',
                        [FormulasEstController::class, 'excel']
                    )->name('excel');

                    Route::get(
                        '/{id}/items',
                        [FormulasEstController::class, 'items']
                    )->name('items');

                    Route::get(
                        '/{id}/items/export',
                        [FormulasEstController::class, 'itemsExportXlsx']
                    )->name('items.export');

                });

        });

    /*
    |--------------------------------------------------------------------------
    | RECETAS DEL COTIZADOR COMERCIAL
    |--------------------------------------------------------------------------
    |
    | Acceso controlado por RecetasAccess.
    | Se mantienen los permisos de los roles internos conocidos.
    | El rol Medico utilizará rutas independientes.
    |
    */

    Route::middleware(RecetasAccess::class)
        ->group(function () {

            Route::post(
                '/recetas',
                [RecetaController::class, 'storeMultiple']
            )->name('recetas.storeMultiple');

            // Ruta existente de prueba de correo.
            // Pendiente migrar a POST y revisar autorización.

            Route::get(
                '/recetas/{receta}/enviar-mail',
                [RecetaController::class, 'testEnviarMail']
            )->name('recetas.testMail');

            // Recetas con productos

            Route::get(
                '/recetas/crear',
                [RecetaController::class, 'create']
            )->name('recetas.create');

            Route::get(
                '/recetas/buscar-productos',
                [RecetaController::class, 'buscarProductos']
            )->name('recetas.buscarProductos');

            Route::post(
                '/recetas/guardar',
                [RecetaController::class, 'store']
            )->name('recetas.store');

            // Recetas homeopáticas

            Route::get(
                '/recetas/homeopatico',
                [RecetaController::class, 'homeopatico']
            )->name('recetas.homeopatico');

            Route::post(
                '/recetas/homeopatico',
                [RecetaController::class, 'storeHomeopatico']
            )->name('recetas.homeopatico.store');

            // Historial y consulta de recetas

            Route::get(
                '/recetas',
                [RecetaController::class, 'index']
            )->name('recetas.index');

            Route::get(
                '/recetas/{receta}',
                [RecetaController::class, 'show']
            )
                ->whereNumber('receta')
                ->name('recetas.show');

        });

    /*
    |--------------------------------------------------------------------------
    | PEDIDOS
    |--------------------------------------------------------------------------
    |
    | Acceso exclusivo:
    | - Admin
    | - Distribuidor
    |
    */

    Route::prefix('pedidos')
        ->name('pedidos.')
        ->middleware(PedidosAccess::class)
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | PEDIDOS DE PRODUCTOS
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/productos',
                [PedidoController::class, 'productos']
            )->name('productos');

            // Anteriormente esta ruta era pública.

            Route::get(
                '/productos/buscar',
                [PedidoController::class, 'buscarProductos']
            )->name('productos.buscar');

            Route::post(
                '/productos/agregar',
                [PedidoController::class, 'agregarProducto']
            )->name('productos.agregar');

            Route::delete(
                '/productos/{index}',
                [PedidoController::class, 'eliminarProducto']
            )->name('productos.eliminar');

            // Se conserva esta ruta por compatibilidad.

            Route::delete(
                '/pedidos/productos/{id}',
                [PedidoController::class, 'eliminarProducto']
            )->name('pedidos.productos.eliminar');

            Route::post(
                '/finalizar',
                [PedidoController::class, 'finalizar']
            )->name('finalizar');

            Route::get(
                '/mis-pedidos',
                [PedidoController::class, 'misPedidos']
            )->name('mis');

            Route::get(
                '/{pedido}/pdf',
                [PedidoController::class, 'pdf']
            )->name('pdf');

            /*
            |--------------------------------------------------------------------------
            | PEDIDOS DE FÓRMULAS
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/formulas',
                [PedidoFormulaController::class, 'formulas']
            )->name('formulas');

            // Anteriormente esta ruta era pública.

            Route::get(
                '/formulas/buscar',
                [PedidoFormulaController::class, 'buscarFormulas']
            )->name('formulas.buscar');

            Route::post(
                '/formulas/agregar',
                [PedidoFormulaController::class, 'agregarFormula']
            )->name('formulas.agregar');

            Route::delete(
                '/formulas/{id}',
                [PedidoFormulaController::class, 'eliminarFormula']
            )->name('formulas.eliminar');

            Route::post(
                '/formulas/finalizar',
                [PedidoFormulaController::class, 'finalizarFormulas']
            )->name('formulas.finalizar');

            Route::get(
                '/formulas/{pedido}/pdf',
                [PedidoFormulaController::class, 'pdf']
            )->name('formulas.pdf');

            Route::get(
                '/mis-pedidos-formulas',
                [PedidoFormulaController::class, 'misPedidosFormulas']
            )->name('formulas.mis');

        });

    /*
    |--------------------------------------------------------------------------
    | ADMINISTRACIÓN DE ACTIVOS
    |--------------------------------------------------------------------------
    |
    | Acceso exclusivo para administradores.
    |
    */

    Route::prefix('activos')
        ->name('activos.')
        ->middleware('activos')
        ->group(function () {

            Route::get(
                '/',
                [ActivoController::class, 'index']
            )->name('index');

            Route::get(
                '/{activo}/editar',
                [ActivoController::class, 'edit']
            )->name('edit');

            Route::put(
                '/{activo}',
                [ActivoController::class, 'update']
            )->name('update');

        });

    /*
    |--------------------------------------------------------------------------
    | ETIQUETAS ESPECIALES
    |--------------------------------------------------------------------------
    |
    | Acceso permitido:
    | - Admin
    | - Laboratorio
    |
    */

    Route::middleware(EtiquetasAccess::class)
        ->prefix('etiquetas-especiales')
        ->name('etiquetas_especiales.')
        ->group(function () {

            Route::view(
                '/martinez',
                'etiquetas_especiales.martinez'
            )->name('martinez');

            Route::view(
                '/julisa',
                'etiquetas_especiales.julisa'
            )->name('julisa');

            Route::view(
                '/balance',
                'etiquetas_especiales.balance'
            )->name('balance');

            Route::view(
                '/viteri_elaborado',
                'etiquetas_especiales.viteri_elaborado'
            )->name('viteri_elaborado');

            Route::view(
                '/mesalbuda',
                'etiquetas_especiales.mesalbuda'
            )->name('mesalbuda');

            Route::view(
                '/editable',
                'etiquetas_especiales.editable'
            )->name('editable');

            Route::view(
                '/naturmed',
                'etiquetas_especiales.naturmed'
            )->name('naturmed');

        });

    /*
    |--------------------------------------------------------------------------
    | CERRAR SESIÓN
    |--------------------------------------------------------------------------
    |
    | Disponible para todos los usuarios autenticados,
    | incluido el rol Medico.
    |
    */

    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    )->name('logout');

});