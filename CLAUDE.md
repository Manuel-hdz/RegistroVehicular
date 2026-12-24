# Reglas para trabajar en este proyecto

Laravel 12 / PHP 8.3, producción en Hostinger con MariaDB. Trabajan aquí dos personas, cada una con su propio Claude.
Estas reglas son para ambas. Responde en español.

## Ramas

| Rama | Uso |
|---|---|
| `main` | **Producción.** Cada push se despliega solo y corre las migraciones pendientes. Solo la publica Manuel. |
| `desarrollo` | Donde se junta y se prueba el trabajo de todos antes de publicar. |
| `MordCHGS` y otras ramas de trabajo | Cambios de cada quien. Entran a `desarrollo` con un pull request. |

- Nunca hagas push a `main` sin que Manuel lo apruebe para ese cambio en concreto.
- Nunca hagas `push --force` a `main` ni a `desarrollo`, ni cambies commits que ya se subieron.

## Antes de empezar

1. `git fetch origin` y une lo último: `git merge origin/desarrollo`.
2. Mira en qué está la otra persona: `gh pr list` y `git log --oneline origin/desarrollo..origin/<su-rama>`.
3. Si van a tocar el mismo módulo, avisa a tu usuario antes de escribir código.
4. En cambios de más de un día, abre un pull request en borrador hacia `desarrollo` que diga qué módulo tocas. El repositorio es público: sin datos de la empresa ni de personas.

## Al terminar

1. Une otra vez `origin/desarrollo`, corre **todas** las pruebas (`php artisan test`, con la extensión `zip` activa) y abre o actualiza el pull request hacia `desarrollo`.
2. En el pull request pon: qué cambia, migraciones, qué se probó, qué no, y si algo debe publicarse en orden.
3. Commits pequeños, de un solo tema y en español.

## Migraciones (lo que más choca)

- Prefijo consecutivo. Antes de crear una, mira el último número en `origin/desarrollo` y en la otra rama:
  `git ls-tree --name-only origin/<rama> database/migrations/ | tail -3`
- Si al unir dos usan el mismo número, se renumera la que **no** está en `main`.
- Nunca edites, renombres ni borres una migración que ya está en `main`: ya corrió en producción. Haz otra.
- El código llega a producción minutos antes que la migración. Si una pantalla existente depende de una tabla o columna nueva, la migración va en un commit aparte y se publica primero.
- No borres columnas en el mismo cambio que deja de usarlas.
- Las pruebas usan SQLite y producción MariaDB: evita SQL propio de uno solo.
- No corras migraciones contra la base del `.env` local sin preguntar.

## Archivos que ambos tocan

`routes/web.php`, `config/modules.php`, `config/ayuda.php`, `app/Support/Navigation.php` y `manuales/`: agrega solo tus líneas, junto a las de tu módulo. No los reordenes ni les pases Pint. Pint solo sobre los archivos que cambiaste.

Al resolver un conflicto conserva el trabajo de ambos; si no es evidente cómo, pregunta.

## Cada cambio incluye

- Una prueba de la lógica nueva.
- El manual que corresponda (`manuales/manual-usuario.md` o `manuales/manual-tecnico.md`, con su fecha de *Última revisión*) y la guía del botón ? en `config/ayuda.php`, en el mismo commit.

## Seguridad

- Nunca subas `.env`, contraseñas, llaves, ni datos bancarios, médicos o personales. No los pidas ni los muestres en el chat.
- SISAD es un sistema en producción: solo lectura.
- Permisos en `config/modules.php` con `User::canPerform()`; no compares roles a mano en pantallas nuevas.
- Un dominio externo nuevo se agrega en `SecurityHeaders::CSP`.
