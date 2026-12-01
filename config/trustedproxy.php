<?php

return [

    /*
    | Proxies de confianza (Cloudflare Tunnel, Tailscale Serve, reverse proxy).
    | Se lee aquí y no con env() en bootstrap/app.php: en las peticiones web
    | el middleware se configura antes de cargar el .env, y el valor llegaba
    | vacío. Vacío = no confiar en X-Forwarded-* (nadie puede falsear la IP).
    | Ejemplos: "172.16.0.0/12" (red de Docker), "10.0.0.5,10.0.0.6".
    */
    'proxies' => env('TRUSTED_PROXIES') ?: null,

];
