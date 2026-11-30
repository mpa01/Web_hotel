{{-- Página de estado del backend (fase 1). Blade escapa todo lo que va entre {{ }}. --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI Hotels · Estado del backend</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; color: #23123A; background: #FFF1E8; }
        header { background: linear-gradient(115deg, #22103D 0%, #4E1757 40%, #B8295F 72%, #F27A45 100%); color: #fff; padding: 32px 5%; }
        header h1 { margin: 0 0 6px; font-size: 28px; }
        header p { margin: 0; color: #F6DCEA; }
        main { max-width: 960px; margin: 0 auto; padding: 32px 5%; display: grid; gap: 24px; }
        section { background: #fff; border-radius: 14px; padding: 20px 24px; }
        h2 { margin: 0 0 12px; font-size: 18px; }
        table { width: 100%; border-collapse: collapse; font-size: 15px; }
        th, td { text-align: left; padding: 8px 6px; border-bottom: 1px solid #EEDFE8; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        code { background: #FFF1E8; padding: 2px 6px; border-radius: 4px; }
        .ok { color: #0B7A76; font-weight: 600; }
        .error { background: #FCEDE6; color: #8A2E0B; padding: 12px 16px; border-radius: 8px; }
    </style>
</head>
<body>
<header>
    <h1>AI Hotels · Backend</h1>
    <p>Fase 1: base de datos. La web de reservas llegará en la fase 3.</p>
</header>
<main>
    @if ($ok)
        <section>
            <h2 class="ok">✓ Base de datos conectada y con datos de prueba</h2>
            <p>Reservas confirmadas próximas: <strong>{{ $upcoming }}</strong> · JSON en <code>/api/health</code></p>
        </section>

        <section>
            <h2>Tipos de habitación</h2>
            <table>
                <thead><tr><th>Tipo</th><th class="num">Capacidad</th><th class="num">Habitaciones</th><th class="num">Precio base</th></tr></thead>
                <tbody>
                @foreach ($roomTypes as $type)
                    <tr>
                        <td>{{ $type['name'] }}</td>
                        <td class="num">{{ $type['capacity'] }}</td>
                        <td class="num">{{ $type['rooms'] }}</td>
                        <td class="num">{{ number_format((float) $type['base_price'], 0, ',', '.') }} €</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section>
            <h2>Tablas</h2>
            <table>
                <thead><tr><th>Tabla</th><th>Contenido</th><th class="num">Filas</th></tr></thead>
                <tbody>
                @foreach ($counts as $row)
                    <tr><td><code>{{ $row['table'] }}</code></td><td>{{ $row['label'] }}</td><td class="num">{{ $row['rows'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </section>
    @else
        <section>
            <h2>La base de datos no responde</h2>
            <p class="error">{{ $error }}</p>
            <p>Comprueba que MySQL está arrancado en Laragon («Iniciar todo») y vuelve a ejecutar <code>npm run dev</code>.</p>
        </section>
    @endif
</main>
</body>
</html>
