{{-- Aviso del certificado digital al abrir caja (14 días antes o vencido). --}}
@php $certAlerta = session('certificado_alerta'); @endphp
@if($certAlerta)
<div class="modal fade" id="certificadoVencimientoModal" tabindex="-1" role="dialog" aria-labelledby="certificadoVencimientoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header {{ $certAlerta['estado'] === 'VENCIDO' ? 'bg-danger' : 'bg-warning' }}">
                <h5 class="modal-title" id="certificadoVencimientoModalLabel">
                    <i class="fas fa-certificate"></i>
                    {{ $certAlerta['estado'] === 'VENCIDO' ? 'Certificado electrónico vencido' : 'Certificado electrónico por vencer' }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                @php $certVence = \Carbon\Carbon::parse($certAlerta['vence'])->format('d/m/Y'); @endphp
                @if($certAlerta['estado'] === 'VENCIDO')
                <p class="mb-2">
                    El certificado digital de la empresa <strong>venció el {{ $certVence }}</strong>
                    (hace {{ abs($certAlerta['dias']) }} {{ abs($certAlerta['dias']) === 1 ? 'día' : 'días' }}).
                </p>
                <p class="mb-0 text-muted">
                    SUNAT rechazará los comprobantes electrónicos hasta que se suba un certificado vigente.
                </p>
                @else
                <p class="mb-2">
                    El certificado digital de la empresa <strong>vence el {{ $certVence }}</strong>
                    ({{ $certAlerta['dias'] === 0 ? 'vence hoy' : 'faltan ' . $certAlerta['dias'] . ' ' . ($certAlerta['dias'] === 1 ? 'día' : 'días') }}).
                </p>
                <p class="mb-0 text-muted">
                    Renuévelo antes de la fecha para no interrumpir la facturación electrónica.
                </p>
                @endif
            </div>
            <div class="modal-footer">
                @if(auth()->check() && auth()->user()->isAdmin())
                <a href="{{ route('companies.edit', \App\Models\Company::mainCompanyId()) }}" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Actualizar certificado
                </a>
                @else
                <span class="text-muted small mr-auto">Solicite al administrador la renovación del certificado.</span>
                @endif
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>
<script>
    // Se muestra automáticamente tras aperturar la caja.
    $(document).ready(function () {
        $('#certificadoVencimientoModal').modal('show');
    });
</script>
@endif