# ☀ AI Hotels

Web de reservas de un hotel de playa: los clientes buscan disponibilidad, reservan una o varias habitaciones y gestionan sus reservas; el administrador gestiona habitaciones, precios, temporadas, bloqueos y el calendario de ocupación.

| Parte | Tecnología |
|---|---|
| Frontend | React + Vite |
| Backend | Laravel 12 (API REST) |
| Base de datos | MySQL / MariaDB |
| Pagos | Pasarela simulada (no se cobra nada real) |
| Emails | Buzón de pruebas dentro del panel de administración |

---

## 🚀 Cómo arrancar el proyecto

### Requisitos (solo la primera vez)

Necesitas tres cosas instaladas en el ordenador:

| Programa | Para qué | Dónde conseguirlo |
|---|---|---|
| **Node.js 20 o superior** | Ejecuta `npm run dev` y la web React | https://nodejs.org (versión LTS) |
| **Laragon** con PHP 8.2 o superior | Trae PHP (para Laravel) y MySQL | https://laragon.org |
| **Visual Studio Code** | Abrir y ver el proyecto | https://code.visualstudio.com |

> Composer **no** hace falta instalarlo: va incluido en `tools/composer.phar`.
> La primera vez hace falta internet para descargar las dependencias.

### Pasos

1. **Arranca MySQL.** Abre **Laragon** y pulsa **Iniciar todo** (*Start All*). Comprueba en *Menú → PHP → Versión* que está elegida una versión 8.2 o superior. No hace falta mover el proyecto a `C:\laragon\www`: `npm run dev` usa el PHP y el MySQL de Laragon allí donde esté la carpeta.
2. **Abre el proyecto en VS Code.** Extrae el proyecto si viene comprimido y, en VS Code, `Archivo → Abrir carpeta…` y elige la carpeta del proyecto (la que contiene este README).
3. **Abre una terminal** en VS Code: menú `Terminal → Nueva terminal` (o `` Ctrl+ñ ``).
4. **Escribe:**

   ```bash
   npm run dev
   ```

   La primera vez tarda unos minutos: instala dependencias, crea la base de datos `ai_hotels`, sus tablas y los datos de prueba. Las siguientes veces arranca en segundos.

5. **Mira la web dentro de VS Code.** Cuando la terminal muestre *«AI Hotels está en marcha»*:
   - Pulsa `Ctrl+Shift+P`, escribe **Simple Browser: Show** y pulsa Enter.
   - Pega la dirección que muestra la terminal y pulsa Enter.
   - (También puedes hacer `Ctrl+clic` en la dirección para abrirla en tu navegador.)

| Dirección | Qué es |
|---|---|
| http://localhost:5173 | **La web del hotel** |
| http://127.0.0.1:8000 | Estado del backend y de la base de datos |
| http://127.0.0.1:8000/api/health | Lo mismo en formato JSON |

6. **Para pararlo:** pulsa `Ctrl+C` en la terminal.

### Tarjetas de prueba (pago simulado)

No se cobra nada real. Usa cualquier titular, una caducidad futura (p. ej. `12/30`) y cualquier CVC de 3 dígitos.

| Tarjeta | Resultado |
|---|---|
| `4242 4242 4242 4242` | Pago aprobado |
| `4000 0000 0000 0002` | Pago rechazado por el banco (se puede reintentar con otra) |
| Cualquier otro número válido | Pago aprobado |

Los emails de confirmación y de cancelación no se envían: se ven en el panel, en **Buzón de pruebas**.

### Usuarios de prueba

| Rol | Email | Contraseña |
|---|---|---|
| Administrador | `admin@aihotels.test` | `Admin1234!` |
| Cliente (con reservas de ejemplo) | `cliente@aihotels.test` | `Cliente1234!` |
| Otros clientes | `james@` · `anna@` · `carlos@aihotels.test` | `Cliente1234!` |

### Comandos útiles

| Comando | Qué hace |
|---|---|
| `npm run dev` | Prepara todo lo que falte y arranca el proyecto |
| `npm run db:reset` | Borra la base de datos, la vuelve a crear con los datos de prueba y arranca |
| `npm test` | Ejecuta los tests del backend (usa SQLite en memoria: no toca tu base de datos) |

### Si algo falla

`npm run dev` comprueba los requisitos y explica qué hacer si falta algo. Los casos más habituales:

| Mensaje | Solución |
|---|---|
| *No se encuentra PHP* | Instala Laragon en `C:\laragon`. Si está en otra carpeta, crea la variable de entorno `LARAGON_ROOT` con su ruta. |
| *Tienes PHP 8.1… y hace falta 8.2* | En Laragon: *Menú → PHP → Versión* y elige una 8.2 o superior. |
| *A PHP le faltan estas extensiones: zip…* | En Laragon: *Menú → PHP → Extensiones* y marca las que faltan (o en *Menú → PHP → php.ini* borra el `;` de `;extension=zip`). Guarda y repite. |
| *No se puede conectar con MySQL* | Pulsa **Iniciar todo** en Laragon. Si MySQL no arranca, puede que otro MySQL o MariaDB ocupe el puerto 3306: páralo en `services.msc`. Si tu usuario `root` tiene contraseña, ponla en `DB_PASSWORD` del archivo `backend/.env`. |
| *Address already in use* / puerto ocupado | Otro programa usa el puerto 8000 o 5173. Ciérralo y repite. |
| `npm` no se reconoce | Instala Node.js y **cierra y vuelve a abrir VS Code**. |

---

## 📋 Estado del proyecto

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Base de datos: migraciones, modelos y datos de prueba | ✅ Hecha |
| 2 | Backend: API de autenticación, disponibilidad, reservas y cancelaciones | ✅ Hecha |
| 3 | Frontend React: web pública, reserva y «Mis reservas» (ES/EN/DE) | ✅ Hecha (el pago con tarjeta llega en la fase 5) |
| 4 | Panel de administración | ✅ Hecha |
| 5 | Pago simulado y emails | ✅ Hecha |

---

## 🔌 API (fase 2)

Todas las rutas empiezan por `/api`. Las respuestas salen en el idioma de la cabecera `Accept-Language` (o `?lang=es|en|de`).
El login usa **Sanctum en modo SPA**: antes de iniciar sesión, la web pide `GET /sanctum/csrf-cookie` y después envía la cookie de sesión y la cabecera `X-XSRF-TOKEN`.

| Método y ruta | Qué hace | Sesión |
|---|---|---|
| `POST /register` · `POST /login` · `POST /logout` | Registro, inicio y cierre de sesión (máx. 5 intentos de login por minuto) | — / — / sí |
| `GET /me` · `PATCH /me` | Usuario conectado; cambiar nombre, teléfono o idioma | sí |
| `POST /forgot-password` · `POST /reset-password` | Recuperar la contraseña (el email aparece en el Buzón de pruebas) | — |
| `GET /room-types` · `GET /room-types/{slug}` | Catálogo de tipos de habitación, con «desde X €» | — |
| `GET /availability?check_in&check_out&guests&rooms` | Tipos con hueco y precio total de la estancia | — |
| `GET /availability/{slug}/rooms?check_in&check_out` | Habitaciones concretas libres de un tipo | — |
| `GET /reservations` · `POST /reservations` | Mis reservas · crear una (queda pendiente de pago 15 min) | sí |
| `GET /reservations/{código}` | Detalle de una reserva (solo su dueño o un admin) | sí |
| `GET /reservations/{código}/cancellation-quote` | Cuánto se devolvería si se cancela ahora | sí |
| `POST /reservations/{código}/cancel` | Cancelar (100 % o 75 % de reembolso según el plazo) | sí |
| `POST /reservations/{código}/pay` | Pagar con la pasarela simulada; al aprobarse, la reserva queda confirmada | sí |

---

## 🛠 Panel de administración (fase 4)

Entra en la web con `admin@aihotels.test` / `Admin1234!` y pulsa **Panel** en la cabecera (o ve a http://localhost:5173/admin). El panel está en español.

| Sección | Qué permite |
|---|---|
| Resumen | Ocupación de esta noche, llegadas y salidas de hoy y reservas pendientes de pago |
| Calendario | Habitaciones en filas y días en columnas; reservas por color de estado y bloqueos rayados; filtros por fecha, días y tipo |
| Reservas | Búsqueda (código, nombre o email), filtros, detalle con pagos y cambio de estado (check-in, check-out, no presentado, cancelar eligiendo el reembolso) |
| Tipos de habitación | Datos, textos en ES/EN/DE, servicios incluidos y fotos (JPG, PNG o WebP de hasta 4 MB) |
| Habitaciones | Alta, edición, activar/desactivar y borrado (solo si no tienen reservas) |
| Servicios | Nombre en los 3 idiomas e icono |
| Temporadas y precios | Rangos de fechas sin solaparse con precio por tipo (atajos de ±%) |
| Bloqueos | Por habitación o de todo el hotel; avisa si hay reservas en esas fechas |
| Buzón de pruebas | Los emails que «envía» la web (en local no salen) |

---

## 🏨 El hotel

40 habitaciones en 4 plantas, pensadas sobre todo para parejas:

| Tipo | Capacidad | Habitaciones | Precio base / noche* |
|---|---|---|---|
| Doble Brisa | 2 | 12 | 110 € |
| Doble Vista Mar | 2 | 12 | 145 € |
| Junior Suite Terraza | 2 | 8 | 195 € |
| Suite Atardecer | 2 | 4 | 260 € |
| Familiar Palmeras | 4 | 4 | 210 € |

\* Precios de ejemplo. En temporada baja se aplica un −20 %, en Navidad un +20 % y en verano un +35 %; se cambian desde el panel de administración.

### Reglas de negocio

- **Sin solapes:** una habitación no puede tener dos reservas en las mismas noches. Una reserva ocupa las noches de `check_in` a `check_out − 1`, así que otra puede entrar el mismo día que la anterior sale.
- **Horarios:** check-in desde las 13:00 y check-out hasta las 11:00.
- **Cancelación gratuita** hasta 72 h antes de las 13:00 del día de llegada (hora de Madrid). Después se cobra un **25 %** y se devuelve el 75 %.
- **Reservas sin pagar:** una reserva pendiente de pago retiene las habitaciones 15 minutos.
- Una reserva puede incluir **una o varias habitaciones** con las mismas fechas.

Todos estos valores están en `backend/config/hotel.php`.

---

## 🗂 Estructura

```
├── package.json          «npm run dev» lo arranca todo
├── scripts/dev.mjs       comprueba requisitos, instala, prepara la BD y lanza los servidores
├── tools/composer.phar   Composer incluido
├── backend/              Laravel 12 (API)
│   ├── app/
│   │   ├── Console/Commands/  app:install (crea la BD, migra y siembra)
│   │   ├── Enums/             estados de reserva, roles y tipos de pago
│   │   ├── Models/            modelos Eloquent y sus relaciones
│   │   ├── Http/              controladores de la API, validación, middleware y formato JSON
│   │   ├── Policies/          quién puede ver o cancelar cada reserva
│   │   └── Services/          lógica de negocio (precios, disponibilidad, reservas, cancelación)
│   ├── lang/es, en, de        mensajes de la API y de los emails
│   ├── tests/Feature/         tests de las reglas críticas
│   ├── config/hotel.php       reglas de negocio
│   └── database/
│       ├── migrations/        estructura de las tablas
│       └── seeders/           datos de prueba
└── frontend/             React + Vite (JavaScript)
    ├── public/images/         ilustraciones SVG (hero, palmeras y habitaciones)
    └── src/
        ├── api/               llamadas a la API (axios con cookies de Sanctum)
        ├── components/        cabecera, pie, buscador, tarjetas, pasos de la reserva…
        ├── context/           sesión del usuario y estado del flujo de reserva
        ├── i18n/              textos en español, inglés y alemán
        ├── pages/             portada, habitaciones, reserva, cuenta y «Mis reservas»
        ├── styles/            tokens de color (paleta atardecer) y estilos mobile-first
        └── utils/             formato de fechas e importes, y validación (zod)
```

## 🧱 Modelo de datos

```
users ─────────────< reservations ─────< reservation_rooms >───── rooms >──── room_types
                          │                                         │            │  ├── room_type_translations (es/en/de)
                          ├──< payments                             │            │  ├── room_type_images
                          └──< email_logs                           │            │  ├── amenity_room_type >── amenities ── amenity_translations
                                                                    │            │  └── season_prices >── seasons
                                                     date_blocks >──┘ (o todo el hotel si room_id es NULL)
```

| Tabla | Qué guarda |
|---|---|
| `users` | Clientes y administradores. Contraseña cifrada con bcrypt. |
| `room_types` + `room_type_translations` | Tipos de habitación y sus textos en ES/EN/DE |
| `room_type_images` | Imágenes de cada tipo |
| `amenities` + `amenity_translations` + `amenity_room_type` | Servicios incluidos y qué tipos los tienen |
| `rooms` | Las 40 habitaciones físicas (número, planta, notas) |
| `seasons` + `season_prices` | Temporadas y precio por noche de cada tipo en cada una |
| `date_blocks` | Fechas bloqueadas de una habitación o de todo el hotel |
| `reservations` | Reserva: código, cliente, fechas, estado, importes |
| `reservation_rooms` | Habitaciones de cada reserva, con el precio desglosado por noche |
| `payments` | Cobros y reembolsos simulados (solo los 4 últimos dígitos de la tarjeta) |
| `email_logs` | Emails enviados, para el Buzón de pruebas |

## 🔒 Seguridad

- Contraseñas cifradas con **bcrypt**.
- **Inyección SQL:** todas las consultas usan Eloquent o el Query Builder con parámetros enlazados. El único SQL escrito a mano (crear la base de datos) valida el nombre antes.
- **XSS:** React y Blade escapan siempre el contenido mostrado.
- El rol de usuario no se puede asignar desde un formulario (no es asignable en masa).
