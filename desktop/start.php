<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

const LOCAL_URL = 'http://127.0.0.1:8765';

function stop(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

if (PHP_VERSION_ID < 80400 || ! extension_loaded('pdo_sqlite') || ! extension_loaded('mbstring')
    || ! extension_loaded('openssl') || ! extension_loaded('fileinfo')) {
    stop('Use PHP 8.4 ou superior, com PDO SQLite, MBString, OpenSSL e Fileinfo.');
}

$root = dirname(__DIR__);
$data = getenv('GESTAO_LOCAL_DATA') ?: dirname($root).DIRECTORY_SEPARATOR.'dados';

if (! is_dir($data) && ! mkdir($data, 0700, true)) {
    stop('Não foi possível criar a pasta de dados.');
}

$data = realpath($data);

if ($data === false) {
    stop('Não foi possível acessar a pasta de dados.');
}

$lock = fopen($data.'/app.lock', 'c');
if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
    stop('O programa já está aberto. Acesse '.LOCAL_URL.' no navegador.');
}

if (! is_file($root.'/public/build/manifest.json') || ! is_file($root.'/vendor/autoload.php')) {
    stop('Pacote incompleto. Use o pacote de distribuição com as dependências e os arquivos compilados.');
}

if (! is_dir($root.'/bootstrap/cache') && ! mkdir($root.'/bootstrap/cache', 0700, true)) {
    stop('Não foi possível preparar a pasta do programa.');
}

foreach (['storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $folder) {
    if (! is_dir($data.'/'.$folder) && ! mkdir($data.'/'.$folder, 0700, true)) {
        stop('Não foi possível preparar a pasta de dados.');
    }
}

if (! is_file($data.'/.env')) {
    $template = file_get_contents(__DIR__.'/local.env');
    $config = str_replace('APP_KEY=', 'APP_KEY=base64:'.base64_encode(random_bytes(32)), $template);
    $tempConfig = $data.'/.env.new';

    if (file_put_contents($tempConfig, $config) !== strlen($config) || ! rename($tempConfig, $data.'/.env')) {
        stop('Não foi possível salvar a configuração local.');
    }
    chmod($data.'/.env', 0600);
    fwrite(STDOUT, 'Configuração de e-mail: '.$data.DIRECTORY_SEPARATOR.'.env'.PHP_EOL);
}

$database = $data.DIRECTORY_SEPARATOR.'estoque.sqlite';
if (! is_file($database) && ! touch($database)) {
    stop('Não foi possível criar o banco de dados local.');
}

putenv('GESTAO_LOCAL_DATA='.$data);
putenv('DB_DATABASE='.$database);
putenv('DB_CONNECTION=sqlite');
putenv('APP_ENV=production');
putenv('APP_DEBUG=false');
putenv('APP_URL='.LOCAL_URL);

// The server loads its configuration from disk independently of the setup process.
$serverEnvironment = getenv();

require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$output = new ConsoleOutput;
$kernel->bootstrap();

if ($kernel->call('migrate', ['--force' => true, '--no-interaction' => true], $output) !== 0) {
    stop('Falha ao preparar o banco de dados.');
}

if (in_array('--init-only', $argv, true)) {
    exit(0);
}

if (! User::where('role', 'admin')->exists()) {
    $exit = $kernel->handle(new ArrayInput(['command' => 'estoque:admin']), $output);
    if ($exit !== 0) {
        stop('A criação do administrador é necessária na primeira abertura.');
    }
}

$address = '127.0.0.1:8765';
$socket = @stream_socket_client('tcp://'.$address, timeout: 0.3);
if ($socket) {
    fclose($socket);
    stop('A porta 8765 já está em uso. Feche a outra aplicação e abra novamente.');
}

$phpArgs = [PHP_BINARY];
if ($ini = php_ini_loaded_file()) {
    $phpArgs = [...$phpArgs, '-c', $ini];
}

if (PHP_OS_FAMILY === 'Windows') {
    $phpArgs = [
        ...$phpArgs,
        '-d', 'extension_dir='.ini_get('extension_dir'),
        '-d', 'openssl.cafile='.ini_get('openssl.cafile'),
    ];
}

$server = proc_open(
    [...$phpArgs, '-S', $address, '-t', $root.'/public', __DIR__.'/router.php'],
    [STDIN, STDOUT, STDERR],
    $pipes,
    $root,
    $serverEnvironment,
);

if (! is_resource($server)) {
    stop('Não foi possível iniciar o servidor local.');
}

register_shutdown_function(static function () use ($server): void {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
});

for ($attempt = 0; $attempt < 50; $attempt++) {
    $socket = @stream_socket_client('tcp://'.$address, timeout: 0.2);
    if ($socket) {
        fclose($socket);
        break;
    }
    if (! proc_get_status($server)['running']) {
        break;
    }
    usleep(100_000);
}

if (! $socket) {
    stop('Não foi possível acessar o servidor local.');
}

fwrite(STDOUT, 'Abra '.LOCAL_URL.' no navegador. Use Ctrl+C para fechar o sistema.'.PHP_EOL);

if (! in_array('--no-browser', $argv, true)) {
    $opener = PHP_OS_FAMILY === 'Windows'
        ? ['rundll32.exe', 'url.dll,FileProtocolHandler', LOCAL_URL]
        : ['xdg-open', LOCAL_URL];

    $browser = @proc_open($opener, [], $pipes);
    if (is_resource($browser)) {
        // The browser runs independently of the server.
        unset($browser);
    }
}

exit(proc_close($server));
