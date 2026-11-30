<!DOCTYPE html>
<html lang="es-CL">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1f2937; background: #f3f4f6; margin: 0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border-radius: 8px; padding: 24px;">
        <p style="font-weight: bold; margin-top: 0;">{{ config('app.name') }}</p>
        {{ $slot }}
        <hr style="border: none; border-top: 1px solid #e5e7eb; margin: 24px 0;">
        <p style="font-size: 12px; color: #6b7280;">
            Responsable del tratamiento de datos: {{ config('cpp.responsable.nombre') }} · {{ config('cpp.responsable.email') }}
        </p>
    </div>
</body>
</html>
