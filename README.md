# S.A.L.L.-H.S. — Smart Allocation Labor Logistics for Hotel Staff

Aplicación web para la gestión de personal y tareas de un hotel. Permite asignar tareas de limpieza, mantenimiento y servicio a los operarios, controlar sus fichajes de entrada y salida, y coordinar recepción, gobernanta, comercial y eventos desde un mismo sistema.

## Stack

- **Backend:** Laravel 12 sobre PHP 8.2 o superior.
- **Frontend:** Blade, Tailwind CSS 4 y Vite.
- **Base de datos:** MySQL o MariaDB.

## Roles

| Rol | Acceso |
|---|---|
| `Admin` | Acceso completo a todos los paneles. |
| `Recepcion` | Panel de recepción: check-in y check-out de habitaciones. |
| `Gobernanta` | Panel de supervisión: mapa de habitaciones, KPIs y gestión de tareas. |
| `Comercial` | Panel de eventos: reserva de salones y espacios. |
| `Trabajador` | Terminal PDA: fichaje y ejecución de tareas asignadas. |

## Módulos

**Base (completada en `develop`)**

- `feature/auth-roles`: inicio y cierre de sesión, middleware de roles y redirección según el rol.
- `feature/ui-layout`: diseño visual común, cabecera por rol y footer global.
- `feature/core-tasks-shifts`: motor compartido de fichajes y ciclo de tareas (crear, iniciar, rechazar y completar).

**Módulos operativos (en desarrollo)**

- `feature/modulo-pda`: terminal móvil del `Trabajador`.
- `feature/modulo-recepcion`: check-in y check-out, con limpieza automática al salir.
- `feature/modulo-gobernanta`: mapa de habitaciones, KPIs y asignación manual de tareas.
- `feature/modulo-comercial`: reserva de eventos, con un lote de tareas vinculadas por evento.

## Puesta en marcha

1. Clona el repositorio y entra en la carpeta del proyecto.
2. Instala las dependencias de PHP y JavaScript:

   ```
   composer install
   npm install
   ```

3. Crea el archivo `.env` con la configuración de tu base de datos y genera la clave de la aplicación:

   ```
   php artisan key:generate
   ```

4. Crea las tablas y carga los datos de prueba:

   ```
   php artisan migrate --seed
   ```

   El seeder crea una cuenta por rol con la contraseña `12345678`. Por ejemplo: `admin@sall.com` y `trabajador@sall.com`. Cámbiala antes de usar la aplicación con datos reales.

5. Arranca el servidor y el compilador de estilos, en dos terminales:

   ```
   php artisan serve
   npm run dev
   ```

6. Abre `http://127.0.0.1:8000/login`.

## Flujo de trabajo

- `develop` es la rama de integración. Los cambios entran en ella solo tras la revisión del equipo.
- Cada módulo se desarrolla en su propia rama `feature/…`, creada desde `develop`.
- Las ramas `feature/…` se integran en `develop` mediante merge una vez aprobadas.

## Estado

El proyecto está en desarrollo. No hay tests automatizados todavía.
