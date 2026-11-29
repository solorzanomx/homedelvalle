# Vender Fase 2: Compradores con búsqueda propia e inmuebles que le cuadran (2026-11-30)

**Qué resuelve:**
- "Vender → 3. Compradores" estaba vacío: al convertir un lead de compra no nacía nada (solo la búsqueda del inquilino).
- No había forma de ver qué inmuebles tuyos le sirven a un comprador.
- En "En venta" no se podía cerrar una operación con motivo; solo en Captar.

## Qué hay ahora
- **Al convertir un lead comprador nace su búsqueda.** `LeadConversionService::asegurarBusquedaComprador`: Operation `comprador`, etapa `contacto`. Monto = presupuesto declarado o, si no hay, el precio del inmueble que consultó (nota "Presupuesto estimado"). No duplica; no aplica a inquilinos.
- **Backfill** `php artisan compradores:crear-busquedas --dry-run`: clientes con lead de compra de los últimos 18 meses sin búsqueda (nunca revive una cerrada).
- **Inmuebles que le cuadran.** `InteresadosService::inmueblesPara(Client)` usa la MISMA regla que "Enviar a interesados" (`evaluar`) pero al revés. Sobre inmuebles en venta `available` que no son suyos.
  - Rango, en este orden: su presupuesto → el monto de su búsqueda activa (±20%) → el inmueble que consultó en sus leads (±20%, estimado).
  - Marca los que ya se le enviaron.
  - `perfilCliente`/`apoyoClientes` también alimentan a `candidatos()`, así que los dos sentidos dan el mismo resultado.
- **Ficha del comprador** (`operations/show`, `#inmuebles`): "Busca: …" + lista con botones **WhatsApp** / **Correo** → `interesados.enviar-uno`. Crea el envío con un solo destinatario: permisos, sin repetir, liga personal, clic = tarea.
- **Tablero Compradores:** cada tarjeta muestra "Busca: rango" y "N inmuebles le cuadran".
- **Franja de temperatura:** en las tarjetas ya se pinta para clientes (caliente/tibio/frio ↔ hot/warm/cold).
- **Cerrar con motivo:**
  - en la ficha ("Cerrar…") para venta y comprador;
  - en el tablero, "¿Seguir o cerrar?" a los 30+ días en la etapa;
  - motivos propios del comprador en `OperationController::MOTIVOS_CIERRE_COMPRADOR`;
  - nunca borra.

## INVARIANTES
- Una sola regla de cruce (`InteresadosService::evaluar`) para inmueble → personas y persona → inmuebles.
- El envío desde la ficha del comprador pasa por `InteresadosService::enviar` (vuelve a validar al candidato en el servidor).
- Cerrar ≠ borrar.

## Probar
`php artisan test --filter=EnviarAInteresadosTest`

## Pendiente
- Fase 3: etapas reales de la venta y "Para vender te falta".
- Recámaras en el cruce (se guardan con la cartera con permiso; los portales casi nunca las traen).
