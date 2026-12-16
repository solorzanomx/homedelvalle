# Presentación Inicial: solo datos reales (2026-12-15)

## Qué resuelve
Alejandro: «datos reales necesitamos». La Presentación Inicial (documento que recibe el propietario) traía cifras escritas a
mano sin fuente: 35 % menos oferta, +8.5 % anual, +15 % compradores, rentas +11 % y vacancia ~4 %, predios +22 %, «30+
desarrolladores», cap rate 6–8 %, «40+ inversionistas», «95 % nos recomiendan», «menos de 20 activos», rangos genéricos por
m² de toda BJ y tres testimonios de respaldo inventados («42 días», «18 días», «4 ofertas en 3 semanas»).

## Regla
Toda cifra sale del **Observatorio publicado** o del **CRM**, y dice su fuente. Si no hay dato, la frase va **sin número**.

| Dónde | Antes | Ahora (fuente) |
|---|---|---|
| Hoja 2, precio por m² | rangos escritos a mano / «BJ $45k–$90k» | `PresentacionDatos::renglonesZona` = datos publicados de su zona por antigüedad, con «N anuncios · mes» |
| Hoja 2, tendencias | +8.5 %, −35 %, +11 %, +22 %… | se quitaron; si hay Opinión de Valor: «Tu inmueble en su colonia» (`OpinionValorReporte::posicion`) |
| Hoja 2, constructora | rangos H5/H6 inventados | predios analizados (`PredioProspecto::count`) y constructoras en cartera (`DeveloperCompany::count`) |
| Hoja 2, comercial | cap rate, inversionistas, plusvalía | texto sin cifras: el rendimiento se calcula con números del inmueble en la visita |
| Hoja 3, cifras | <20 activos, 95 % | 30+ años (oficial), inmuebles en promoción hoy (CRM), días = **objetivo** de proceso, $0 anticipos (política) |
| Hoja 3, testimonio | 3 inventados | solo uno real publicado (Contenido → Testimonios); si no hay, ninguno |
| Tabla comparativa | «Máximo 20», «Dirección General», «Área jurídica interna» | pocos inmuebles (N en promoción hoy), broker titular atiende, contratos revisados en cada paso |
| «Valuación profesional» | — | «Opinión de valor» |

## Mapa de archivos
`app/Support/PresentacionDatos.php`, `resources/views/pdf/presentations/_layout.blade.php` (hojas 2 y 3),
`venta_comercial|renta_residencial|venta_constructor|general.blade.php`, `PresentationGeneratorService::valorVenta`.

## INVARIANTES
- Ninguna cifra escrita a mano en `pdf/presentations/*`: `PresentacionDatosRealesTest` lista las frases prohibidas.
- Los días (45–60 venta, 15–30 renta) se presentan como **objetivo**, nunca como promedio logrado.
- Antigüedad con la regla del Observatorio (`PrecioMercado::categoria`: 0–5 / 6–20 / +20).

## Pendientes
- Si Alejandro quiere más cifras propias (ventas cerradas, días reales de venta), salen de `Operation` cuando haya suficientes.
