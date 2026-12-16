<?php

// Lanceur local Windows. Ne charge pas les secrets du projet dans le lanceur.
if ('cli' !== PHP_SAPI) {
    exit(1);
}

chdir(dirname(__DIR__));
if (PHP_VERSION_ID < 80400) {
    fwrite(STDERR, "TechShop demande PHP 8.4 ou plus recent.\n");
    exit(1);
}
if (!is_file('vendor/autoload_runtime.php')) {
    fwrite(STDERR, "Dependances absentes. Executer composer install dans ".getcwd()."\n");
    exit(1);
}

function portOuvert(int $port): bool
{
    $socket = @fsockopen('127.0.0.1', $port, $errno, $erreur, 0.2);
    if (!$socket) {
        return false;
    }
    fclose($socket);

    return true;
}

function verifierTechShop(string $url): bool
{
    // La page de connexion fonctionne aussi avant le demarrage de la VM MySQL.
    $curl = curl_init($url.'/login');
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_PROXY => '',
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_TIMEOUT => 45,
    ]);
    $page = curl_exec($curl);
    $code = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if (200 === $code && str_contains((string) $page, 'TechShop')) {
        return true;
    }
    echo "$url/login : HTTP $code. ";
    echo $code >= 500 ? "Consulter var/log/dev.log et les erreurs PHP.\n" : "TechShop non reconnu.\n";

    return false;
}

function ouvrirTechShop(string $url): void
{
    echo "TechShop disponible sur $url/\n";
    if (!in_array('--sans-navigateur', $_SERVER['argv'], true)) {
        // URL composee exclusivement de l'adresse locale et du port numerique.
        exec('start "" '.$url.'/');
    }
}

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Activer l'extension curl de PHP.\n");
    exit(1);
}

$port = 8000;
while (portOuvert($port)) {
    $url = 'http://127.0.0.1:'.$port;
    if (verifierTechShop($url)) {
        ouvrirTechShop($url);
        exit(0);
    }
    if (++$port > 8009) {
        fwrite(STDERR, "Aucun port libre entre 8000 et 8009.\n");
        exit(1);
    }
}

$url = 'http://127.0.0.1:'.$port;
echo "Demarrage de TechShop sur $url/ ...\n";
exec('where.exe symfony 2>NUL', $chemins, $statut);
if (0 === $statut) {
    passthru('symfony serve -d --no-tls --listen-ip=127.0.0.1 --port='.$port, $statut);
    if (0 === $statut) {
        for ($i = 0; $i < 40 && !portOuvert($port); ++$i) {
            usleep(250000);
        }
    }
    if (portOuvert($port)) {
        if (!verifierTechShop($url)) {
            exit(1);
        }
        ouvrirTechShop($url);
        exit(0);
    }
}

echo "Secours PHP local. Garder cette fenetre ouverte. Ctrl+C pour arreter.\n";
$serveur = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', 'public', 'public/index.php'],
    [STDIN, STDOUT, STDERR], $pipes);
if (!is_resource($serveur)) {
    exit(1);
}
for ($i = 0; $i < 40 && !portOuvert($port) && proc_get_status($serveur)['running']; ++$i) {
    usleep(250000);
}
if (!verifierTechShop($url)) {
    proc_terminate($serveur);
    proc_close($serveur);
    exit(1);
}
ouvrirTechShop($url);
exit(proc_close($serveur));
