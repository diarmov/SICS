@extends('layouts.admin')

@section('title', 'Ver Comité - SICS')

@section('content')
<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-tinto text-white d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">{{ $comite->nombre }}</h4>
                        @if($comite->estaValidado())
                        <small class="text-light">
                            <i class="fas fa-check-circle"></i>
                            Validado por {{ $comite->validador->name ?? 'Administrador' }}
                            el {{ optional($comite->fecha_validacion)->format('d/m/Y H:i') ?? 'Fecha no disponible' }}
                        </small>
                        @else
                        <small class="text-warning">
                            <i class="fas fa-clock"></i> Pendiente de validación
                        </small>
                        @endif
                    </div>
                    <div>
                        <!-- Botones de validación para SuperUsuario y Organo_Estatal_de_Control -->
                        @if(Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']))
                        @if(!$comite->estaValidado())
                        @if(Auth::user()->hasRole(['SuperUsuario', 'Organo_Estatal_de_Control']))
                        @if(!$comite->estaValidado())
                        <a href="{{ route('comites.form-validar', $comite) }}" class="btn btn-success btn-sm">
                            <i class="fas fa-check-circle"></i> Validar Comité
                        </a>
                        @else
                        <form action="{{ route('comites.invalidar', $comite) }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm"
                                onclick="return confirm('¿Invalidar este comité?')">
                                <i class="fas fa-times-circle"></i> Invalidar
                            </button>
                        </form>
                        @endif
                        @endif
                        @endif
                        @endif
                        @php
                        $puedeEditar = !$comite->estaValidado() || Auth::user()->hasRole(['SuperUsuario',
                        'Organo_Estatal_de_Control']);
                        @endphp

                        @if($puedeEditar)
                        <a href="{{ route('comites.edit', $comite) }}" class="btn btn-light btn-sm">Editar</a>
                        </a>

                        @endif

                        <a href="{{ route('comites.index') }}" class="btn btn-secondary btn-sm">Volver</a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Resumen de validación -->
                    @if($comite->estaValidado())
                    <div class="alert alert-success">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle fa-2x me-3"></i>
                            <div>
                                <h5 class="mb-1">✅ Comité Validado</h5>
                                <p class="mb-0">Validado por {{ $comite->validador->name ?? 'Administrador' }}
                                    el {{ optional($comite->fecha_validacion)->format('d/m/Y H:i') }}.</p>
                            </div>
                        </div>
                    </div>
                    @elseif($comite->estaNoValidado())
                    <div class="alert alert-danger">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-times-circle fa-2x me-3"></i>
                            <div>
                                <h5 class="mb-1">❌ Comité NO Validado</h5>
                                <p class="mb-1"><strong>Registrado por:</strong>
                                    {{ $comite->noValidador->name ?? 'Administrador' }}
                                    el {{ optional($comite->fecha_no_validacion)->format('d/m/Y H:i') }}</p>
                                <p class="mb-0"><strong>Observaciones:</strong> {{ $comite->observaciones_no_validacion
                                    }}</p>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="alert alert-warning">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-clock fa-2x me-3"></i>
                            <div>
                                <h5 class="mb-1">⏳ Pendiente de Validación</h5>
                                <p class="mb-0">Este comité está pendiente de revisión y validación.</p>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Resto del contenido existente... -->
                    <div class="row">
                        <div class="col-md-6">
                            <h5 class="text-tinto">Información del Comité</h5>
                            <!-- ... contenido existente ... -->
                        </div>
                        <div class="col-md-6">
                            <h5 class="text-tinto">Estado de Documentación</h5>
                            <div class="list-group">
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    Minuta del Comité
                                    @if($comite->archivo_minuta)
                                    <span class="badge bg-success rounded-pill">
                                        <i class="fas fa-check"></i> Subido
                                    </span>
                                    @else
                                    <span class="badge bg-danger rounded-pill">
                                        <i class="fas fa-times"></i> Faltante
                                    </span>
                                    @endif
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    Lista de Asistencia
                                    @if($comite->lista_asistencia)
                                    <span class="badge bg-success rounded-pill">
                                        <i class="fas fa-check"></i> Subido
                                    </span>
                                    @else
                                    <span class="badge bg-warning rounded-pill">
                                        <i class="fas fa-exclamation"></i> Opcional
                                    </span>
                                    @endif
                                </div>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>Material de Difusión</span>
                                        @if(count($comite->material_difusion) > 0)
                                        <span class="badge bg-success rounded-pill">
                                            {{ count($comite->material_difusion) }} material(es)
                                        </span>
                                        @else
                                        <span class="badge bg-warning rounded-pill">
                                            <i class="fas fa-exclamation"></i> Opcional
                                        </span>
                                        @endif
                                    </div>
                                    @if(count($comite->material_difusion) > 0)
                                    <div class="mt-2">
                                        @foreach($comite->material_difusion as $material)
                                        <div class="small mb-2 p-2 bg-light rounded">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>{{ ucfirst($material['tipo'] ?? 'General') }}</strong>
                                                    <span class="badge bg-secondary ms-2">Cantidad: {{
                                                        $material['cantidad'] ?? 1 }}</span>
                                                </div>
                                                <a href="{{ Storage::url($material['ruta']) }}" target="_blank"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download"></i> Ver archivo
                                                </a>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    Fotografías de Reunión
                                    @if(count($comite->fotografias_reunion) > 0)
                                    <span class="badge bg-success rounded-pill">
                                        <i class="fas fa-check"></i> {{ count($comite->fotografias_reunion) }} foto(s)
                                    </span>
                                    @else
                                    <span class="badge bg-warning rounded-pill">
                                        <i class="fas fa-exclamation"></i> Opcional
                                    </span>
                                    @endif
                                </div>

                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    Carta de Validación
                                    @if($comite->carta_validacion)
                                    <a href="{{ Storage::url($comite->carta_validacion) }}" target="_blank"
                                        class="badge bg-success rounded-pill text-decoration-none">
                                        <i class="fas fa-file-pdf"></i> Ver PDF
                                    </a>
                                    @else
                                    <span class="badge bg-secondary rounded-pill">
                                        <i class="fas fa-minus"></i> No aplica
                                    </span>
                                    @endif
                                </div>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span>Material de Contraloría</span>
                                        @php $matCont = $comite->material_contraloria ?? []; @endphp
                                        @if(count($matCont) > 0)
                                        <span class="badge bg-success rounded-pill">{{ count($matCont) }}
                                            material(es)</span>
                                        @else
                                        <span class="badge bg-secondary rounded-pill">Sin registro</span>
                                        @endif
                                    </div>
                                    @if(count($matCont) > 0)
                                    <div class="mt-2">
                                        @foreach($matCont as $material)
                                        <div class="small mb-2 p-2 bg-light rounded">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <strong>{{ ucfirst($material['tipo'] ?? 'General') }}</strong>
                                                    <span class="badge bg-secondary ms-2">Cantidad: {{
                                                        $material['cantidad'] ?? 1 }}</span>
                                                </div>
                                                <a href="{{ Storage::url($material['ruta']) }}" target="_blank"
                                                    class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download"></i> Ver archivo
                                                </a>
                                            </div>
                                        </div>
                                        @endforeach
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection