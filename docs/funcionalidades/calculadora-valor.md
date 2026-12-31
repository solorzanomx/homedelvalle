# Calculadora pública "¿Cuánto vale tu inmueble?"

> 2026-12-03. Léelo antes de tocar `Livewire\Forms\ValorInmueble`, `App\Support\EstimadorValor` o `/cuanto-vale-mi-inmueble`.

## Qué resuelve
Captar propietarios con una herramienta de valor **sin regalar la valuación** (preocupación de Alejandro: "cotizan y
se van"). Diseño en tres niveles:
1. **Gratis, sin datos:** cómo se publican los inmuebles de su tipo y antigüedad en su colonia ($/m², rango p25–p75 de
   la zona llevado a su colonia con el factor medido). Es dato del Observatorio, no su valuación.
2. **Con nombre + WhatsApp (+ correo opcional) + intención:** un **rango amplio ±10%** de su inmueble con el mismo motor
   de la Opinión de Valor (comparables homologados de su colonia/antigüedad; si no hay 6, el dato oficial de su zona
   −6% de negociación). Redondeado a 50 mil.
3. **Nunca en pantalla:** valor exacto, comparables, tres precios, neto en mano → **Opinión de Valor completa** (llamada
   o visita); botón de WhatsApp con folio "Quiero mi Opinión de Valor completa".

## Lead
`FormSubmission` `lead_tag = LEAD_CALCULADORA_VALOR`, `form_type` vendedor (o propietario_renta si eligió "rentarlo"),
`payload.origen = calculadora_valor` con tipo, colonia, m², antigüedad, recámaras, baños, cajones, intención y
`rango_visto`. Temperatura: pronto = hot, solo saber = cold, resto warm. Aviso de privacidad (`LegalAcceptance`),
automatizaciones si dejó correo, honeypot + `SpamProtectionService`, candado por WhatsApp, 20 consultas/hora por IP.
`LeadSituacion::calculadoraValor` le dice a la IA que ya vio su rango (no repetirlo) y qué ofrecer según intención.

## Mapa
| Qué | Dónde |
|---|---|
| Página | `resources/views/public/cuanto-vale-mi-inmueble.blade.php`, ruta `landing.calculadora-valor` |
| Componente | `app/Livewire/Forms/ValorInmueble.php`, `resources/views/livewire/forms/valor-inmueble.blade.php` |
| Cálculo | `app/Support/EstimadorValor.php` (`referencia`, `estimar`) sobre `PrecioMercado` |
| Ligas | CTA en /precios (portada) y en cada zona; sitemap |
| Test | `tests/Unit/CalculadoraValorTest.php` |

## INVARIANTES
- Nunca mostrar el valor exacto ni comparables en la calculadora: eso es la Opinión de Valor completa.
- Nunca nombrar portales (test `ObservatorioPublicoTest`).
- Usa el mismo motor que la Opinión de Valor: si cambia la valuación, la calculadora cambia igual.


## 2026-12-03: casa en condominio
Tercer tipo (`EstimadorValor::TIPOS['condo_house']`): referencia = dato de casas solas × `PrecioMercado::factorCondominio()`; rango con comparables de casas en condominio (o casas solas × factor). Sin factor medido no se da rango (el lead llega igual y un asesor lo revisa).

## Límite de visitas contra copia de precios (2026-12-31)
Cloudflare mostró a alguien recorriendo `?colonia=N` para copiar los precios por m² (desde Rusia, cambiando de navegador).
`throttle:precios-publicos` en `/precios/*` y `/cuanto-vale-mi-inmueble`: **30 por minuto y 300 por hora por IP**;
buscadores e IAs sin límite (`App\Support\Rastreadores`: Googlebot, Bingbot, GPTBot, ClaudeBot, Perplexity, vista
previa de WhatsApp/Facebook). La referencia $/m² de la calculadora ya tenía 20 por hora (`ValorInmueble::POR_HORA`).
La IP es la del visitante (Cloudflare con `trustProxies`). Test: `tests/Feature/PreciosLimiteTest.php`.
