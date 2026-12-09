# Piloto automático de redes (2026-12-08)

Alejandro: «me cuesta mucho decidir el tema, hacer copy, imagen… necesito algo que lo haga por mí, que aprenda, se autogestione y vaya posteando lo que más funcione». Se decidió el **nivel 2: silencio = aprobado**, 2 posts al día (13:00 y 19:00) y aviso al celular un día antes.

## Cómo funciona (`App\Support\RedesPiloto`)
1. **`social:piloto` corre a diario a las 10:00**, después de `social:metricas` (08:15). Arma los posts de **mañana** en los horarios libres (`HORARIOS`: 1, 2 o 3 al día). Si ya hay un post a menos de 90 min de un horario, ese horario no se toca.
2. **Pilar (tema)** con `elegir()`, sobre el promedio de puntaje por pilar:
   - 80 % el mejor;
   - 20 % uno al azar (`EXPLORAR`);
   - un pilar nunca probado va primero.

   Si el pilar elegido no tiene candidato, sigue con los demás. No repite pilar el mismo día si hay alternativa.

   Pilares y candidatos (`candidato()`):
   - `blog`: artículo publicado (hace 2 h a 60 días) sin post de redes.
   - `propiedad`: disponible, con fotos, sin post en 21 días (destacadas primero).
   - `prueba_social`: reservada, vendida o rentada en los últimos 30 días y sin su post de prueba social. Le habla al dueño, sin precio.
   - `reciclaje`: el mejor post de hace más de 60 días, no reciclado en 60 días (`reciclado_de`). Si es una propiedad, tiene que seguir disponible.
3. **Diseño:** `fb-foto` o `fb-split-dark`, con la misma regla de aprender y explorar.
4. **Lo arma completo:**
   - foto de origen y carrusel (propiedad o reciclaje);
   - texto de Claude con los **3 mejores textos** publicados como ejemplo de estilo (`ejemplos()` → `GenerateFacebookPostAction` con `$ejemplos`);
   - en propiedades, el título de la imagen con los datos reales;
   - la imagen generada.
5. **Lo programa** (`status = scheduled`, `piloto = true`, `pilar`) y **avisa**: campanita y push «redes» (`AvisosPush::TIPOS`) con la lista. Si no quitas ninguno, se publica.
6. **Aprende:** `puntaje()` = leads ×50 + clics ×2 + interacciones + alcance ×0.02. `aprendizaje()` promedia por pilar, diseño y hora, suavizado hacia el promedio general como si hubiera 3 posts promedio.
7. **Reporte semanal:** los lunes a las 09:00 (`social:piloto --reporte`): publicados, leads, mejor post y qué está ganando.

## Seguridad
- Antes de publicar (`RedesPublicador::publicarProgramados`), un post que anuncia una propiedad como disponible (pilar `propiedad` o `reciclaje`) **no sale** si ya no está disponible. Tampoco sale nada de una propiedad archivada. Queda en borrador con el motivo.
- Con el piloto prendido, `social:preparar-desde-blog` no corre: el piloto decide qué artículo sale y cuándo.
- Interruptor y posts al día en Posts Facebook: tarjeta «🤖 Piloto automático» (`piloto`) y «Armar los de mañana ahora» (`pilotoPlanear`).

## INVARIANTES
- Nunca dos posts del piloto en el mismo horario, ni dos con el mismo origen el mismo día.
- El piloto solo publica en redes con las mismas reglas de `RedesPublicador`: estado real y sin duplicar.
- Nunca anuncia como disponible una propiedad que ya no lo está.

Tests: `RedesPublicarTest` (elegir, planear y avisar, propiedad vendida).

## Pendiente
- Pilar «dato del Observatorio» (cierre mensual por colonia) y pilar de calendario (predial, Mes del Testamento, Jornada Notarial).
- Reels: video con las fotos del carrusel, texto y música.
