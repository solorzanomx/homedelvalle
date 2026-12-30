<?php

namespace App\Models;

use App\Observers\DocumentObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

#[ObservedBy(DocumentObserver::class)]
class Document extends Model
{
    protected $fillable = ['rental_process_id', 'operation_id', 'client_id', 'property_id', 'captacion_id', 'valuation_id', 'uploaded_by', 'category', 'label', 'file_path', 'file_name', 'mime_type', 'file_size', 'status', 'is_captacion_required', 'captacion_status', 'rejection_reason', 'verified_at', 'verified_by', 'ai_extracted_data', 'ai_verification_status', 'ai_verification_notes', 'quality_status', 'quality_notes', 'rejected_at', 'rejection_notified_at', 'rejection_notified_via', 'rejection_reminders_sent', 'rejection_reminded_at',];

    const AI_VERIFICATION_STATUSES = [
        'match'      => 'Coincide',
        'mismatch'   => 'No coincide',
        'expired'    => 'Vencida',
        'unreadable' => 'No se pudo leer',
        'error'      => 'Error al verificar',
    ];
    const CATEGORIES = [
        'commission_contract' => 'Contrato de Comision',
        'escritura' => 'Escritura',
        'predial' => 'Predial',
        'owner_id' => 'INE Propietario',
        'tenant_id' => 'INE Arrendatario',
        'identificacion' => 'Identificación Oficial',
        'curp' => 'CURP',
        'comprobante_domicilio' => 'Comprobante de Domicilio',
        'acta_matrimonio' => 'Acta de Matrimonio',
        'testamento' => 'Testamento',
        'declaratoria_herederos' => 'Declaratoria de Herederos',
        'planos' => 'Planos del Inmueble',
        'reglamento_condominio' => 'Reglamento de Condominio',
        'proof_of_income' => 'Comprobante de Ingresos',
        'credit_report' => 'Reporte Crediticio',
        'references' => 'Referencias',
        'rental_contract' => 'Contrato de Arrendamiento',
        'poliza_contract' => 'Poliza Juridica',
        'other' => 'Otro',
        'ficha_seduvi' => 'Ficha de Uso de Suelo SEDUVI (divulgación)',
        'presentation_pdf'    => 'Presentación Inicial PDF',
        'opinion_valor'       => 'Opinión de Valor PDF',
        'propuesta_servicios' => 'Propuesta de Servicios PDF',
        'oferta_compra'       => 'Carta Oferta de Compra',
        'recibo_apartado'     => 'Recibo de Apartado',
        'recibo_investigacion' => 'Recibo de Cuota de Investigación',
        'contrato_exclusiva'  => 'Acuerdo de Representación',
        'contrato_exclusiva_renta' => 'Acuerdo de Representación (Renta)',
        'contrato_compraventa' => 'Contrato de Compraventa',
        'acta_entrega' => 'Acta de Entrega',
        'recibo_pago_parcial' => 'Recibo de Pago Parcial',
        'inventario_entrega' => 'Inventario de Entrega',
        'recibo_comision' => 'Recibo de Comisión',
        'adendum_comision' => 'Adéndum de Comisión Mercantil',
        // Persona moral (empresa) — arrendatario/propietario que es una empresa, no una
        // persona física (2026-10-29, ver docs/funcionalidades/clientes-persona-moral.md)
        'acta_constitutiva' => 'Acta Constitutiva',
        'poder_representante_legal' => 'Poder Notarial del Representante Legal',
        'constancia_situacion_fiscal_empresa' => 'Constancia de Situación Fiscal (Empresa)',
        'comprobante_domicilio_fiscal' => 'Comprobante de Domicilio Fiscal (Empresa)',
        // Expediente del cliente
        'ine_frente'            => 'INE — Frente',
        'ine_reverso'           => 'INE — Reverso',
        // Frente y vuelta en UN archivo (2026-11-29): cuenta como identificación completa. La lectura con IA
        // reacomoda aquí lo que suben como "Frente" con las dos caras (IdDocumentAIVerificationService).
        'recibo_pago_renta'     => 'Recibo de pago (renta)',
        'comprobante_pago_renta' => 'Comprobante de pago (renta)',   // transferencia/depósito de un cobro de la entrega (2026-12-30)
        'inventario_fotografico' => 'Inventario fotográfico de entrega',
        'ine_ambas'             => 'INE — Frente y vuelta (un archivo)',
        'aval_ine_ambas'        => 'INE Aval — Frente y vuelta (un archivo)',
        'pasaporte'             => 'Pasaporte',
        'libertad_gravamen'     => 'Certificado de Libertad de Gravamen',
        'agua'                  => 'Boleta de Agua',
        'luz'                   => 'Recibo de Luz (CFE)',
        'gas'                   => 'Recibo de Gas',
        'acta_nacimiento'       => 'Acta de Nacimiento',
        'estado_cuenta'         => 'Estado de Cuenta Bancario',
        'carta_preautorizacion' => 'Carta de Preautorización (Crédito)',
        'cfdi_honorarios'       => 'CFDI de Honorarios',
        'nomina'                => 'Recibo de Nómina',
        'verificacion_ine'      => 'Verificación de INE (Lista Nominal)',
        'aval_verificacion_ine' => 'Verificación de INE del Aval (Lista Nominal)',
        // Aval
        'aval_ine_frente'       => 'INE Aval — Frente',
        'aval_ine_reverso'      => 'INE Aval — Reverso',
        'aval_comprobante_domicilio' => 'Comprobante de Domicilio (Aval)',
        'aval_escritura'        => 'Escritura del Inmueble (Aval)',
        'aval_predial'          => 'Predial del Inmueble (Aval)',
        'aval_libertad_gravamen'=> 'Libertad de Gravamen (Aval)',
        'aval_acta_matrimonio'  => 'Acta de Matrimonio (Aval)',
        'aval_id_conyuge'       => 'Identificación Oficial del Cónyuge (Aval)',
        // Pagarés
        'pagare'                => 'Pagaré',
        // Cuota de investigación (requisito general, no depende de la garantía)
        'comprobante_pago_investigacion' => 'Comprobante de Pago de Investigación',
        // Apartado — el cliente sube su comprobante de depósito desde el
        // Portal (Paso 1); el asesor lo revisa y confirma desde el CRM.
        'comprobante_apartado' => 'Comprobante de Depósito de Apartado',
        // Expediente del Vendedor — checklist real de la notaría (2026-07-07),
        // ver App\Support\SellerDocumentChecklist
        'documento_migratorio'   => 'Documento Migratorio',
        'constancia_situacion_fiscal' => 'Constancia de Situación Fiscal',
        'acta_divorcio'          => 'Acta de Divorcio',
        'convenio_divorcio'      => 'Sentencia/Convenio de Divorcio',
        'adjudicacion_conyugal'  => 'Adjudicación del Inmueble (Sociedad Conyugal)',
        'cancelacion_hipoteca'   => 'Cancelación de Hipoteca / Liberación de Gravamen',
        'carta_finiquito'        => 'Carta Finiquito Bancaria',
        'carta_no_adeudo_mantenimiento' => 'Carta de No Adeudo de Mantenimiento',
        'certificado_no_adeudo_contribuciones' => 'Certificado de No Adeudo de Contribuciones',
        'avaluo_notarial'        => 'Avalúo Notarial/Fiscal',
        'calculo_impuestos_notariales' => 'Cálculo de Impuestos y Gastos Notariales',
    ];

    /**
     * Subconjunto de CATEGORIES que tiene sentido subir directamente desde el
     * perfil del cliente (identidad de la persona), sin que exista todavía
     * una Operation/Captación — a diferencia de documentos del inmueble
     * (escritura, predial) o de un trato específico, que sí dependen de uno.
     * 2026-11-18: antes solo se podía subir identificación/CURP/etc. dentro
     * de un trato ya creado — un cliente antiguo (ej. "quiero subir sus
     * documentos desde su perfil, es otro trato") no tenía dónde ponerlos
     * hasta que existiera una Operation/Captación nueva.
     */
    const PERSONAL_CATEGORIES = [
        'identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'curp',
        'comprobante_domicilio', 'acta_matrimonio', 'acta_nacimiento',
        'acta_divorcio', 'convenio_divorcio', 'constancia_situacion_fiscal',
        'estado_cuenta', 'documento_migratorio',
        'acta_constitutiva', 'poder_representante_legal',
        'constancia_situacion_fiscal_empresa', 'comprobante_domicilio_fiscal',
        'other',
    ];

    const STATUSES = [
        'pending' => 'Pendiente',
        'received' => 'Recibido',
        'verified' => 'Verificado',
        'rejected' => 'Rechazado',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'rejected_at' => 'datetime',
            'rejection_notified_at' => 'datetime',
            'rejection_reminded_at' => 'datetime',
            'ai_extracted_data' => 'array',
            'firmas' => 'array',          // ✍️ firma híbrida (FirmaDocumento, 2026-12-30)
            'firmado_at' => 'datetime',
        ];
    }

    public function events() { return $this->hasMany(DocumentEvent::class)->orderBy('created_at'); }
    public function rentalProcess() { return $this->belongsTo(RentalProcess::class); }
    public function operation() { return $this->belongsTo(Operation::class); }
    public function client() { return $this->belongsTo(Client::class); }
    public function property() { return $this->belongsTo(Property::class); }
    public function captacion() { return $this->belongsTo(Captacion::class); }
    public function valuation() { return $this->belongsTo(PropertyValuation::class, 'valuation_id'); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
    public function verifier() { return $this->belongsTo(User::class, 'verified_by'); }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getAiVerificationStatusLabelAttribute(): ?string
    {
        return $this->ai_verification_status ? (self::AI_VERIFICATION_STATUSES[$this->ai_verification_status] ?? $this->ai_verification_status) : null;
    }

    public function getFileSizeFormattedAttribute(): string
    {
        if (!$this->file_size) return '';
        if ($this->file_size < 1024) return $this->file_size . ' B';
        if ($this->file_size < 1048576) return round($this->file_size / 1024, 1) . ' KB';
        return round($this->file_size / 1048576, 1) . ' MB';
    }
}
