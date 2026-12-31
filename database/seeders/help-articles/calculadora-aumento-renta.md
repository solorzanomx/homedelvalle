# Calculadora de aumento de renta: qué hacer cuando INEGI publica la inflación

En el blog, los artículos de aumento de renta y de la Ley de Rentas Justas tienen la calculadora **«Calcula tu aumento de renta 2027»**. El dueño escribe su renta y el mes en que cumple su contrato, ve hasta cuánto puede subirla y deja su WhatsApp para que le avisemos el monto exacto.

## Por qué funciona
En la CDMX la renta solo sube una vez al año y nunca más que la inflación del año anterior. El número que manda para 2027 es la inflación de diciembre de 2026, que INEGI publica a principios de enero. Mientras tanto, la calculadora usa la última publicada y dice que es un **estimado**.

## Los leads
Entran a Leads como **dueño que renta** («propietario renta»), con su renta actual, el mes de aniversario y la renta máxima que vio. Son dueños con un departamento rentado: buenos prospectos para el contrato nuevo de Rentas Justas, el registro digital o la administración.

## Cuando INEGI publique la inflación de diciembre
1. Revisa el dato en el sitio de INEGI (INPC, inflación anual de diciembre).
2. En el servidor, primero prueba: `php artisan rentas:inflacion 4.21 "diciembre de 2026" --oficial --dry-run` (con el porcentaje real). Te lista a quién se le avisaría y su monto.
3. Si está bien, córrelo sin `--dry-run`. La calculadora pasa a decir «oficial» y te quedan **tareas para hoy**, una por lead, con el **WhatsApp listo** y su monto exacto.
4. Manda cada WhatsApp desde la tarea. No se manda nada solo.

Para ver qué porcentaje usa hoy: `php artisan rentas:inflacion`.
