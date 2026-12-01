<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/*
| Ejecuta docker/backup.sh de verdad (dentro del contenedor app, que tiene
| mysqldump y age) contra la base de pruebas, con un par de claves age
| generado para el test y un directorio temporal.
*/

beforeEach(function () {
    $this->dir = storage_path('framework/testing/respaldos-'.uniqid());
    File::ensureDirectoryExists($this->dir);

    Process::run(['age-keygen', '-o', $this->dir.'/clave.txt'])->throw();
    $this->publica = trim(Process::run(['age-keygen', '-y', $this->dir.'/clave.txt'])->throw()->output());

    $this->env = [
        'BACKUP_DIR' => $this->dir,
        'BACKUP_AGE_RECIPIENT' => $this->publica,
        'BACKUP_RETENTION_DAYS' => '30',
        'DB_HOST' => config('database.connections.mysql.host'),
        'DB_PORT' => (string) config('database.connections.mysql.port'),
        'DB_DATABASE' => config('database.connections.mysql.database'),
        'DB_USERNAME' => config('database.connections.mysql.username'),
        'DB_PASSWORD' => config('database.connections.mysql.password'),
    ];
});

afterEach(function () {
    File::deleteDirectory($this->dir);
});

test('§12: el respaldo queda comprimido y cifrado con age, y se puede restaurar el SQL', function () {
    $resultado = Process::env($this->env)->run(['bash', base_path('docker/backup.sh')]);
    expect($resultado->successful())->toBeTrue($resultado->errorOutput());

    $archivos = glob($this->dir.'/cpp-*.sql.gz.age');
    expect($archivos)->toHaveCount(1);

    // El archivo cifrado no es legible como SQL.
    expect(file_get_contents($archivos[0]))->not->toContain('CREATE TABLE');

    // Descifrado con la clave privada, es un dump válido.
    $sql = Process::run('age -d -i '.escapeshellarg($this->dir.'/clave.txt').' '.escapeshellarg($archivos[0]).' | gunzip')->throw()->output();
    expect($sql)->toContain('CREATE TABLE `pagos`')->toContain('CREATE TABLE `auditoria`');
});

test('el respaldo rota los archivos de más de 30 días', function () {
    $viejo = $this->dir.'/cpp-20000101-000000.sql.gz.age';
    $reciente = $this->dir.'/cpp-20990101-000000.sql.gz.age';
    File::put($viejo, 'x');
    File::put($reciente, 'x');
    touch($viejo, now()->subDays(31)->timestamp);

    Process::env($this->env)->run(['bash', base_path('docker/backup.sh')])->throw();

    expect(file_exists($viejo))->toBeFalse()
        ->and(file_exists($reciente))->toBeTrue();
});

test('sin clave pública el respaldo se niega a escribir un archivo sin cifrar', function () {
    $resultado = Process::env(['BACKUP_AGE_RECIPIENT' => ''] + $this->env)->run(['bash', base_path('docker/backup.sh')]);

    expect($resultado->failed())->toBeTrue()
        ->and(glob($this->dir.'/cpp-*'))->toBeEmpty();
});
