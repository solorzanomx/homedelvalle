# 🧮 Calculadora de aumento de renta 2027 + ofertas propias en herencias (2026-12-31)

## Qué resuelve
- **Rentas:** «Aumento de renta 2027 en CDMX: cuánto subir y cómo avisar» jaló 291 vistas en una semana (los demás de
  renta < 100) y cerraba con «déjanos tus datos para administrar» + un anuncio de «Analiza tu predio». Quien lo lee
  quiere un número que todavía no existe: el tope legal es la inflación de diciembre (INEGI la publica en enero).
- **Herencias:** 4 artículos con mucha lectura y 0 leads (GA4 3–30 dic).

## Cómo funciona
- **Tope legal** (CC CDMX art. 2448-D, reforma de agosto de 2024, constitucional según la SCJN): la renta sube una vez
  al año y nunca más que la inflación del año anterior. Renta máxima = renta × (1 + inflación).
- **`Blog\AumentoRenta`** (Livewire), en `AumentoRenta::SLUGS` (aumento de renta + Rentas Justas para dueños), en el
  lugar de la herramienta (≈30 % del artículo), sin el banner de predio. Renta actual + mes de aniversario → cálculo en
  vivo con la ÚLTIMA inflación anual de INEGI (`site_settings.inflacion_*`); mientras no sea la oficial de diciembre,
  dice «estimado» y que diciembre viene más alto. WhatsApp (+ nombre opcional) → lead `propietario_renta`,
  `payload.origen = calculadora_aumento_renta` con renta, mes, inflación usada y renta máxima.
- **`php artisan rentas:inflacion {pct} "{periodo}" [--oficial] [--dry-run]`**: actualiza la inflación. Con `--oficial`
  deja **una tarea por lead** (hoy, prioridad alta, al responsable del lead o al de leads del sitio) con el WhatsApp listo
  y su monto exacto; una vez por periodo (`payload.aviso_inflacion_periodo`). **Nada se manda solo.**
- Arranque: noviembre de 2026 = **3.88 %** (INEGI, publicado en diciembre; la 1.ª quincena de diciembre fue 4.68 %).
- **Herencias:** «Mi familiar murió sin testamento» con la calculadora de sucesión (`show_succession_calculator`,
  migración); usufructo, hermano que no quiere vender y vender sin escrituras con **oferta propia**
  (`CtaCapture::OFERTAS`: título, texto, botón y mensaje de WhatsApp por slug; `payload.oferta`).

## Mapa de archivos
- `app/Livewire/Blog/AumentoRenta.php`, `resources/views/livewire/blog/aumento-renta.blade.php`
- `app/Console/Commands/RentasInflacion.php`
- `app/Livewire/Blog/CtaCapture.php` (`OFERTAS`), `resources/views/blog/show.blade.php` (`$aumentoRenta`)
- Migración `2026_12_31_130000_inflacion_y_ofertas_blog`; tests en `tests/Feature/BlogCtaClustersTest.php`.

## INVARIANTES
- La inflación sale de INEGI y la captura una persona; la calculadora nunca inventa ni proyecta un porcentaje, y sin la
  oficial siempre dice «estimado».
- El aviso a los leads es una tarea con el WhatsApp listo: nunca un envío automático.
- El formato de aviso de aumento por escrito NO se manda hasta que Ana Laura lo valide (pendiente).

## Pendientes
- **Principios de enero:** cuando INEGI publique la inflación de diciembre de 2026, correr
  `php artisan rentas:inflacion <pct> "diciembre de 2026" --oficial` (primero con `--dry-run`).
- Formato de aviso de aumento con los datos del lead (validación de Ana Laura).
