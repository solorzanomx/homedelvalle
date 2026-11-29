# Agentes de IA: modelo y razonamiento

En **Configuración → IA** cada agente (blog, valuaciones, cláusulas, carruseles…) tiene:

- **Modelo**: los de "Claude 5.5" son los más nuevos. Sonnet 5.5 es el equilibrado: mejor que el anterior y más barato por millón de palabras.
- **Máx. tokens**: el largo máximo de la respuesta. En los modelos 5.x el razonamiento también cuenta aquí.
- **Razonamiento**: cuánto "piensa" antes de responder.
  - **Bajo**: para redactar, resumir o clasificar. Rápido y barato.
  - **Medio**: tareas con varios pasos (artículos largos, cláusulas).
  - **Alto / Muy alto**: solo para lo más difícil. Más lento y más caro.
- **Temperatura**: los modelos 5.x la ignoran; usan el razonamiento.

## Para gastar poco

El CRM viene configurado para que la IA cueste lo menos posible:
- **Leer documentos, clasificar leads y analizar mercado** usan **Haiku 5.5** (el más barato) con razonamiento bajo.
- **Redactar** (blog, carruseles, valuaciones, Facebook) usa **Sonnet 5.5** con razonamiento bajo.
- Solo las **cláusulas de contratos** usan razonamiento medio, y la **estrategia del anuncio** usa Opus 5.5 (el más caro: úsala cuando valga la pena).

Subir el razonamiento o cambiar a Opus mejora lo difícil, pero cuesta más. El costo de cada uso queda registrado en Configuración → IA.

Si un agente marca **"La respuesta de Claude se cortó"**, súbele **Máx. tokens** o bájale el **Razonamiento**.
