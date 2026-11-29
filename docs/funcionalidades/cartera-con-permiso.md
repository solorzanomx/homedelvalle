# Cartera con permiso: "¿Te aviso de opciones parecidas?" (2026-11-30)

**Qué resuelve:** convertir a los leads que buscan comprar o rentar en una cartera **que pidió recibir opciones**. El permiso queda registrado por canal, junto con lo que buscan (operación, tipo, rango, recámaras, colonias). La "apertura" del correo no sirve para verificar (Apple Mail abre todo solo); el botón sí.

## Flujo
1. **Automático** (`cartera:invitar --max=30`, diario 10:30, `routes/console.php`):
   - Leads de compra/renta contactados hace 1+ día, de los últimos 60 días.
   - Con correo real (no `@sin-correo`), sin invitación en 180 días y sin baja/rebote/optin previo.
   - No van dueños, b2b, posibles brokers ni perdidos por no_interesa/número equivocado/fuera de zona/referido.
   - Pasa por `EmailService` (modo prueba).
2. **Manual** desde la ficha del lead (tarjeta "¿Le avisamos de opciones parecidas?"):
   - **Invitar por WhatsApp:** abre wa.me con la liga.
   - **Por correo:** manda el correo.
   - Una invitación vigente por lead.
3. **Página pública `/cartera/{token}`:** formulario prellenado con lo que ya sabemos.
   - **Sí, avísame:** `ContactConsent` `optin` por canal elegido + preferencias.
     - Con cliente: `budget_min/max`, `property_type`, `zone_of_interest`.
     - Con lead: lo mismo, más `payload.cartera` y `payload.busca_zonas`.
   - **No, gracias:** `optout` de los dos canales.
4. **En "Enviar a interesados" y "Inmuebles que le cuadran":** quien dio `optin` suma puntos y lleva la etiqueta "Pidió que le avisemos".

## Mapa de archivos
- `app/Services/CarteraService.php`: `pendientesAutomaticos`, `puedeInvitar`, `invitar`, `mensajeWhatsApp`, `prellenado`, `confirmar`, `declinar`, `responsable`.
- `app/Models/CarteraInvitacion.php` (tabla `cartera_invitaciones`, migración `2026_11_30_130000`).
- `app/Http/Controllers/CarteraController.php`: `show`/`guardar` (públicas) e `invitar` (`admin.form-submissions.cartera`).
- `app/Console/Commands/InvitarCartera.php`.
- Vistas: `cartera/show.blade.php`, `emails/cartera-invitacion.blade.php`; tarjeta en `admin/form-submissions/show.blade.php`.
- `InteresadosService::evaluar`: `optin` → +2 y la etiqueta.

## INVARIANTES
- **Solo un POST da permiso o baja** (los antivirus de correo abren las ligas solos). El GET solo muestra.
- El correo sale únicamente por `EmailService::send` (modo prueba).
- Nunca se reinvita en 180 días ni a quien ya decidió (optin/optout/bounced).
- Las preferencias no borran lo que ya había: un campo vacío no pisa.
- `interactions.user_id` es obligatorio: en lo público se usa quien invitó, el responsable del lead o un admin.

## Probar
`php artisan test --filter=EnviarAInteresadosTest` (`test_cartera_con_permiso`). A mano: ficha de un lead comprador → Invitar por WhatsApp → abrir la liga → Sí, avísame.

## Pendiente
- Las recámaras se guardan (`payload.cartera.recamaras` / `data`) pero todavía no filtran el cruce.
- Invitar desde la ficha del cliente (hoy solo desde el lead; el cliente convertido hereda la invitación de su lead).
