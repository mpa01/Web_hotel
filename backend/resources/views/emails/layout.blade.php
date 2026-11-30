{{--
    Plantilla base de los emails de AI Hotels.
    Los clientes de correo ignoran las hojas de estilo: todo va con estilos en línea
    y en tablas. Todo el texto se escribe con {{ }} (escapado, protección XSS).
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title')</title>
</head>
<body style="margin:0;padding:0;background:#FFF1E8;font-family:Arial,Helvetica,sans-serif;color:#23123A;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FFF1E8;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;">
                {{-- Cabecera con el degradado de atardecer --}}
                <tr>
                    <td style="background:#4E1757;background:linear-gradient(115deg,#22103D 0%,#4E1757 40%,#B8295F 72%,#F27A45 100%);padding:28px 32px;color:#ffffff;">
                        <div style="font-size:22px;font-weight:bold;letter-spacing:0.5px;">☀ AI Hotels</div>
                        <div style="font-size:13px;color:#FFB38A;text-transform:uppercase;letter-spacing:2px;margin-top:6px;">@yield('kicker')</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 32px;font-size:15px;line-height:1.6;">
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="background:#22103D;color:#F6DCEA;padding:20px 32px;font-size:12px;line-height:1.5;">
                        {{ __('emails.footer.times', ['in' => config('hotel.check_in_time'), 'out' => config('hotel.check_out_time')]) }}<br>
                        {{ __('emails.footer.demo') }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
