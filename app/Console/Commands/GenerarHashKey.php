<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerarHashKey extends Command
{
    protected $signature = 'cpp:generar-hash-key {--show : Solo mostrar la clave, sin escribir .env}';

    protected $description = 'Genera APP_HASH_KEY (clave HMAC para buscar apoderados por documento).';

    public function handle(): int
    {
        $clave = 'base64:'.base64_encode(random_bytes(32));

        if ($this->option('show')) {
            $this->line($clave);

            return self::SUCCESS;
        }

        $env = base_path('.env');

        if (! is_file($env)) {
            $this->error('No existe el archivo .env.');

            return self::FAILURE;
        }

        $contenido = (string) file_get_contents($env);

        if (preg_match('/^APP_HASH_KEY=(.+)$/m', $contenido)) {
            $this->error('APP_HASH_KEY ya tiene un valor. Cambiarla invalida todos los documento_hash existentes; no se modificó.');

            return self::FAILURE;
        }

        $contenido = preg_match('/^APP_HASH_KEY=$/m', $contenido)
            ? preg_replace('/^APP_HASH_KEY=$/m', 'APP_HASH_KEY='.$clave, $contenido)
            : rtrim($contenido).PHP_EOL.'APP_HASH_KEY='.$clave.PHP_EOL;

        file_put_contents($env, $contenido);

        $this->info('APP_HASH_KEY generada en .env.');

        return self::SUCCESS;
    }
}
