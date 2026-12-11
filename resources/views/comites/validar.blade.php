@extends('layouts.admin')

@section('title', 'Validar Comité - SICS')

@section('content')
<div class="container mt-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header bg-tinto text-white">
                    <h4 class="mb-0">Validar Comité de Contraloría Social</h4>
                </div>
                <div class="card-body">

                    @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    @endif

                    @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    <div class="alert alert-info">
                        <h5><i class="fas fa-clipboard-check me-2"></i>{{ $comite->nombre }}</h5>
                        <p class="mb-0">
                            <strong>Dependencia:</strong> {{ $comite->dependencia->dependencia ?? 'N/A' }}<br>
                            <strong>Programa:</strong> {{ $comite->programa->nombre ?? 'N/A' }}<br>
                            <strong>Ubicación:</strong> {{ $comite->ubicacion_completa }}
                        </p>
                    </div>

                    <form action="{{ route('comites.validar', $comite) }}" method="POST" enctype="multipart/form-data"
                        id="form-validar-comite">
                        @csrf

                        <h5 class="text-tinto mt-4">1. Carta de Validación del Comité (Obligatorio)</h5>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="carta_validacion" class="form-label">
                                        Carta de validación del Comité de Vigilancia (PDF) <span
                                            class="text-danger">*</span>
                                    </label>
                                    <input type="file"
                                        class="form-control @error('carta_validacion') is-invalid @enderror"
                                        id="carta_validacion" name="carta_validacion" accept=".pdf" required>
                                    <small class="text-muted">Suba el PDF de la carta de validación firmada (máx.
                                        5MB)</small>
                                    @error('carta_validacion')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <h5 class="text-tinto mt-4">2. Material de Difusión Entregado por Contraloría Social
                            (Obligatorio)</h5>
                        <p class="text-muted small mb-3">
                            Registre los materiales que la Dirección de Contraloría Social entregó durante la reunión
                            del comité.
                        </p>

                        <div id="materiales-contraloria-container">
                            <div class="material-contraloria-row card mb-3 p-3" data-index="0">
                                <div class="row align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Tipo de Material</label>
                                        <select class="form-select" name="material_contraloria[0][tipo]" required>
                                            <option value="">Seleccionar tipo</option>
                                            <option value="tríptico">Tríptico</option>
                                            <option value="video">Video</option>
                                            <option value="infografía">Infografía</option>
                                            <option value="cartel">Cartel</option>
                                            <option value="espectacular">Espectacular</option>
                                            <option value="folleto">Folleto</option>
                                            <option value="manual">Manual</option>
                                            <option value="guía">Guía</option>
                                            <option value="manta">Manta</option>
                                            <option value="perifoneo">Perifoneo</option>
                                            <option value="periodicomural">Periódico Mural</option>
                                            <option value="pintadebarda">Pinta de barda</option>
                                            <option value="radio">Programa de radio</option>
                                            <option value="anunciotv">Anuncio de Televisión</option>
                                            <option value="cuadernillo">Cuadernillo</option>
                                            <option value="plataformadigital">Contenido en plataformas digitales
                                            </option>
                                            <option value="volantes">Volantes</option>
                                            <option value="otro">Otro</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fw-bold">Cantidad</label>
                                        <input type="number" class="form-control"
                                            name="material_contraloria[0][cantidad]" min="1" value="1" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Archivo</label>
                                        <input type="file" class="form-control" name="material_contraloria[0][archivo]"
                                            accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" required>
                                        <small class="text-muted">PDF, Word, Excel, JPG, PNG (máx. 5MB)</small>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button"
                                            class="btn btn-danger btn-sm remove-material-contraloria mt-4">
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="button" id="add-material-contraloria" class="btn btn-secondary btn-sm mb-3">
                            <i class="fas fa-plus"></i> Agregar Material
                        </button>

                        <hr class="my-4">

                        <div class="d-flex justify-content-between align-items-center mt-4 flex-wrap gap-2">
                            <div>
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-check-circle me-2"></i> Validar Comité
                                </button>
                                <a href="{{ route('comites.show', $comite) }}" class="btn btn-secondary btn-lg">
                                    <i class="fas fa-times me-2"></i> Cancelar
                                </a>
                            </div>
                            <div>
                                <button type="button" class="btn btn-danger btn-lg" data-bs-toggle="modal"
                                    data-bs-target="#modalNoValidar">
                                    <i class="fas fa-times-circle me-2"></i> No se Valida
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal No Validar -->
<div class="modal fade" id="modalNoValidar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('comites.no-validar', $comite) }}" method="POST" id="form-no-validar">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i> No Validar Comité
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        Está a punto de registrar que este comité <strong>NO fue validado</strong>.
                        Explique detalladamente las observaciones encontradas.
                    </div>
                    <div class="mb-3">
                        <label for="observaciones" class="form-label fw-bold">
                            Observaciones <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="observaciones" name="observaciones" rows="6" required
                            minlength="10" maxlength="2000"
                            placeholder="Explique por qué el comité no cumple con los requisitos para ser validado..."></textarea>
                        <small class="text-muted">Mínimo 10 caracteres. Sea específico sobre las deficiencias
                            encontradas.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times-circle me-2"></i> Confirmar No Validación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
    let materialContraloriaCount = 1;

    document.getElementById('add-material-contraloria').addEventListener('click', function () {
        const container = document.getElementById('materiales-contraloria-container');
        const newRow = document.createElement('div');
        newRow.className = 'material-contraloria-row card mb-3 p-3';
        newRow.setAttribute('data-index', materialContraloriaCount);
        newRow.innerHTML = `
            <div class="row align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tipo de Material</label>
                    <select class="form-select" name="material_contraloria[${materialContraloriaCount}][tipo]" required>
                        <option value="">Seleccionar tipo</option>
                        <option value="tríptico">Tríptico</option>
                        <option value="video">Video</option>
                        <option value="infografía">Infografía</option>
                        <option value="cartel">Cartel</option>
                        <option value="espectacular">Espectacular</option>
                        <option value="folleto">Folleto</option>
                        <option value="manual">Manual</option>
                        <option value="guía">Guía</option>
                        <option value="manta">Manta</option>
                        <option value="perifoneo">Perifoneo</option>
                        <option value="periodicomural">Periódico Mural</option>
                        <option value="pintadebarda">Pinta de barda</option>
                        <option value="radio">Programa de radio</option>
                        <option value="anunciotv">Anuncio de Televisión</option>
                        <option value="cuadernillo">Cuadernillo</option>
                        <option value="plataformadigital">Contenido en plataformas digitales</option>
                        <option value="volantes">Volantes</option>
                        <option value="otro">Otro</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Cantidad</label>
                    <input type="number" class="form-control"
                           name="material_contraloria[${materialContraloriaCount}][cantidad]"
                           min="1" value="1" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Archivo</label>
                    <input type="file" class="form-control"
                           name="material_contraloria[${materialContraloriaCount}][archivo]"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" required>
                    <small class="text-muted">PDF, Word, Excel, JPG, PNG (máx. 5MB)</small>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger btn-sm remove-material-contraloria mt-4">
                        Eliminar
                    </button>
                </div>
            </div>
        `;
        container.appendChild(newRow);
        materialContraloriaCount++;
    });

    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.remove-material-contraloria');
        if (btn) {
            const row = btn.closest('.material-contraloria-row');
            const rows = document.querySelectorAll('.material-contraloria-row');
            if (rows.length > 1) {
                row.remove();
            } else {
                alert('Debe haber al menos un material de contraloría registrado.');
            }
        }
    });
});
</script>
@endsection