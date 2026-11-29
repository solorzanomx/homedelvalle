# Agentes de IA en Claude Sonnet 5.5

**Qué se hizo (2026-11-29):** los agentes que corrían en `claude-sonnet-4-6` pasaron a `claude-sonnet-5-5` (mejor calidad; $2/$10 por millón de tokens contra $3/$15). Se siguió la guía oficial de migración de Anthropic.

## Lo que cambia con Sonnet 5.5 y cómo se resolvió
| Cambio del modelo | Qué hace el CRM |
|---|---|
| Rechaza `temperature` con 400 | `AnthropicProvider::aceptaTemperatura()` ya no la manda a 5.x (se ignora el campo del panel) |
| Piensa por default (adaptive) y **el razonamiento cuenta en `max_tokens`** | Cada agente lleva su **`effort`** (columna nueva `ai_agent_configs.effort`, editable en Configuración → IA → "Razonamiento"); sin effort, Sonnet/Haiku 5.x usan `low`. Límites chicos ampliados |
| `thinking: disabled` y `tool_choice` forzado dan 400 | El CRM no los usa (verificado) |
| La respuesta puede empezar con un bloque `thinking` | `textoDe()` lee por tipo de bloque |
| Puede declinar (`stop_reason: refusal`) | Error claro + respaldo del servidor (`fallbacks: default`) |
| Respuesta cortada por `max_tokens` sin texto | **Nuevo:** error claro "sube Máx. tokens o baja Razonamiento" en vez de texto vacío |
| Tokenizador nuevo (~30 % más tokens que 4.6) | Por eso se ampliaron los límites; el costo por tarea queda parecido o menor |

## Agentes migrados (migración `2026_11_29_220000_migrar_agentes_a_sonnet_5_5`)
| Agente | Effort | max_tokens mínimo |
|---|---|---|
| carousel.generation | low | 6,000 |
| valuation.narrative | low | 3,000 (antes 900) |
| marketing.strategy | low | 4,000 (antes 1,400) |
| blog.topics | medium | 16,000 |
| blog.generation | medium | 24,000 |
| contracts.clause_suggestions | medium | 8,000 |

Solo se tocan agentes que **sigan** en `claude-sonnet-4-6` (si en producción alguien ya lo cambió a mano, se respeta). `config/ai.php` → default `claude-sonnet-5-5` (revisar `ANTHROPIC_MODEL` en el `.env` del servidor: si dice `claude-sonnet-4-6`, cambiarlo).

## Menor costo (2026-11-29, "que no consuma mucho gasto") — migración `2026_11_29_230000_agentes_ia_menor_costo`
Regla: **leer/extraer/clasificar → Haiku 5.5 bajo** ($0.10/$0.50); **redactar lo que ve el cliente → Sonnet 5.5 bajo** ($2/$10); **cláusulas legales → Sonnet 5.5 medio**.
| Qué | Antes | Ahora |
|---|---|---|
| carousel.discovery.blog, market.analysis, leads.classification | Haiku 4.5 ($1/$5) | Haiku 5.5, effort low; límites 3000/3000/1024 (clasificación antes 300) |
| blog.topics, blog.generation | Sonnet 5.5 medio | Sonnet 5.5 **bajo** |
| Leer documentos (`completeVision`: INE, comprobantes, estados de cuenta) | modelo general (Sonnet) | `config('ai.anthropic.vision_model')` = **Haiku 5.5**, effort low, error claro si declina o se corta |
| `DocumentQualityService::MODEL` | Haiku 4.5, 300 tokens | Haiku 5.5, 1024, low |
| Publicación de Facebook | Opus 4.6 directo ($5/$25), leía `content.0.text` | Conector, Sonnet 5.5 bajo |
| `marketing.listing` (Estrategia del anuncio) | Opus 5.5 | **Sin cambio** (decisión de Alejandro; es el más caro: candidato a Sonnet 5.5 si se quiere bajar más) |

Haiku 5.5 **no tiene respaldo del servidor** (`fallbacks`): el conector solo lo manda a Opus/Sonnet 5.5.

## INVARIANTES
- Nunca mandar `temperature`, `thinking: disabled` ni `tool_choice` forzado a modelos 5.x.
- Todo agente 5.x con `max_tokens` chico necesita `effort` bajo; si se sube el effort, subir `max_tokens`.
- Leer la respuesta por tipo de bloque (`AnthropicProvider::textoDe`).

Prueba: `php artisan test --filter=AgentesSonnet55Test` (API simulada, no gasta).
