<x-mail-layout>
    <p>Hola, {{ $nombre }}:</p>
    <p>El Centro de Padres habilitó tu cuenta para revisar la cuota anual de tu familia y comprar los libros escolares.</p>
    <p>Para activarla, ingresa tu RUT (o documento) y crea una contraseña en este enlace:</p>
    <p><a href="{{ $url }}" style="display: inline-block; background: #1f2937; color: #ffffff; padding: 10px 16px; border-radius: 6px; text-decoration: none;">Activar mi cuenta</a></p>
    <p style="font-size: 13px; color: #6b7280;">El enlace sirve una sola vez y vence en {{ $horas }} horas. Si no esperabas este correo, ignóralo.</p>
</x-mail-layout>
