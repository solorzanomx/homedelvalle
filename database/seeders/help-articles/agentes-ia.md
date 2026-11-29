# Agentes de IA: modelo y razonamiento

En **Configuración → IA** cada agente (blog, valuaciones, cláusulas, carruseles…) tiene:

- **Modelo**: los de "Claude 5.5" son los más nuevos. Sonnet 5.5 es el equilibrado: mejor que el anterior y más barato por millón de palabras.
- **Máx. tokens**: el largo máximo de la respuesta. En los modelos 5.x el razonamiento también cuenta aquí.
- **Razonamiento**: cuánto "piensa" antes de responder.
  - **Bajo**: para redactar, resumir o clasificar. Rápido y barato.
  - **Medio**: tareas con varios pasos (artículos largos, cláusulas).
  - **Alto / Muy alto**: solo para lo más difícil. Más lento y más caro.
- **Temperatura**: los modelos 5.x la ignoran; usan el razonamiento.

Si un agente marca **"La respuesta de Claude se cortó"**, súbele **Máx. tokens** o bájale el **Razonamiento**.
