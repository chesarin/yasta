# Origen de este módulo

Copia de trabajo de **Yasta** (cobro de mostrador con CoDi y cierre del día), del repositorio
<https://github.com/chesarin/yasta>, commit `17a8391` ("Despliega a Railway cada push a main que pase el CI", 2026-12-15).

- Se incluye **sin modificar** el código de `backend/`, `frontend/`, `deploy/`, `specs/` y el `Dockerfile`.
- Se excluyeron `.git`, `.github`, `.specify` y cachés de Vite (no forman parte del producto).
- **Agregado para Lógica Café:** [`backend/db/seed-logica-cafe.sql`](backend/db/seed-logica-cafe.sql), que carga en el mostrador la misma carta de la tienda (176 productos, precios en centavos). Se genera con `tools/make_yasta_seed.py`.

La autoría y la evolución de Yasta están en el repositorio original; cualquier mejora debe hacerse allá.
