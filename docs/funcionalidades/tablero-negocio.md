# Tablero del negocio (/admin/negocio) — Fase 1 (2026-12-15)

## Qué resuelve
«Mi día» dice qué hacer hoy; **Negocio** dice cómo va Home del Valle y dónde mover. Solo admins (muestra dinero).

## Piezas
- `App\Support\TableroNegocio` (fuente única por bloque, reusando las piezas de cada pantalla de detalle):
  - `dinero()`: cobrado en el año (Commission HDV pagadas, misma regla que Comisiones), por cobrar, **en camino ponderado**
    (ventas activas × `PROB_VENTA` por etapa, rentas en proceso × `PROB_RENTA`; comisión = capturada o 5 % / un mes de renta),
    meta anual (`site_settings.meta_comision_anual`), avance y **ritmo** (cobrado − meta × día del año), gastos del mes,
    ventas cerradas sin comisión.
  - `predios()`: embudo de `PredioProspecto` (con carta → respondieron → interesados → visita → captados) y últimos que respondieron.
  - `inventario()`: disponibles, >60 días (`PropiedadLista::dias`), arriba del mercado (`PropiedadLista::mercado`), sin visitas 14 días.
  - `demanda()`: leads 30 días (sin repetidos), % contactados, **mediana de primera respuesta** (`contacted_at − created_at`),
    por contactar (`LeadResumen::aplicarBandeja`), embudo 90 días (`EmbudoCanales::calcular`) y el paso donde más se pierde.
- `TableroNegocioController` (`admin.negocio`, `admin.negocio.meta`), vista `admin/negocio/index` (estilos en línea),
  menú «Negocio» debajo de «Hoy» solo para admins.

## INVARIANTES
- Ninguna cifra se calcula distinto a su pantalla de detalle: si cambias una regla (comisión cobrada, bandeja, semáforo de
  precio, embudo), cámbiala en su pieza, no aquí.
- Cada cifra abre su lista (drill-down) o liga a la pantalla que la forma.
- `PROB_*`: crecen hacia el cierre; lo firmado/cerrado nunca está «en camino» (test).

## Pendientes (Fases 2 y 3)
- Foto diaria (`negocio:snapshot`) para comparar contra el mes anterior / año anterior y sparklines.
- Probabilidades por etapa medidas con el historial propio; pronóstico del trimestre con rango.
- Bloques Rentas (renovaciones, administración), Velocidad (días por etapa), Equipo (por asesor), Marca (blog, redes, reseñas).
- «3 cosas que mover esta semana» (IA leyendo solo estos números), reporte del lunes por correo/push y versión /m.

Prueba: `php artisan test --filter=TableroNegocioTest`.
