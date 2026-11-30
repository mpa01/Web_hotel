# PLAN.MD — AI Hotels · Informe de traspaso

> Documento para continuar el desarrollo con Claude Code. Recoge **lo que ha pedido el usuario**, **las decisiones tomadas con él**, **lo que ya está hecho** y **lo que falta**, fase por fase.
> Fecha del informe: 30/11/2026 · Estado: **las 5 fases están hechas; pendiente de que el usuario confirme la fase 5**.

---

## 1. Resumen

Web de reservas para **AI Hotels**, un hotel de playa de **40 habitaciones** orientado sobre todo a **parejas**, pero que también admite familias.

- **Stack:** React (frontend), Laravel 12 (API), MySQL (base de datos).
- **Pagos:** pasarela simulada.
- **Despliegue:** solo en local. Cualquiera que reciba el proyecto debe poder abrirlo en VS Code, ejecutar `npm run dev` y ver la web en el navegador integrado de VS Code.

Proyecto en: `C:\Users\Mark\DAW26-27\Desarrollo_IA\Web_hotel_playa` (Windows).

---

## 2. Cómo quiere trabajar el usuario (obligatorio)

1. **Antes de escribir código, hacer las preguntas necesarias.** Hecho para el proyecto en general (ver §4). Si surge una duda nueva en una fase, preguntar antes de suponer.
2. **Proponer modelo de datos y estructura de carpetas y esperar aprobación.** Hecho y **aprobado** (ver §6 y §7).
3. **Desarrollar por fases**, en este orden:
   1. Base de datos ✅
   2. Backend ✅
   3. Frontend ✅
   4. Panel de administración ✅
   5. Pagos y emails ✅
4. **Al terminar cada fase:** explicar qué se ha hecho y **cómo probarlo**, y esperar confirmación antes de pasar a la siguiente.
5. **Código comentado y bien organizado.** Los comentarios van en español.
6. Responder al usuario **en español**.

---

## 3. Requisitos originales del usuario

### Hotel
- Nombre: **AI Hotels** · 40 habitaciones · Tipo: **playa**.

### Stack
- Frontend: **React** · Backend: **Laravel** · Base de datos: **MySQL**.
- Pago: **simulado**.
- Despliegue: **solo local**, para que cualquiera que reciba el proyecto pueda ver que funciona.

### Funcionalidades del cliente
- Buscar disponibilidad por fechas y nº de huéspedes.
- Ver el listado y el detalle de las habitaciones (fotos, precio, servicios incluidos).
- Registrarse e iniciar sesión.
- Recibir un email de confirmación al reservar.
- Ver y cancelar sus reservas.

### Funcionalidades del administrador
- CRUD de habitaciones y de tipos de habitación.
- Gestionar precios, incluidas las temporadas.
- Ver las reservas en un calendario y cambiar su estado.
- Bloquear fechas.

### Reglas de negocio
- No puede haber 2 reservas solapadas de la misma habitación.
- Check-in a las **13:00**, check-out a las **11:00**.
- Cancelación gratuita hasta **72 h** antes.
- Si se cancela con menos de 72 h, se cobra el **25 %** de la reserva.

### Diseño
- **Responsive, mobile-first.**
- Idiomas: **español, inglés y alemán**.
- Estilo: **minimalista**.

### Requisitos técnicos
- Validación **en cliente y en servidor**.
- Contraseñas cifradas y protección contra **inyección SQL** y **XSS**.
- Código comentado y bien organizado.

---

## 4. Decisiones acordadas con el usuario

| # | Tema | Decisión |
|---|---|---|
| 1 | Arquitectura | **Dos proyectos separados**: `frontend/` (React + Vite) y `backend/` (Laravel como API REST). Login con **Sanctum en modo SPA**: cookies de sesión y CSRF, no tokens en localStorage. |
| 2 | Arranque | **Un solo comando:** `npm run dev` desde la raíz, en la terminal de VS Code. La web se ve en el navegador integrado (*Simple Browser*). **No usar Docker.** |
| 2b | Requisitos del equipo | Hace falta Node 20+ y **Laragon** (PHP 8.2+ y MySQL). **Solo Laragon, sin XAMPP como alternativa** (decidido el 30/11/2026). `dev.mjs` usa el PHP activo de Laragon (`usr/laragon.ini`) y la MySQL de Laragon; el proyecto **no** se mueve a `C:\laragon\www` ni usa virtual hosts: el backend sigue con `php artisan serve`. Composer va incluido en `tools/composer.phar`. Equipo del usuario: Node 26.11, Laragon con PHP 8.3.13 (también 8.1.10, que no vale) y MySQL 8.0.30. |
| 3 | Tests | Tests de backend para las reglas críticas: solapes, precios por temporada y penalización por cancelación. Se ejecutan con `npm test` (SQLite en memoria). |
| 3b | Recuperar contraseña | **Sí** (decidido el 30/11/2026). El email con el enlace va al Buzón de pruebas y apunta a la web React: `/reset-password?token=…&email=…`. |
| 3c | Varias habitaciones | **El cliente indica cuántos huéspedes van en cada habitación** (mínimo 1 y máximo la capacidad del tipo). Con 1 habitación, la búsqueda solo muestra los tipos donde caben todos; con varias, todos los tipos con hueco. |
| 4a | Panel | **Solo en español.** Al cancelar, el admin elige el reembolso (política o 100 %). Los bloqueos con reservas avisan y dejan confirmar. Hay una portada con el resumen del día. |
| 4b | Check-in y no presentado | Solo a partir del día de llegada (hora de Madrid). |
| 5a | Pago simulado | Cualquier tarjeta válida se aprueba salvo la 4000 0000 0000 0002. Se reintenta sin límite mientras dure la retención. Solo hay emails de confirmación y de cancelación. |
| 3d | Límites de estancia | **Máximo 30 noches** y llegada **como mucho a 365 días vista** (`config/hotel.php`: `max_nights` y `max_days_ahead`). |
| 4 | Reparto de habitaciones | Enfocado a parejas sin dejar fuera a las familias (ver §5). |
| 5 | Elección de habitación | El cliente **elige un tipo** y después el sistema le **muestra las habitaciones disponibles de ese tipo** para elegir una concreta. |
| 6 | Precios | Precio por noche y por tipo, **sin suplemento por persona**. Las temporadas son rangos de fechas con precio propio; las noches sin temporada usan el precio base. Euros con IVA incluido. |
| 7 | Bloqueos | Por **habitación concreta**, con opción de bloquear **todo el hotel** (`room_id = NULL`). |
| 8 | Pago | Pago simulado del **100 % al reservar**, con un formulario de tarjeta falso: una tarjeta de prueba aprueba y otra rechaza (sugerencia: `4242 4242 4242 4242` OK y `4000 0000 0000 0002` rechazada). Si cancela con **más de 72 h** antes de las **13:00 del día de llegada** (hora de Madrid), se devuelve el 100 %. Con menos, penalización del 25 % y devolución del 75 %. |
| 9 | Reservas | Hay que **estar registrado para reservar**. **Antes de reservar se pregunta si la reserva será de 1 habitación o de varias.** Todas las habitaciones de una reserva comparten fechas. |
| 10 | Estados de reserva | Pendiente de pago, confirmada, cancelada, en curso (check-in hecho), completada y no presentado. |
| 11 | Roles | Un solo rol de **administrador**, con un usuario admin creado de serie. |
| 12 | Idiomas | Se traduce la **interfaz y también el contenido** que gestiona el admin (textos de tipos y servicios en ES/EN/DE). Los emails salen en el idioma del cliente. |
| 13 | Estilo visual | **Paleta "GTA VI" / atardecer en Miami con diseño minimalista** (ver §9). Aire de playa. |
| 14 | Imágenes | El usuario **no tiene fotos**. Se acordó crear **ilustraciones vectoriales SVG minimalistas** con la paleta, no fotografías. El admin podrá subir fotos reales después. |
| 15 | Ubicación | El proyecto se escribe directamente en la carpeta del usuario indicada en §1. |
| — | Emails en local | Sin Mailpit: los emails **no se envían**. Se guardan en la tabla `email_logs` y se ven en un **"Buzón de pruebas"** del panel de admin (`MAIL_MAILER=log`, más un listener que guarda el HTML). |
| — | Retención | Una reserva pendiente de pago **retiene las habitaciones 15 minutos**. Caduca sola: el scope `occupying()` ignora las pendientes con `expires_at` pasado, así que no hace falta un cron. |

---

## 5. El hotel: tipos y habitaciones (datos de prueba)

| Tipo (slug) | Capacidad | Nº | m² | Precio base* | Plantas |
|---|---|---|---|---|---|
| Doble Brisa (`doble-brisa`) | 2 | 12 | 22 | 110 € | 101-108, 201-204 |
| Doble Vista Mar (`doble-vista-mar`) | 2 | 12 | 24 | 145 € | 205-208, 301-308 |
| Junior Suite Terraza (`junior-suite-terraza`) | 2 | 8 | 34 | 195 € | 309-310, 401-406 |
| Suite Atardecer (`suite-atardecer`) | 2 | 4 | 45 | 260 € | 407-410 |
| Familiar Palmeras (`familiar-palmeras`) | 4 | 4 | 40 | 210 € | 109-110, 209-210 |

\* Precios de ejemplo, editables desde el admin. Temporadas sembradas para el año actual y el siguiente:
- baja invierno (07/01–31/03): ×0,80
- alta verano (15/06–15/09): ×1,35
- baja otoño (01/11–20/12): ×0,80
- Navidad (21/12–06/01): ×1,20

---

## 6. Modelo de datos (aprobado e implementado)

```
users ──< reservations ──< reservation_rooms >── rooms >── room_types
              ├──< payments                        │          ├── room_type_translations (es/en/de)
              └──< email_logs                      │          ├── room_type_images
                                                   │          ├── amenity_room_type >── amenities ── amenity_translations
                                                   │          └── season_prices >── seasons
                                    date_blocks >──┘  (room_id NULL = todo el hotel)
```

| Tabla | Campos clave |
|---|---|
| `users` | name, email (único), password (bcrypt), phone, locale (es/en/de), role (`customer`/`admin`; **no asignable en masa**) |
| `password_reset_tokens` | estándar de Laravel |
| `room_types` | slug (único), capacity, size_m2, base_price, is_active, sort_order |
| `room_type_translations` | room_type_id, locale, name, short_description, description, bed_description · único (room_type_id, locale) |
| `room_type_images` | room_type_id, path, is_cover, sort_order. Si `path` empieza por `images/`, es una ilustración servida por el frontend; si no, una foto en `storage/app/public` |
| `amenities` / `amenity_translations` / `amenity_room_type` | code, icon (nombre de icono para el frontend) · nombre traducido · pivote N:M |
| `rooms` | room_type_id (restrict), number (único), floor, notes, is_active |
| `seasons` / `season_prices` | name, start_date, end_date (incluidas) · season_id, room_type_id, price_per_night · único (season_id, room_type_id). **No solapar temporadas**: validar en el servidor |
| `date_blocks` | room_id (nullable), start_date, end_date (noches incluidas), reason, created_by |
| `reservations` | code (`AIH-XXXXXX`), user_id, check_in, check_out, guests, status, total_amount, penalty_amount, refunded_amount, locale, special_requests, expires_at, confirmed_at, cancelled_at |
| `reservation_rooms` | reservation_id, room_id, room_type_id, guests, price_total, nightly_prices (JSON `[{date, price, season}]`) · único (reservation_id, room_id) |
| `payments` | reservation_id, type (`charge`/`refund`), status (`succeeded`/`failed`), amount, card_brand, card_last4, reference (único), failure_reason. **Nunca se guarda el número completo de la tarjeta** |
| `email_logs` | to_email, subject, html_body, reservation_id |

**Semántica de fechas:**
- Una reserva ocupa las noches `[check_in, check_out)`.
- Dos reservas se solapan si `a.check_in < b.check_out` y `a.check_out > b.check_in`.
- Un bloqueo cubre las noches `[start_date, end_date]`; afecta a una estancia si `start_date < check_out` y `end_date >= check_in`.

---

## 7. Estructura de carpetas (aprobada)

```
Web_hotel_playa/
├── PLAN.MD               este documento
├── README.md             incluye «Cómo arrancar el proyecto» (pedido por el usuario)
├── package.json          scripts: dev, db:reset, test
├── scripts/dev.mjs       orquestador de npm run dev (sin dependencias)
├── tools/composer.phar   Composer incluido
├── backend/              Laravel 12 (API)
│   ├── app/
│   │   ├── Console/Commands/      InstallCommand (app:install) ✅
│   │   ├── Enums/                 UserRole, ReservationStatus, PaymentType, PaymentStatus ✅
│   │   ├── Http/Controllers/Api/  Auth, PasswordReset, RoomType, Availability, Reservation ✅ · pago ⏳
│   │   ├── Http/Controllers/Api/Admin/  Dashboard, Calendar, RoomType(+Image), Room, Amenity, Season, DateBlock, Reservation, EmailLog ✅
│   │   ├── Http/Requests/         validación en servidor ✅ (Auth/*, Admin/*, Availability, FreeRooms, StoreReservation, Concerns/ValidatesStayDates)
│   │   ├── Http/Resources/        User, RoomType, Amenity, Reservation ✅
│   │   ├── Http/Middleware/       SetLocale, EnsureAdmin (alias «admin») ✅
│   │   ├── Listeners/             StoreEmailCopy: copia cada email en email_logs ✅
│   │   ├── Models/ (+ Concerns/HasTranslations) ✅
│   │   ├── Policies/              ReservationPolicy ✅
│   │   ├── Services/              PricingService, AvailabilityService, ReservationService,
│   │   │                          CancellationPolicy, ReservationMailer, Payments/FakePaymentGateway ✅
│   │   ├── Rules/                 CardNumber (Luhn) ✅
│   │   ├── Support/               Money (formato de importes por idioma) ✅
│   │   └── Mail/                  ReservationMail (base), ReservationConfirmed, ReservationCancelled ✅
│   ├── config/hotel.php           reglas de negocio ✅
│   ├── database/migrations, seeders ✅
│   ├── lang/es, en, de ✅ (messages, validation, auth, passwords) + es.json/de.json (textos de emails)
│   ├── resources/views/           status.blade.php · emails/ (layout, partials/stay, confirmed, cancelled) ✅
│   ├── routes/api.php, web.php ✅ (17 rutas de la API; grupo /api/admin vacío para la fase 4)
│   ├── phpunit.xml, tests/TestCase.php ✅
│   └── tests/Feature/             Auth, Availability, Reservation, Cancellation (31 tests) ✅
└── frontend/             React + Vite, JavaScript ✅
    ├── vite.config.js             proxy /api, /sanctum, /storage → 127.0.0.1:8000 (mismo origen)
    ├── public/images/             hero.svg, palms.svg, rooms/{slug}.svg y {slug}-detalle.svg ✅
    └── src/
        ├── api/                   client.js (axios + XSRF + Accept-Language), endpoints.js
        ├── components/            Layout (+RequireAuth), Header, Footer, SearchForm, RoomTypeCard,
        │                          AmenityIcon (lucide), booking.jsx (pasos, desglose, cuenta atrás), ui.jsx
        ├── context/               AuthContext (GET /me), BookingContext (sessionStorage)
        ├── i18n/                  index.js + locales/es|en|de.json
        ├── pages/                 Home, RoomTypes, RoomTypeDetail, NotFound
        │   ├── booking/           StayStep, RoomsStep, ChooseStep, SummaryStep, PaymentStep
        │   ├── auth/              Login, Register, ForgotPassword, ResetPassword
        │   ├── account/           MyReservations, ReservationDetail, Profile
        │   └── admin/             AdminLayout, Dashboard, Calendar, Reservations, ReservationAdmin, RoomTypesAdmin,
        │                          RoomTypeForm, RoomsAdmin, AmenitiesAdmin, SeasonsAdmin, BlocksAdmin, EmailsAdmin, shared ✅
        ├── styles/                tokens.css, base.css, layout.css
        └── utils/                 format.js, apiErrors.js, navigation.js, validation/schemas.js
```

---

## 8. Lo que ya está hecho

### Prototipo visual (antes de empezar el código)
- Prototipo interactivo publicado como artefacto de diseño en claude.ai: https://claude.ai/artifact/XsbeThn5n62URLY9jMQrVd
- Muestra la página de inicio, el buscador, el listado de habitaciones, el formulario de datos y la confirmación, con la paleta GTA VI.
- El usuario dio el visto bueno a la dirección. Usaba el nombre provisional "Hotel Alba": en el producto real es **AI Hotels**.

### Fase 1 · Base de datos ✅ (entregada; **pendiente de que el usuario la ejecute**)
- `package.json` raíz y `scripts/dev.mjs`. Al ejecutar `npm run dev`:
  1. Comprueba Node 20+ y busca PHP en `PHP_BINARY`, en el PATH o en `C:\xampp\php\php.exe`.
  2. Comprueba PHP 8.2+ y las extensiones (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `ctype`, `dom`, y `zip` si falta vendor). Si falta alguna, explica cómo activarla en `php.ini`.
  3. Copia `.env.example` a `.env` si no existe, ejecuta `composer install` con el phar incluido y `key:generate` si `APP_KEY` está vacío.
  4. Ejecuta `php artisan app:install` (con `--fresh` en `npm run db:reset`): crea la base de datos con PDO si falta (el nombre se valida con una regex), migra y siembra solo si no hay usuarios, y hace `storage:link`.
  5. Instala las dependencias de `frontend/` si existe.
  6. Lanza `php artisan serve` (127.0.0.1:8000) y `npm run dev` del frontend (5173), con prefijos de color en la salida. Muestra un banner con las URLs y el truco de *Simple Browser*. `Ctrl+C` para todo; en Windows se usa `taskkill /T`.
- **Esqueleto de Laravel 12 escrito a mano**, porque en el entorno de Claude no había red:
  - `artisan`, `bootstrap/app.php` (con `statefulApi()`), `bootstrap/providers.php`, `public/index.php` y las carpetas de `storage/`;
  - **sin carpeta `config/` salvo `hotel.php`**: se usan los valores por defecto del framework;
  - `composer.json`: `laravel/framework ^12`, `laravel/sanctum ^4`, `laravel/tinker`, y en dev `fakerphp/faker` y `phpunit ^11.5`. **No hay `composer.lock`.**
- `.env.example`:
  - `DB_*` con los valores por defecto de XAMPP (root sin contraseña, base de datos `ai_hotels`);
  - `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=log`;
  - `SANCTUM_STATEFUL_DOMAINS=localhost:5173,127.0.0.1:5173`, `APP_LOCALE=es`, `FRONTEND_URL`.
- 9 migraciones, 4 enums y 13 modelos con relaciones y scopes:
  - `Reservation::occupying()` y `overlapping()`, `DateBlock::overlappingStay()`, `Season::touching()`, `Reservation::generateCode()`;
  - `ReservationStatus::allowedTransitions()`, y el trait `HasTranslations` (`translation()` y `translated()` con alternativa en `es`).
- `PricingService::quote(type, in, out)` calcula el precio noche a noche en céntimos, con la temporada de cada noche o el precio base.
- **Seeders:**
  - 5 usuarios;
  - 16 servicios y 5 tipos de habitación, con traducciones ES/EN/DE;
  - 2 imágenes por tipo: `images/rooms/{slug}.svg` y `{slug}-detalle.svg`. **Los SVG todavía no existen**: crearlos en la fase 3;
  - 40 habitaciones con notas, temporadas de 2 años y un bloqueo en la habitación 205 (hoy+10 a hoy+14);
  - unas 60 reservas de ejemplo con `mt_srand(2026)`. El usuario cliente tiene una de cada caso: estancia pasada, reserva de 2 habitaciones, reserva dentro de las 72 h y reserva cancelada.
- Página de estado en `GET /` (Blade con la paleta) y `GET /api/health` (JSON): número de filas por tabla y tipos de habitación.
- README con **"Cómo arrancar el proyecto"** (pedido explícitamente), usuarios de prueba, solución de problemas, reglas, modelo y seguridad.

### Usuarios de prueba
| Rol | Email | Contraseña |
|---|---|---|
| Admin | `admin@aihotels.test` | `Admin1234!` |
| Cliente | `cliente@aihotels.test` | `Cliente1234!` |
| Otros clientes | `james@`, `anna@`, `carlos@aihotels.test` | `Cliente1234!` |

### ⚠️ Verificación pendiente
En el entorno de Claude solo se pudo comprobar la **sintaxis** (`php -l` en todos los archivos, `node --check`, `composer validate`) y el arranque de `dev.mjs` hasta `composer install`. **No se han ejecutado las migraciones ni los seeders.** Primera tarea en Claude Code:
1. `cd backend && php ../tools/composer.phar install` (o `npm run dev` desde la raíz).
2. `php artisan app:install`, y corregir cualquier error.
3. Revisar que `GET /` muestra 40 habitaciones, 5 tipos y las reservas.
4. Sugerencia: generar y añadir `composer.lock` para instalaciones reproducibles.

**Revisión estática del 30/11/2026 (sin poder ejecutar PHP en el equipo del usuario):** se repasaron todos los archivos de la fase 1 y se corrigió:
- `DemoReservationSeeder`: `created_at`/`confirmed_at` podían quedar en el futuro en las reservas lejanas, y `cancelled_at` también. Ahora nunca pasan de «ahora».
- `dev.mjs`: si en el PATH había un PHP antiguo, se quedaba con él aunque existiera el de XAMPP. Ahora sigue buscando hasta encontrar un PHP 8.2+.
- `composer.json`: `config.platform.php = 8.2.0`, para que el `composer.lock` que se genere en el primer `composer install` sirva en cualquier PHP 8.2+. **Conservar ese `composer.lock`** (no está en `.gitignore`).

**Ejecución real del 30/11/2026 en el equipo del usuario (con el PHP 8.2 de XAMPP y un servicio MariaDB de Windows):** `composer install` correcto (ya existe `composer.lock`), `key:generate`, 9 migraciones, 7 seeders y `storage:link` sin errores. `/` responde 200 y `/api/health` muestra 5 usuarios, 5 tipos, 40 habitaciones, 8 temporadas, 1 bloqueo, 64 reservas y 71 pagos.

**Cambio a Laragon (30/11/2026):** `dev.mjs`, README, `.env.example`, `InstallCommand` y `status.blade.php` ya hablan solo de Laragon. Hecho:
1. Se ha retirado el servicio MariaDB y ahora el 3306 lo usa la MySQL 8.0.30 de Laragon.
2. En `C:\laragon\bin\php\php-8.3.13-nts-Win32-vs16-x64\php.ini` se han activado `zip`, `pdo_sqlite` y `sqlite3`. La copia del original está en `php.ini.bak-aihotels`.
3. Se ha ejecutado `app:install --fresh` en la MySQL de Laragon sin errores.
4. **Comprobaciones de integridad, todas a 0 errores:** solapes, reservas dentro de bloqueos, fechas, totales frente a habitaciones, capacidad, huéspedes, tipo de cada habitación, fechas en el futuro, penalización más reembolso, cobros y reembolsos, últimos 4 dígitos de la tarjeta, desglose por noche, temporadas solapadas y traducciones. El precio de `doble-brisa` del 30/03 al 02/04 con cambio de temporada da 88 + 88 + 110 = 286 €, que es lo correcto.
5. `npm run dev` elige el PHP 8.3.13 de Laragon aunque haya otro PHP (el de XAMPP) en el PATH, prepara la base de datos y arranca el backend: `/` responde 200 y `/api/health` funciona.

**✅ Fase 1 verificada.**

### Fase 2 · Backend (API REST) ✅ (30/11/2026; **pendiente de que el usuario la confirme**)
- **Rutas** (`routes/api.php`): ver la tabla «API» del README. Las de reservas usan el código: `/api/reservations/{reservation:code}`.
- **Idioma:** `SetLocale` (en el grupo `api`) mira `?lang=`, después `Accept-Language`, después `users.locale` y, si no hay nada, `es`. Añade la cabecera `Content-Language`.
- **Autenticación:** Sanctum SPA con `Auth::guard('web')`. Se regenera la sesión al entrar, se usa `throttle:login` (5 por minuto por email + IP) y el email se guarda siempre en minúsculas. El mensaje de error de login es genérico. `role` se asigna aparte, nunca en masa.
- **Contraseñas:** `Password::defaults()` = mínimo 8, con letras y números, y como mucho 72 caracteres (el límite de bcrypt). La recuperación usa el broker estándar y `ResetPassword::createUrlUsing` lleva el enlace a `FRONTEND_URL`. `User` implementa `HasLocalePreference`, así que el email sale en su idioma.
- **Buzón de pruebas:** el listener `App\Listeners\StoreEmailCopy` (se descubre solo) guarda cada `MessageSent` en `email_logs`. **En la fase 5:** para enlazar un email con una reserva, añadir la cabecera `X-Reservation-Id` (`StoreEmailCopy::RESERVATION_HEADER`).
- **Disponibilidad:** `AvailabilityService::freeRoomsQuery()` es la única fuente de verdad; la usan la búsqueda y la reserva. «Hoy» se calcula en `Europe/Madrid`. Se guarda en UTC (la zona por defecto de la app).
- **Reservas:** `ReservationService::create()` hace `lockForUpdate` sobre las habitaciones, ordenadas por id, y vuelve a comprobar con `freeRoomsQuery()` dentro de la transacción. Los errores de negocio son 422 con la clave `rooms.N.room_id` o `rooms.N.guests`.
- **Cancelación:** `CancellationPolicy`:
  - plazo gratis **incluido** el instante exacto del límite;
  - **no se puede cancelar después de las 13:00 del día de llegada** (decisión de implementación: desde ahí la gestiona el admin como «no presentado»);
  - una reserva pendiente se cancela sin coste;
  - el reembolso se registra como `payments.type=refund` a la tarjeta del cobro. **En la fase 5** lo hará `FakePaymentGateway`.
- **Autorización:** `ReservationPolicy` responde **404** (no 403) cuando un cliente intenta ver la reserva de otro. Un admin puede verlas todas y la respuesta incluye `user`.
- **Errores:** `shouldRenderJsonWhen('api/*')`: la API siempre responde JSON.
- **Dependencias de desarrollo añadidas:** `mockery/mockery` y `nunomaduro/collision` (activa `php artisan test`).
- **Verificación:**
  - `npm test` pasa los 31 tests (180 comprobaciones);
  - prueba real con curl sobre la MySQL de Laragon: login sin CSRF da 419; con CSRF, 200; disponibilidad, reserva, retención, cancelación, reserva ajena (404), logout y recuperación de contraseña en alemán, todo correcto;
  - después se restauraron los datos de prueba con `app:install --fresh`.
- **Notas para la fase 3:**
  - `rooms.notes` (p. ej. «Esquina, más luz») **no está traducido**: es texto libre del admin, solo en español;
  - el frontend debe enviar `Accept-Language` con el idioma elegido;
  - las rutas de imágenes `/images/rooms/{slug}.svg` siguen sin existir.

---

## 9. Diseño

- **Estilo:** minimalista, mucho espacio en blanco, aire de playa, mobile-first.
- **Paleta "GTA VI" / atardecer en Miami** (contrastes comprobados):

| Uso | Color |
|---|---|
| Degradado del hero | `linear-gradient(115deg, #22103D 0%, #4E1757 40%, #B8295F 72%, #F27A45 100%)` |
| Acento: botones y elementos activos (texto blanco, contraste 6,7:1) | `#D4246E` · hover de enlaces `#8F1749` |
| Texto principal | `#23123A` |
| Texto secundario | `#5E5470` · intermedio `#4A3A5C` |
| Fondo de secciones | `#FFF1E8` (melocotón claro) |
| Huecos de imagen y tarjetas | `#FCE3D6` |
| Bordes | `#EEDFE8` · bordes de inputs `#C3B5CF` |
| Paso completado o etiqueta suave | `#FFD9C7` |
| Turquesa (agua, confirmación, éxito) | `#0B7A76` |
| Pie de página | fondo `#22103D`, texto `#F6DCEA` |
| Etiqueta del hero | `#FFB38A` |
| Error | fondo `#FCEDE6`, texto `#8A2E0B` |

- **Tipografía del prototipo:** Outfit (títulos) e Inter (texto), de Google Fonts.
- **Ilustraciones:** SVG minimalistas con la paleta (playa, palmeras, mar, cada tipo de habitación). Sin fotografías generadas, sin logos ni elementos de marca de GTA: solo la inspiración de color.
- **Accesibilidad:** botones y enlaces reales, `label` en todos los inputs, objetivos táctiles de 44 px o más y contraste AA.

---

## 10. Lo que falta, fase por fase

### Fase 2 · Backend ✅
Hecha: ver §8.

### Fase 3 · Frontend (React + Vite) ✅ (30/11/2026; **pendiente de que el usuario la confirme**)
**Decisiones del usuario:** el frontend se escribe en **JavaScript (JSX)**; el pago es un **paso provisional** (reserva pendiente, cuenta atrás de 15 min y un aviso de que la tarjeta llega en la fase 5); las fuentes van **incluidas** con `@fontsource` (Outfit e Inter), no se cargan de Google.

- **Dependencias:** react 18.3, react-router-dom 6, axios, i18next/react-i18next, react-hook-form, zod, @hookform/resolvers, lucide-react, @fontsource/outfit e inter, y vite 5. `package-lock.json` incluido.
- **Rutas:** `/`, `/habitaciones`, `/habitaciones/:slug`, `/reservar` (1 fechas) → `/reservar/habitaciones` (2 ¿1 o varias?) → `/reservar/eleccion` (3 tipo → habitación → huéspedes) → `/reservar/resumen` (4 datos; exige sesión) → `/reservar/pago/:code` (5), `/entrar`, `/registro`, `/recuperar`, `/reset-password` (la ruta que pone el enlace del email), `/mis-reservas`, `/mis-reservas/:code`, `/perfil`, y 404.
- **Sesión:** `AuthContext` pregunta `GET /api/me` al cargar. El login y el registro piden antes `/sanctum/csrf-cookie`, y si llega un 419 se pide la cookie otra vez y se repite la petición. `RequireAuth` lleva a `/entrar?volver=…`, y `utils/navigation.js#safeReturnPath` solo admite rutas internas.
- **Idioma:**
  - el orden es: el guardado en `localStorage` (`aih.lang`) → el del navegador → `es`;
  - al iniciar sesión se usa el del perfil, y cambiarlo con sesión abierta hace `PATCH /me` (así los emails salen en ese idioma);
  - todas las peticiones llevan `Accept-Language`.
- **Flujo de reserva:**
  - `BookingContext` se guarda en `sessionStorage` (`aih.booking`), así el cliente puede entrar o registrarse a mitad sin perder nada;
  - con varias habitaciones, el cliente reparte los huéspedes (máximo = total − ya asignados − 1 por cada habitación sin elegir);
  - si al crear la reserva llega un 422 `rooms.N.room_id`, se borra esa elección y se pide elegir otra.
- **Validación en el cliente:** `utils/validation/schemas.js` con las mismas reglas que el servidor (límites copiados de `config/hotel.php` en `LIMITS`). Los mensajes son claves i18n y los errores 422 del servidor se colocan en su campo.
- **Seguridad:** sin `dangerouslySetInnerHTML`, las peticiones especiales se muestran como texto y no hay tokens en `localStorage`.
- **Accesibilidad:**
  - enlace «saltar al contenido», `label` en todos los campos, `aria-invalid` y `aria-describedby`, errores con `role="alert"`;
  - objetivos táctiles de 44 px y foco visible;
  - `prefers-reduced-motion`.
- **Otros cambios:**
  - `dev.mjs` ya no muestra el aviso DEP0190 de Node (los comandos con shell van en una sola línea);
  - `.gitignore` incluye `dist/`;
  - `.claude/launch.json` sirve para la vista previa de Claude Code.
- **Verificación (navegador integrado de Claude Code):**
  - portada, catálogo y detalle;
  - reserva de 2 habitaciones (612 € con temporada baja), con login a mitad que vuelve al resumen;
  - reserva creada y pantalla de pago con cuenta atrás;
  - cancelación de una pendiente (0 €) y presupuesto de una confirmada dentro de las 72 h (156 € de penalización y 468 € de reembolso), sin cancelarla;
  - «Mis reservas» en alemán, registro con email repetido (error en el campo) y nuevo, recuperación de contraseña completa con el enlace del Buzón, 404 y vista móvil con su menú;
  - `vite build` sin errores. Después se restauraron los datos de prueba.
- **Incidencia no reproducida:** una vez, tras cambiar el idioma y la vista a móvil, el menú mostró «Entrar» con la sesión abierta. Al recargar volvió a funcionar, y 24 peticiones seguidas a `/api/me` dieron 200. Hay que estar atentos.
- **Notas para la fase 4:**
  - `LARGEST_ROOM = 4` en `RoomsStep.jsx` (capacidad del tipo más grande) está fijo: si el admin crea tipos más grandes, el servidor sigue validando bien, pero conviene leerlo de la API;
  - las notas de las habitaciones solo están en español.
- **Notas para la fase 5:** `PaymentStep.jsx` está preparado para añadir el formulario de tarjeta; tras pagar hay que llevar a una confirmación (puede reutilizarse `ReservationDetail`).

### Fase 4 · Panel de administración ✅ (30/11/2026; **pendiente de que el usuario la confirme**)
**Decisiones del usuario:** el panel va **solo en español** (los textos para clientes se editan en ES/EN/DE). Al cancelar, **el admin elige el reembolso**: el de la política o el 100 %. Un **bloqueo con reservas avisa y deja confirmar**, y esas reservas siguen en pie. Hay una **portada con el resumen del día**.

- **API (`/api/admin/*`, `auth:sanctum` + `admin`), 30 rutas:**
  - `dashboard`, `calendar` (`from`, `days` ≤ 62, `room_type_id`);
  - CRUD de `room-types`: guarda las traducciones con `updateOrCreate` y los servicios con `sync`. No se puede borrar un tipo con habitaciones o reservas;
  - `room-types/{id}/images`: `image` JPG/PNG/WebP, 4 MB como máximo y ≥ 600×400; se guarda con `store()` (nombre aleatorio) en `storage/app/public/room-types/{id}`. Además, `room-type-images/{id}/cover` y `DELETE`, que borra el archivo y pasa la portada a otra foto;
  - CRUD de `rooms`: el número es único y no se puede borrar una habitación con reservas;
  - CRUD de `amenities`: el icono tiene que estar en `AmenityRequest::ICONS`, la misma lista que `AmenityIcon.jsx`;
  - CRUD de `seasons`, que no pueden solaparse (se excluye la propia al editar). Un precio vacío se borra y ese tipo usa su precio base;
  - `date-blocks`: un **409** con `affected` si hay reservas activas; `confirm: true` bloquea igualmente;
  - `reservations` (paginado, `q` con LIKE y parámetros enlazados, `status`, `from` y `to`), `reservations/{code}` (con pagos, `allowed_transitions` y `cancellation.policy` / `cancellation.full`) y `PATCH reservations/{code}/status`;
  - `emails` y `emails/{id}`.
- **`ReservationService`:**
  - `cancelByAdmin(fullRefund)`: el admin puede cancelar en cualquier momento;
  - `changeStatus()` respeta `allowedTransitions()`;
  - **check-in y no presentado solo desde el día de llegada** (regla añadida en esta fase);
  - confirmar a mano una pendiente comprueba `roomsTakenByOthers()`.
- **`RoomTypeImage`:** la URL es relativa (`/storage/…`) para que pase por el proxy de Vite.
- **Validación:** el mensaje genérico de `unique` es neutro («:Attribute ya está en uso.») y hay uno propio para `email` («Ya existe una cuenta con ese email»).
- **Seeder:** los pagos de ejemplo llevan la fecha de la reserva (cobro) y la de la cancelación (reembolso).
- **Frontend (`src/pages/admin/`):**
  - `AdminLayout` comprueba que el usuario es admin y monta la barra superior y el menú lateral (en móvil, una fila desplazable). Además: Dashboard, Calendar (rejilla CSS propia, sin librerías), Reservations (filtros en la URL), ReservationAdmin, RoomTypesAdmin, RoomTypeForm (pestañas de idioma; validación en JS porque `required` no funciona en pestañas ocultas), RoomsAdmin, AmenitiesAdmin, SeasonsAdmin, BlocksAdmin (flujo del 409) y EmailsAdmin;
  - el buzón muestra el HTML en un `<iframe sandbox="">` con `srcDoc`;
  - `api/admin.js` manda `Accept-Language: es`; `shared.jsx` reúne las utilidades; los estilos están en `styles/admin.css`;
  - en la cabecera pública, el enlace «Panel» aparece si `user.is_admin`.
- **Tests:** `AdminTest`, con 13 tests: permisos, CRUD de tipos con 3 idiomas, borrados prohibidos, temporadas solapadas, bloqueo con 409 y confirmación, transiciones (y la regla del día de llegada), confirmar una pendiente caducada, cancelación por política o completa, búsqueda (con un intento de inyección), calendario, fotos (SVG y tamaño pequeño rechazados, portada, borrado) y buzón. **En total: 44 tests y 290 comprobaciones.**
- **Verificado en el navegador:**
  - resumen, calendario (con reservas y el bloqueo de la 205) y detalle de reserva con las dos opciones de reembolso;
  - formulario de tipo: la validación abre la pestaña del idioma con el error;
  - bloqueo con reservas afectadas, buzón con email en inglés, temporadas y reservas en móvil;
  - habitaciones: alta de la 411, borrado de la 101 rechazado y de la 411 aceptado, desactivar y reactivar la 104 (desaparece de la web pública y vuelve);
  - servicios: código repetido rechazado; alta, asignación a un tipo (sale en alemán en la web pública) y borrado;
  - foto: subida de un JPG de 1200×800, portada, uso en la web pública y borrado (el archivo desaparece);
  - `vite build` sin errores.
- **Fallos corregidos durante la verificación:**
  - `[hidden]` no ocultaba los paneles con `display: grid` (se arregló en `base.css` para toda la web);
  - las columnas del calendario eran demasiado anchas;
  - check-in posible antes de la llegada;
  - el mensaje de «único» hablaba de «cuenta» en campos que no eran el email.
- **Aviso sobre la vista previa de Claude Code:** al pararla (`preview_stop`) solo se cierra `dev.mjs` y Vite y PHP siguen ocupando los puertos 5173 y 8000. Con `Ctrl+C` en la terminal sí se cierra todo.
- **Notas para la fase 5:**
  - `PaymentStep.jsx` y `POST /api/reservations/{code}/pay`;
  - en los emails, añadir la cabecera `X-Reservation-Id` (`StoreEmailCopy::RESERVATION_HEADER`) para enlazarlos con la reserva en el buzón;
  - `cancelByAdmin()` y `cancel()` deberían enviar el email de cancelación.

### Fase 5 · Pagos y emails ✅ (30/11/2026; **pendiente de que el usuario la confirme**)
**Decisiones del usuario:** cualquier tarjeta válida (Luhn) se aprueba, salvo la **4000 0000 0000 0002**, que se rechaza. Solo hay **emails de confirmación y de cancelación**. Tras un rechazo se puede **reintentar sin límite mientras dure la retención** de 15 min.

- **Pasarela (`App\Services\Payments\FakePaymentGateway`):**
  - `charge()` y `refund()`; el reembolso va a la tarjeta del último cobro correcto;
  - la marca se detecta por el prefijo (Visa, Mastercard, American Express);
  - solo se guardan la marca y los 4 últimos dígitos, nunca el número completo ni el CVC.
- **Validación (`App\Rules\CardNumber` y `PayReservationRequest`):** Luhn, 13 a 19 dígitos, caducidad de fin de mes no pasada, y CVC de 3 dígitos (4 en American Express). Los textos están en `lang/*/payment.php`.
- **`POST /api/reservations/{code}/pay`:**
  - con `throttle:payments` (10 por minuto) y `ReservationPolicy::pay`: solo el dueño; al admin y a otros clientes se les responde 404;
  - `ReservationService::pay()` bloquea la reserva (`lockForUpdate`, así no hay dos cobros) y exige que esté pendiente y sin caducar;
  - un rechazo queda guardado como `failed` / `card_declined` y responde 422 en `errors.number`;
  - si se aprueba, la reserva pasa a `confirmed` y se envía el email.
- **Emails:**
  - `App\Mail\ReservationMail` (base: datos comunes y cabecera `X-Reservation-Id`), `ReservationConfirmed` y `ReservationCancelled` (dice si canceló el hotel o el cliente);
  - `ReservationMailer` envía con `Mail::to()->locale($reservation->locale)`; si el envío falla, se registra con `report()` y la reserva no se deshace;
  - plantillas Blade en `resources/views/emails/` (layout, partials/stay, confirmed, cancelled), con estilos en línea, tablas y todo escapado con `{{ }}`;
  - textos en `lang/*/emails.php`; fechas con el formato largo de cada idioma (`isoFormat('dddd, LL')`) e importes con `App\Support\Money`;
  - la cancelación solo manda email si la reserva estaba pagada (`confirmed_at`).
- **Frontend:**
  - `PaymentStep.jsx`: formulario con titular, número (agrupado de 4 en 4 o 4-6-5 en Amex, con la marca dentro del campo), caducidad MM/AA y CVC; autocompletado `cc-*`; validación con zod en `utils/validation/card.js` (las mismas reglas); cuenta atrás; lista de tarjetas de prueba; los errores del servidor van a su campo;
  - al pagar se va a `/mis-reservas/{code}?pagada=1`, que muestra «¡Reserva confirmada!» (paso 6).
- **Tests:** `PaymentTest`, con 9 tests: Luhn, pago correcto con email (sin el número completo guardado), rechazo y reintento, validación (incluido Amex), caducada o pagada dos veces, solo el dueño, reembolso a la misma tarjeta con email en alemán, cancelación por el hotel y pendiente cancelada sin email. **En total: 53 tests y 356 comprobaciones.**
- **Verificado en el navegador:**
  - validación en el cliente (Luhn, caducada, CVC);
  - 4000…0002 rechazada con el error en el campo, y 4242 aprobada → confirmación;
  - cancelación con reembolso completo;
  - en la base de datos: rechazo, cobro y reembolso a la misma tarjeta, sin número completo;
  - los dos emails en el Buzón, enlazados con la reserva.
- **Corregido durante la verificación:** la marca de la tarjeta salía debajo del campo y desplazaba el formulario al escribir; ahora va dentro del campo.

---

## 11. Convenciones y seguridad
- **Inyección SQL:** solo Eloquent o Query Builder con parámetros enlazados. El único SQL a mano es `CREATE DATABASE` en `InstallCommand`, con el nombre validado.
- **XSS:** React escapa por defecto. **Prohibido** usar `dangerouslySetInnerHTML`, salvo para el visor del Buzón de pruebas, y en ese caso dentro de un `<iframe sandbox>`. Blade siempre con `{{ }}`.
- **Contraseñas:** cast `hashed` (bcrypt). `role` no es asignable en masa.
- **Autorización:** `ReservationPolicy` para el cliente y `EnsureAdmin` para `/api/admin/*`.
- **Validación:** Form Requests en el servidor y zod en el cliente, con las mismas reglas.
- **Configuración:** las reglas de negocio se leen siempre de `config('hotel.*')`, nunca como números escritos en el código.
- **Importes:** en céntimos dentro de los cálculos (`PricingService::fromCents`).
- **Estilo de código:** comentarios en español y nombres de código en inglés.

---

## 12. Riesgos y pendientes abiertos
- **Fase 1:** verificada en Laragon (ver §8).
- **Laragon:** el PHP 8.3 de Laragon viene sin `zip` ni `pdo_sqlite` (`dev.mjs` detecta que falta `zip`). Si alguien tiene otro MySQL o MariaDB en el 3306, la MySQL de Laragon no arranca.
- **Git:** el repositorio está en `C:\Users\Mark` (toda la carpeta de usuario), no en el proyecto. Conviene hacer un `git init` dentro de `Web_hotel_playa`.
- **Imágenes:** los SVG ya existen (fase 3).
