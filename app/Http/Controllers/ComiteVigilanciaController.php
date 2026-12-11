<?php

namespace App\Http\Controllers;

use App\Estado;
use App\Bitacora;
use App\Programa;
use App\Dependencia;
use App\ElementoComite;
use App\ComiteVigilancia;
use Illuminate\Http\Request;
use App\Traits\RegistraBitacora;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ComiteVigilanciaController extends Controller
{
    use RegistraBitacora;

    public function __construct()
    {
        $this->middleware(['auth']);
    }

    // ... otros métodos (index, create, store, show) ...

    /**
     * Muestra el formulario para editar un comité
     *
     * REGLAS DE ACCESO:
     * - SuperUsuario y Organo_Estatal_de_Control: Pueden editar SIEMPRE (incluso comités validados)
     * - Instancia_Normativa: Puede editar SOLO comités de su dependencia y SOLO si NO están validados
     * - Otros usuarios: No pueden editar
     *
     * @param  \App\ComiteVigilancia  $comite
     * @return \Illuminate\Http\Response
     */

    public function index()
    {
        if (Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            $comites = ComiteVigilancia::with(['dependencia', 'programa', 'elementos', 'estado', 'municipio', 'localidad'])->get();
        } else {
            $comites = ComiteVigilancia::where('dependencia_id', Auth::user()->dependencia_id)
                ->with(['dependencia', 'programa', 'elementos', 'estado', 'municipio', 'localidad'])
                ->get();
        }

        return view('comites.index', compact('comites'));
    }

    public function create()
    {
        if (Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            $dependencias = Dependencia::where('activo', true)->get();
            $programas = Programa::where('activo', true)->get();
        } else {
            $dependencias = Dependencia::where('id', Auth::user()->dependencia_id)->where('activo', true)->get();
            $programas = Programa::where('dependencia_id', Auth::user()->dependencia_id)->where('activo', true)->get();
        }

        $estados = Estado::where('activo', true)->orderBy('nombre')->get();

        return view('comites.create', compact('dependencias', 'programas', 'estados'));
    }

    public function store(Request $request)
    {
        // DEPURACIÓN COMPLETA
        Log::info('=== INICIANDO STORE COMITÉ ===');
        Log::info('POST data:', $request->except(['_token']));

        // Validaciones - ELIMINAR validación de archivos INE
        $request->validate([
            'dependencia_id' => 'required|exists:dependencias,id',
            'programa_id' => 'required|exists:programas,id',
            'nombre' => 'required|string|max:255',
            'id_estado' => 'required|exists:estados,id_estado',
            'id_municipio' => 'required|exists:municipios,id_municipio',
            'id_localidad' => 'required|exists:localidades,id_localidad',
            'archivo_minuta' => 'nullable|file|mimes:pdf|max:5120',
            'elementos' => 'required|array|min:1',
            'elementos.*.nombre_completo' => 'required|string|max:255',
            'elementos.*.tipo_elemento' => 'required|string|max:100',
            // ELIMINAR: 'elementos.*.archivo_ine' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'lista_asistencia' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:5120',
            'materiales' => 'nullable|array',
            'materiales.*.tipo' => 'required|string|max:100',
            'materiales.*.cantidad' => 'required|integer|min:1',
            'materiales.*.archivo' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:5120',
            'fotografias.*' => 'nullable|image|mimes:jpg,jpeg|max:2048',
        ]);

        try {
            // Datos básicos del comité
            $comiteData = [
                'dependencia_id' => $request->dependencia_id,
                'programa_id' => $request->programa_id,
                'nombre' => $request->nombre,
                'id_estado' => $request->id_estado,
                'id_municipio' => $request->id_municipio,
                'id_localidad' => $request->id_localidad,
                'activo' => $request->has('activo'),
            ];

            // Crear el comité primero
            $comite = ComiteVigilancia::create($comiteData);
            Log::info('Comité creado ID: ' . $comite->id);

            // Guardar archivo de minuta si se subió
            if ($request->hasFile('archivo_minuta')) {
                try {
                    $minuta = $request->file('archivo_minuta');
                    $nombreMinuta = 'minuta_' . $comite->id . '_' . time() . '.pdf';

                    Log::info("Subiendo minuta: {$nombreMinuta}");

                    // Crear directorio si no existe
                    $directorioMinutas = 'minutas_comites';
                    if (!Storage::disk('public')->exists($directorioMinutas)) {
                        Storage::disk('public')->makeDirectory($directorioMinutas);
                    }

                    // Guardar archivo
                    $rutaMinuta = $minuta->storeAs('public/' . $directorioMinutas, $nombreMinuta);
                    $rutaMinutaDB = str_replace('public/', '', $rutaMinuta);

                    // Actualizar comité con la ruta de la minuta
                    $comite->update(['archivo_minuta' => $rutaMinutaDB]);

                    Log::info("Minuta guardada en: " . $rutaMinutaDB);
                } catch (\Exception $e) {
                    Log::error("Error al guardar minuta: " . $e->getMessage());
                }
            }

            // Guardar lista de asistencia si se subió
            if ($request->hasFile('lista_asistencia')) {
                try {
                    $listaAsistencia = $request->file('lista_asistencia');
                    $nombreLista = 'lista_asistencia_' . $comite->id . '_' . time() . '.' . $listaAsistencia->getClientOriginalExtension();

                    Log::info("Subiendo lista de asistencia: {$nombreLista}");

                    // Crear directorio si no existe
                    $directorioListas = 'listas_asistencia';
                    if (!Storage::disk('public')->exists($directorioListas)) {
                        Storage::disk('public')->makeDirectory($directorioListas);
                    }

                    // Guardar archivo
                    $rutaLista = $listaAsistencia->storeAs('public/' . $directorioListas, $nombreLista);
                    $rutaListaDB = str_replace('public/', '', $rutaLista);

                    // Actualizar comité con la ruta
                    $comite->update(['lista_asistencia' => $rutaListaDB]);

                    Log::info("Lista de asistencia guardada en: " . $rutaListaDB);
                } catch (\Exception $e) {
                    Log::error("Error al guardar lista de asistencia: " . $e->getMessage());
                }
            }

            // Guardar materiales de difusión - NUEVO FORMATO
            $materialesGuardados = [];

            // Verificar si hay archivos subidos
            if ($request->hasFile('material_archivo')) {
                Log::info('Archivos de materiales encontrados: ' . count($request->file('material_archivo')));

                $tipos = $request->input('material_tipo', []);
                $cantidades = $request->input('material_cantidad', []);
                $archivos = $request->file('material_archivo', []);

                foreach ($archivos as $index => $archivo) {
                    if ($archivo && $archivo instanceof \Illuminate\Http\UploadedFile) {
                        $tipo = $tipos[$index] ?? 'general';
                        $cantidad = $cantidades[$index] ?? 1;
                        $extension = $archivo->getClientOriginalExtension();
                        $nombreMaterial = 'material_difusion_' . $comite->id . '_' . $index . '_' . time() . '.' . $extension;

                        // Crear directorio si no existe
                        $directorioMateriales = 'material_difusion/' . $comite->id;
                        if (!Storage::disk('public')->exists($directorioMateriales)) {
                            Storage::disk('public')->makeDirectory($directorioMateriales);
                        }

                        // Guardar archivo
                        $rutaMaterial = $archivo->storeAs('public/' . $directorioMateriales, $nombreMaterial);
                        $rutaMaterialDB = str_replace('public/', '', $rutaMaterial);

                        $materialesGuardados[] = [
                            'tipo' => $tipo,
                            'cantidad' => (int) $cantidad,
                            'ruta' => $rutaMaterialDB
                        ];

                        Log::info("Material guardado - Índice: {$index}, Tipo: {$tipo}, Cantidad: {$cantidad}, Ruta: {$rutaMaterialDB}");
                    } else {
                        Log::warning("Archivo en índice {$index} no es válido");
                    }
                }

                // Guardar materiales como JSON en la base de datos
                if (!empty($materialesGuardados)) {
                    $comite->update(['material_difusion' => $materialesGuardados]);
                    Log::info("Total de materiales guardados: " . count($materialesGuardados));
                } else {
                    Log::warning('No se pudo guardar ningún material');
                }
            } else {
                Log::info('No hay archivos de materiales en la request');
                Log::info('Archivos disponibles:', array_keys($request->allFiles()));
            }

            // Guardar fotografías de la reunión
            if ($request->hasFile('fotografias')) {
                try {
                    $fotografias = [];
                    foreach ($request->file('fotografias') as $index => $foto) {
                        $nombreFoto = 'foto_' . $comite->id . '_' . ($index + 1) . '_' . time() . '.jpg';

                        Log::info("Subiendo fotografía: {$nombreFoto}");

                        // Crear directorio si no existe
                        $directorioFotos = 'fotografias_reunion/' . $comite->id;
                        if (!Storage::disk('public')->exists($directorioFotos)) {
                            Storage::disk('public')->makeDirectory($directorioFotos);
                        }

                        // Guardar archivo
                        $rutaFoto = $foto->storeAs('public/' . $directorioFotos, $nombreFoto);
                        $rutaFotoDB = str_replace('public/', '', $rutaFoto);

                        $fotografias[] = $rutaFotoDB;
                    }

                    // Guardar rutas como JSON en la base de datos
                    $comite->update(['fotografias_reunion' => json_encode($fotografias)]);

                    Log::info("Fotografías guardadas: " . count($fotografias) . " archivos");
                } catch (\Exception $e) {
                    Log::error("Error al guardar fotografías: " . $e->getMessage());
                }
            }

            // Crear elementos
            foreach ($request->elementos as $index => $elementoData) {
                Log::info("Procesando elemento {$index}: ", [
                    'nombre' => $elementoData['nombre_completo'],
                    'tipo' => $elementoData['tipo_elemento']
                ]);

                $elemento = ElementoComite::create([
                    'comite_vigilancia_id' => $comite->id,
                    'nombre_completo' => $elementoData['nombre_completo'],
                    'tipo_elemento' => $elementoData['tipo_elemento'],
                ]);

                Log::info("Elemento creado ID: " . $elemento->id);
            }

            // Registrar en bitácora la creación con detalles de materiales
            if (auth()->check()) {
                $detallesMateriales = "";
                if (!empty($materiales)) {
                    $detallesMateriales = " - Materiales: " . count($materiales);
                }
                Bitacora::registrar(
                    'Creación',
                    'Comités de Vigilancia',
                    "Comité creado: " . $comite->getNombreParaBitacora() . $detallesMateriales
                );
            }

            Log::info('=== FIN STORE COMITÉ - ÉXITO ===');
            return redirect()->route('comites.index')->with('success', 'Comité de vigilancia creado exitosamente.');
        } catch (\Exception $e) {
            Log::error('Error en store comité: ' . $e->getMessage());
            Log::error('Trace: ' . $e->getTraceAsString());

            return back()->withInput()->withErrors([
                'error' => 'Error al crear el comité: ' . $e->getMessage()
            ]);
        }
    }

    public function show(ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']) && $comite->dependencia_id != Auth::user()->dependencia_id) {
            abort(403, 'No autorizado para ver este comité.');
        }

        $comite->load(['dependencia', 'programa', 'elementos', 'estado', 'municipio', 'localidad']);

        return view('comites.show', compact('comite'));
    }

    public function edit(ComiteVigilancia $comite)
    {
        // Verificar roles
        $esAdmin = Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']);
        $esCoordinador = Auth::user()->hasRole('Instancia_Normativa');
        $esDeSuDependencia = $comite->dependencia_id == Auth::user()->dependencia_id;

        // LOG PARA DEPURACIÓN
        Log::info('=== INTENTO DE EDICIÓN ===');
        Log::info('Usuario: ' . Auth::user()->name);
        Log::info('Rol Admin: ' . ($esAdmin ? 'SÍ' : 'NO'));
        Log::info('Rol Coordinador: ' . ($esCoordinador ? 'SÍ' : 'NO'));
        Log::info('Comité ID: ' . $comite->id);
        Log::info('Comité validado: ' . ($comite->estaValidado() ? 'SÍ' : 'NO'));
        Log::info('Dependencia del comité: ' . $comite->dependencia_id);
        Log::info('Dependencia del usuario: ' . Auth::user()->dependencia_id);
        Log::info('Es de su dependencia: ' . ($esDeSuDependencia ? 'SÍ' : 'NO'));

        // VERIFICACIÓN 1: ¿El usuario tiene permiso para editar este comité?
        // Si no es admin ni coordinador, y no es de su dependencia, no puede editar
        if (!$esAdmin && !$esCoordinador && !$esDeSuDependencia) {
            abort(403, 'No autorizado para editar este comité.');
        }

        // VERIFICACIÓN 2: Si es coordinador pero NO admin, verificar que sea de su dependencia
        if ($esCoordinador && !$esAdmin && !$esDeSuDependencia) {
            abort(403, 'No autorizado para editar comités de otras dependencias.');
        }

        // VERIFICACIÓN 3: Si el comité está validado, verificar quién puede editarlo
        if ($comite->estaValidado()) {
            // Caso 1: Es admin - PUEDE EDITAR (incluso estando validado)
            if ($esAdmin) {
                Log::info('Admin editando comité validado - PERMITIDO');
                // No hacer nada, permitir acceso
            }
            // Caso 2: Es coordinador pero NO admin - NO PUEDE EDITAR comités validados
            else if ($esCoordinador) {
                Log::info('Coordinador intentando editar comité validado - BLOQUEADO');
                return redirect()->route('comites.show', $comite)
                    ->with('warning', 'Este comité ya ha sido validado. Para editarlo, un administrador debe invalidarlo primero.');
            }
            // Caso 3: Otro usuario - NO PUEDE EDITAR
            else {
                Log::info('Usuario sin permisos intentando editar comité validado - BLOQUEADO');
                return redirect()->route('comites.show', $comite)
                    ->with('warning', 'Este comité ya ha sido validado y no puede ser editado.');
            }
        }

        // Cargar datos para los selects
        if ($esAdmin) {
            // Admin ve todas las dependencias y programas
            $dependencias = Dependencia::where('activo', true)->get();
            $programas = Programa::where('activo', true)->get();
        } else {
            // Coordinador solo ve su dependencia y sus programas
            $dependencias = Dependencia::where('id', Auth::user()->dependencia_id)
                ->where('activo', true)
                ->get();
            $programas = Programa::where('dependencia_id', Auth::user()->dependencia_id)
                ->where('activo', true)
                ->get();
        }

        $estados = Estado::where('activo', true)->orderBy('nombre')->get();

        // Cargar relaciones necesarias
        $comite->load(['elementos', 'estado', 'municipio', 'localidad']);

        return view('comites.edit', compact('comite', 'dependencias', 'programas', 'estados'));
    }

    /**
     * Actualiza un comité específico
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\ComiteVigilancia  $comite
     * @return \Illuminate\Http\Response
     */
    /**
     * Actualiza un comité específico
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\ComiteVigilancia  $comite
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ComiteVigilancia $comite)
    {
        // Verificar roles
        $esAdmin = Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']);
        $esCoordinador = Auth::user()->hasRole('Instancia_Normativa');
        $esDeSuDependencia = $comite->dependencia_id == Auth::user()->dependencia_id;

        Log::info('=== UPDATE COMITÉ ===');
        Log::info('ID: ' . $comite->id);
        Log::info('Usuario: ' . Auth::user()->name);
        Log::info('Rol Admin: ' . ($esAdmin ? 'SÍ' : 'NO'));
        Log::info('Datos recibidos:', $request->except(['_token', '_method']));

        // Verificar permisos básicos
        if (!$esAdmin && !$esCoordinador && !$esDeSuDependencia) {
            abort(403, 'No autorizado para actualizar este comité.');
        }

        if ($esCoordinador && !$esAdmin && !$esDeSuDependencia) {
            abort(403, 'No autorizado para actualizar comités de otras dependencias.');
        }

        // Validaciones
        $rules = [
            'dependencia_id' => 'required|exists:dependencias,id',
            'programa_id' => 'required|exists:programas,id',
            'nombre' => 'required|string|max:255',
            'id_estado' => 'required|exists:estados,id_estado',
            'id_municipio' => 'required|exists:municipios,id_municipio',
            'id_localidad' => 'required|exists:localidades,id_localidad',
            'archivo_minuta' => 'nullable|file|mimes:pdf|max:5120',
            'activo' => 'nullable|boolean',
            // Validación para nuevos materiales
            'nuevos_materiales' => 'nullable|array',
            'nuevos_materiales.*.tipo' => 'required|string|max:100',
            'nuevos_materiales.*.cantidad' => 'required|integer|min:1',
            'nuevos_materiales.*.archivo' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:5120',
        ];

        // Validar archivos solo si se subieron
        if ($request->hasFile('lista_asistencia')) {
            $rules['lista_asistencia'] = 'file|mimes:pdf,doc,docx,xls,xlsx|max:5120';
        }

        if ($request->hasFile('fotografias')) {
            $rules['fotografias.*'] = 'image|mimes:jpg,jpeg|max:2048';
        }

        $request->validate($rules);

        // Datos básicos a actualizar
        $updateData = [
            'dependencia_id' => $request->dependencia_id,
            'programa_id' => $request->programa_id,
            'nombre' => $request->nombre,
            'id_estado' => $request->id_estado,
            'id_municipio' => $request->id_municipio,
            'id_localidad' => $request->id_localidad,
            'activo' => $request->has('activo') ? true : false,
        ];

        /**
         * IMPORTANTE: Si el comité estaba validado y se está editando,
         * automáticamente pierde la validación (debe volver a validarse después)
         */
        if ($comite->estaValidado()) {
            Log::info('Comité validado siendo editado - SE QUITARÁ LA VALIDACIÓN');
            $updateData['validado'] = false;
            $updateData['validado_por'] = null;
            $updateData['fecha_validacion'] = null;
        }

        // Guardar archivo de minuta si se subió
        if ($request->hasFile('archivo_minuta')) {
            try {
                // Eliminar minuta anterior si existe
                if ($comite->archivo_minuta && Storage::disk('public')->exists($comite->archivo_minuta)) {
                    Storage::disk('public')->delete($comite->archivo_minuta);
                }

                $minuta = $request->file('archivo_minuta');
                $nombreMinuta = 'minuta_' . $comite->id . '_' . time() . '.pdf';

                Log::info('Actualizando minuta: ' . $nombreMinuta);

                // Crear directorio si no existe
                $directorioMinutas = 'minutas_comites';
                if (!Storage::disk('public')->exists($directorioMinutas)) {
                    Storage::disk('public')->makeDirectory($directorioMinutas);
                }

                // Guardar archivo
                $rutaMinuta = $minuta->storeAs('public/' . $directorioMinutas, $nombreMinuta);
                $rutaMinutaDB = str_replace('public/', '', $rutaMinuta);

                // Agregar ruta de minuta a los datos de actualización
                $updateData['archivo_minuta'] = $rutaMinutaDB;

                Log::info('Minuta actualizada en: ' . $rutaMinutaDB);
            } catch (\Exception $e) {
                Log::error('Error al actualizar minuta: ' . $e->getMessage());
            }
        }

        // Guardar lista de asistencia si se subió
        if ($request->hasFile('lista_asistencia')) {
            try {
                // Eliminar lista anterior si existe
                if ($comite->lista_asistencia && Storage::disk('public')->exists($comite->lista_asistencia)) {
                    Storage::disk('public')->delete($comite->lista_asistencia);
                }

                $listaAsistencia = $request->file('lista_asistencia');
                $nombreLista = 'lista_asistencia_' . $comite->id . '_' . time() . '.' . $listaAsistencia->getClientOriginalExtension();

                Log::info('Actualizando lista de asistencia: ' . $nombreLista);

                // Crear directorio si no existe
                $directorioListas = 'listas_asistencia';
                if (!Storage::disk('public')->exists($directorioListas)) {
                    Storage::disk('public')->makeDirectory($directorioListas);
                }

                // Guardar archivo
                $rutaLista = $listaAsistencia->storeAs('public/' . $directorioListas, $nombreLista);
                $rutaListaDB = str_replace('public/', '', $rutaLista);

                // Agregar ruta a los datos de actualización
                $updateData['lista_asistencia'] = $rutaListaDB;

                Log::info('Lista de asistencia actualizada en: ' . $rutaListaDB);
            } catch (\Exception $e) {
                Log::error('Error al actualizar lista de asistencia: ' . $e->getMessage());
            }
        }

        // Agregar nuevos materiales de difusión
        if ($request->has('nuevos_materiales') && is_array($request->nuevos_materiales)) {
            try {
                // Obtener materiales existentes
                $materiales = $comite->material_difusion;
                if (!is_array($materiales)) {
                    $materiales = [];
                }

                $materialesAgregados = 0;

                foreach ($request->nuevos_materiales as $materialData) {
                    if (isset($materialData['archivo']) && $materialData['archivo'] instanceof \Illuminate\Http\UploadedFile) {
                        $archivo = $materialData['archivo'];
                        $extension = $archivo->getClientOriginalExtension();
                        $nombreMaterial = 'material_difusion_' . $comite->id . '_' . uniqid() . '.' . $extension;

                        Log::info('Agregando material de difusión: ' . $nombreMaterial . ' - Tipo: ' . $materialData['tipo'] . ' - Cantidad: ' . $materialData['cantidad']);

                        // Crear directorio si no existe
                        $directorioMateriales = 'material_difusion/' . $comite->id;
                        if (!Storage::disk('public')->exists($directorioMateriales)) {
                            Storage::disk('public')->makeDirectory($directorioMateriales);
                        }

                        // Guardar archivo
                        $rutaMaterial = $archivo->storeAs('public/' . $directorioMateriales, $nombreMaterial);
                        $rutaMaterialDB = str_replace('public/', '', $rutaMaterial);

                        $materiales[] = [
                            'tipo' => $materialData['tipo'],
                            'cantidad' => (int) $materialData['cantidad'],
                            'ruta' => $rutaMaterialDB
                        ];

                        $materialesAgregados++;
                    }
                }

                // Actualizar materiales en BD
                $updateData['material_difusion'] = $materiales;

                Log::info('Material de difusión actualizado. Se agregaron ' . $materialesAgregados . ' nuevos archivos. Total: ' . count($materiales));
            } catch (\Exception $e) {
                Log::error('Error al actualizar material de difusión: ' . $e->getMessage());
            }
        }

        // Guardar fotografías de la reunión (agregar nuevas)
        if ($request->hasFile('fotografias')) {
            try {
                // Obtener fotografías existentes
                $fotografias = $comite->fotografias_reunion;
                if (!is_array($fotografias)) {
                    $fotografias = [];
                }

                foreach ($request->file('fotografias') as $foto) {
                    $nombreFoto = 'foto_' . $comite->id . '_' . uniqid() . '_' . time() . '.jpg';

                    Log::info('Agregando fotografía: ' . $nombreFoto);

                    // Crear directorio si no existe
                    $directorioFotos = 'fotografias_reunion/' . $comite->id;
                    if (!Storage::disk('public')->exists($directorioFotos)) {
                        Storage::disk('public')->makeDirectory($directorioFotos);
                    }

                    // Guardar archivo
                    $rutaFoto = $foto->storeAs('public/' . $directorioFotos, $nombreFoto);
                    $rutaFotoDB = str_replace('public/', '', $rutaFoto);

                    $fotografias[] = $rutaFotoDB;
                }

                // Actualizar fotografías en BD
                $updateData['fotografias_reunion'] = json_encode($fotografias);

                Log::info('Fotografías actualizadas. Total: ' . count($fotografias) . ' fotos');
            } catch (\Exception $e) {
                Log::error('Error al actualizar fotografías: ' . $e->getMessage());
            }
        }

        // Actualizar el comité
        $comite->update($updateData);

        // Refrescar la instancia para asegurar datos actualizados
        $comite->refresh();

        // Registrar en bitácora si se agregaron materiales
        if ($request->has('nuevos_materiales') && !empty(array_filter($request->nuevos_materiales))) {
            Bitacora::registrar(
                'Actualización',
                'Comités de Vigilancia',
                "Se agregaron nuevos materiales de difusión al comité: " . $comite->getNombreParaBitacora()
            );
        }

        Log::info('Comité actualizado exitosamente. Validado: ' . ($comite->estaValidado() ? 'SÍ' : 'NO'));

        return redirect()->route('comites.index')
            ->with('success', 'Comité de vigilancia actualizado exitosamente.');
    }


    /**
     * Eliminar material de difusión específico por índice
     */
    public function eliminarMaterialDifusion(Request $request, ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']) && $comite->dependencia_id != Auth::user()->dependencia_id) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        // Verificar si el comité está validado
        if ($comite->estaValidado()) {
            return response()->json([
                'success' => false,
                'message' => 'Este comité ya ha sido validado y no se pueden eliminar archivos.'
            ], 403);
        }

        $request->validate([
            'indice' => 'required|integer|min:0'
        ]);

        $indice = $request->indice;

        try {
            Log::info('Eliminando material de difusión con índice: ' . $indice);

            $materiales = $comite->material_difusion;

            if (!is_array($materiales) || !isset($materiales[$indice])) {
                return response()->json(['success' => false, 'message' => 'Material no encontrado'], 404);
            }

            $material = $materiales[$indice];

            // Eliminar archivo físico
            if (isset($material['ruta']) && Storage::disk('public')->exists($material['ruta'])) {
                Storage::disk('public')->delete($material['ruta']);
                Log::info('Archivo físico eliminado: ' . $material['ruta']);
            }

            // Eliminar del array
            unset($materiales[$indice]);
            $materiales = array_values($materiales); // Reindexar

            // Actualizar en base de datos
            $comite->material_difusion = $materiales;
            $comite->save();

            // Registrar en bitácora
            Bitacora::registrar(
                'Eliminación',
                'Comités de Vigilancia',
                "Material de difusión eliminado del comité: " . $comite->getNombreParaBitacora() . " - Tipo: " . ($material['tipo'] ?? 'N/A')
            );

            Log::info('Material actualizado en BD. Restantes: ' . count($materiales));

            return response()->json([
                'success' => true,
                'message' => 'Material eliminado correctamente',
                'count' => count($materiales)
            ]);
        } catch (\Exception $e) {
            Log::error("Error al eliminar material de difusión: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al eliminar archivo'], 500);
        }
    }

    /**
     * Eliminar fotografía de la reunión
     */
    public function eliminarFotografia(Request $request, ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']) && $comite->dependencia_id != Auth::user()->dependencia_id) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        // Verificar si el comité está validado
        if ($comite->estaValidado()) {
            return response()->json([
                'success' => false,
                'message' => 'Este comité ya ha sido validado y no se pueden eliminar archivos.'
            ], 403);
        }

        $request->validate([
            'archivo' => 'required|string'
        ]);

        $fotoRuta = $request->archivo;

        try {
            Log::info('Eliminando fotografía: ' . $fotoRuta);

            // Obtener array actual
            $fotografias = $comite->fotografias_reunion;

            if (!is_array($fotografias)) {
                $fotografias = [];
            }

            // Buscar y eliminar la foto del array
            $indice = array_search($fotoRuta, $fotografias);
            if ($indice !== false) {
                // Eliminar archivo físico
                if (Storage::disk('public')->exists($fotoRuta)) {
                    Storage::disk('public')->delete($fotoRuta);
                    Log::info('Foto física eliminada');
                }

                // Eliminar del array
                unset($fotografias[$indice]);
                $fotografias = array_values($fotografias); // Reindexar

                // Actualizar en base de datos
                $comite->update(['fotografias_reunion' => !empty($fotografias) ? json_encode($fotografias) : null]);

                Log::info('Fotografías actualizadas en BD');

                return response()->json([
                    'success' => true,
                    'message' => 'Fotografía eliminada correctamente',
                    'count' => count($fotografias)
                ]);
            }

            return response()->json(['success' => false, 'message' => 'Fotografía no encontrada'], 404);
        } catch (\Exception $e) {
            Log::error("Error al eliminar fotografía: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al eliminar fotografía'], 500);
        }
    }

    /**
     * Eliminar lista de asistencia
     */
    public function eliminarListaAsistencia(Request $request, ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']) && $comite->dependencia_id != Auth::user()->dependencia_id) {
            return response()->json(['success' => false, 'message' => 'No autorizado'], 403);
        }

        // Verificar si el comité está validado
        if ($comite->estaValidado()) {
            return response()->json([
                'success' => false,
                'message' => 'Este comité ya ha sido validado y no se pueden eliminar archivos.'
            ], 403);
        }

        $request->validate([
            'archivo' => 'required|string'
        ]);

        $archivoRuta = $request->archivo;

        try {
            Log::info('Eliminando lista de asistencia: ' . $archivoRuta);

            // Verificar que la ruta coincide con la que tiene el comité
            if ($comite->lista_asistencia !== $archivoRuta) {
                Log::warning('La ruta no coincide: ' . $comite->lista_asistencia . ' vs ' . $archivoRuta);
                return response()->json(['success' => false, 'message' => 'El archivo no pertenece a este comité'], 404);
            }

            // Eliminar archivo físico
            if (Storage::disk('public')->exists($archivoRuta)) {
                Storage::disk('public')->delete($archivoRuta);
                Log::info('Archivo físico eliminado');
            }

            // Actualizar en base de datos
            $comite->update(['lista_asistencia' => null]);

            Log::info('Lista de asistencia actualizada en BD');

            return response()->json([
                'success' => true,
                'message' => 'Lista de asistencia eliminada correctamente'
            ]);
        } catch (\Exception $e) {
            Log::error("Error al eliminar lista de asistencia: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Error al eliminar archivo'], 500);
        }
    }

    public function destroy(ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']) && $comite->dependencia_id != Auth::user()->dependencia_id) {
            abort(403, 'No autorizado para eliminar este comité.');
        }

        $comite->elementos()->delete();
        $comite->delete();

        return redirect()->route('comites.index')->with('success', 'Comité de vigilancia eliminado exitosamente.');
    }

    public function addElemento(Request $request, ComiteVigilancia $comite)
    {
        // Verificar permisos - Solo Instancia Normativa y Ejecutora pueden agregar elementos
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control', 'Instancia_Normativa', 'Instancia_Ejecutora'])) {
            abort(403, 'No autorizado para agregar elementos al comité.');
        }

        // Verificar que el comité no esté validado
        if ($comite->estaValidado()) {
            return redirect()->back()->with('error', 'No se pueden agregar elementos a un comité validado.');
        }

        Log::info('=== AGREGANDO ELEMENTO A COMITÉ ===');
        Log::info('Comité ID: ' . $comite->id);
        Log::info('Datos recibidos:', $request->all());

        $request->validate([
            'nombre_completo' => 'required|string|max:255',
            'tipo_elemento' => 'required|string|max:100',
            // ELIMINAR: 'archivo_ine' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        try {
            $elemento = ElementoComite::create([
                'comite_vigilancia_id' => $comite->id,
                'nombre_completo' => $request->nombre_completo,
                'tipo_elemento' => $request->tipo_elemento,
            ]);

            Log::info('Elemento creado ID: ' . $elemento->id);
            // ELIMINAR: lógica de archivo INE

            Log::info('=== ELEMENTO AGREGADO CON ÉXITO ===');
            return redirect()->route('comites.show', $comite)->with('success', 'Elemento agregado al comité.');
        } catch (\Exception $e) {
            Log::error('Error al agregar elemento: ' . $e->getMessage());
            return back()->withInput()->withErrors([
                'error' => 'Error al agregar el elemento: ' . $e->getMessage()
            ]);
        }
    }

    public function removeElemento(ElementoComite $elemento)
    {
        $comiteId = $elemento->comite_vigilancia_id;
        $elemento->delete();

        return redirect()->route('comites.show', $comiteId)->with('success', 'Elemento eliminado del comité.');
    }

    /**
     * Muestra el formulario de validación con carta y materiales
     */
    public function formValidar(ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            abort(403, 'No autorizado para validar comités.');
        }

        if ($comite->estaValidado()) {
            return redirect()->route('comites.show', $comite)
                ->with('warning', 'Este comité ya está validado.');
        }

        return view('comites.validar', compact('comite'));
    }
    /**
     * Validar un comité
     */
    /**
     * Procesa la validación (carta PDF + materiales de contraloría OBLIGATORIOS)
     */
    public function validar(Request $request, ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            abort(403, 'No autorizado para validar comités.');
        }

        if ($comite->estaValidado()) {
            return redirect()->route('comites.show', $comite)
                ->with('warning', 'Este comité ya está validado.');
        }

        $request->validate([
            'carta_validacion' => 'required|file|mimes:pdf|max:5120',
            'material_contraloria' => 'required|array|min:1',
            'material_contraloria.*.tipo' => 'required|string|max:100',
            'material_contraloria.*.cantidad' => 'required|integer|min:1',
            'material_contraloria.*.archivo' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,jpg,jpeg,png|max:5120',
        ], [
            'carta_validacion.required' => 'La carta de validación es obligatoria.',
            'carta_validacion.mimes' => 'La carta de validación debe ser un PDF.',
            'material_contraloria.required' => 'Debe registrar al menos un material de difusión entregado por Contraloría.',
            'material_contraloria.min' => 'Debe registrar al menos un material de difusión entregado por Contraloría.',
        ]);

        try {
            // 1) Carta de validación
            $carta = $request->file('carta_validacion');
            $nombreCarta = 'carta_validacion_' . $comite->id . '_' . time() . '.pdf';

            if (!Storage::disk('public')->exists('cartas_validacion')) {
                Storage::disk('public')->makeDirectory('cartas_validacion');
            }

            $rutaCarta = $carta->storeAs('public/cartas_validacion', $nombreCarta);
            $rutaCartaDB = str_replace('public/', '', $rutaCarta);

            // 2) Materiales de contraloría
            $materialesGuardados = [];
            $filas = $request->input('material_contraloria', []);

            foreach ($filas as $index => $fila) {
                $archivo = $request->file("material_contraloria.{$index}.archivo");

                if (!$archivo || !$archivo->isValid()) {
                    continue;
                }

                $tipo = $fila['tipo'] ?? 'general';
                $cantidad = $fila['cantidad'] ?? 1;
                $extension = $archivo->getClientOriginalExtension();
                $nombreMaterial = 'material_contraloria_' . $comite->id . '_' . $index . '_' . time() . '.' . $extension;

                $directorio = 'material_contraloria/' . $comite->id;
                if (!Storage::disk('public')->exists($directorio)) {
                    Storage::disk('public')->makeDirectory($directorio);
                }

                $rutaMaterial = $archivo->storeAs('public/' . $directorio, $nombreMaterial);
                $rutaMaterialDB = str_replace('public/', '', $rutaMaterial);

                $materialesGuardados[] = [
                    'tipo' => $tipo,
                    'cantidad' => (int) $cantidad,
                    'ruta' => $rutaMaterialDB,
                ];
            }

            if (empty($materialesGuardados)) {
                return back()->withInput()
                    ->with('error', 'Debe adjuntar al menos un archivo de material de contraloría válido.');
            }

            // 3) Validar comité
            $comite->validar(Auth::id(), $rutaCartaDB, $materialesGuardados);

            Bitacora::registrar(
                'Validación',
                'Comités de Vigilancia',
                "Comité validado: " . $comite->getNombreParaBitacora()
                    . " - Carta y " . count($materialesGuardados) . " material(es) registrado(s)"
            );

            return redirect()->route('comites.show', $comite)
                ->with('success', '✅ Comité validado correctamente con carta y materiales registrados.');
        } catch (\Exception $e) {
            Log::error('Error al validar comité: ' . $e->getMessage());
            return back()->withInput()->with('error', 'Error al validar el comité: ' . $e->getMessage());
        }
    }
    /**
     * Invalidar un comité
     */
    public function invalidar(Request $request, ComiteVigilancia $comite)
    {
        // Solo administradores pueden invalidar
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            abort(403, 'No autorizado para invalidar comités.');
        }

        Log::info('=== INVALIDANDO COMITÉ ===');
        Log::info('ID: ' . $comite->id);
        Log::info('Usuario: ' . Auth::user()->name);
        Log::info('Estado ANTES de invalidar: ' . ($comite->estaValidado() ? 'VALIDADO' : 'NO VALIDADO'));

        /**
         * Usamos el método del modelo que implementamos con save()
         * Esto asegura que la instancia actual refleje los cambios
         */
        $comite->invalidar();

        // Refrescamos para estar 100% seguros
        $comite->refresh();

        Log::info('Estado DESPUÉS de invalidar: ' . ($comite->estaValidado() ? 'VALIDADO' : 'NO VALIDADO'));

        // Registrar en bitácora
        if (auth()->check()) {
            Bitacora::registrar(
                'Invalidación',
                'Comités de Vigilancia',
                "Comité invalidado: " . $comite->getNombreParaBitacora()
            );
        }

        /**
         * IMPORTANTE: Redirigimos a la página de edición con el ID
         * Esto forzará una nueva carga del comité desde la BD
         */
        return redirect()->route('comites.edit', ['comite' => $comite->id])
            ->with('success', 'Comité invalidado. Ahora puede editarlo.');
    }

    /**
     * Registra que el comité NO fue validado
     */
    public function noValidar(Request $request, ComiteVigilancia $comite)
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            abort(403, 'No autorizado para rechazar validación de comités.');
        }

        $request->validate([
            'observaciones' => 'required|string|min:10|max:2000',
        ], [
            'observaciones.required' => 'Debe explicar por qué no se valida el comité.',
            'observaciones.min' => 'Las observaciones deben tener al menos 10 caracteres.',
        ]);

        try {
            $comite->noValidar(Auth::id(), $request->observaciones);

            Bitacora::registrar(
                'No Validación',
                'Comités de Vigilancia',
                "Comité NO validado: " . $comite->getNombreParaBitacora()
                    . " - Observaciones: " . $request->observaciones
            );

            return redirect()->route('comites.show', $comite)
                ->with('warning', '⚠️ Se registró que el comité NO fue validado con las observaciones indicadas.');
        } catch (\Exception $e) {
            Log::error('Error al no validar comité: ' . $e->getMessage());
            return back()->with('error', 'Error al registrar la no validación: ' . $e->getMessage());
        }
    }

    /**
     * Listar comités pendientes de validación
     */
    public function pendientes()
    {
        if (!Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control'])) {
            abort(403, 'No autorizado para ver comités pendientes.');
        }

        $comites = ComiteVigilancia::pendientes()
            ->with(['dependencia', 'programa', 'elementos', 'estado', 'municipio', 'localidad'])
            ->get();

        return view('comites.pendientes', compact('comites'));
    }
}
