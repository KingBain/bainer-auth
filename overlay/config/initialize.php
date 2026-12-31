<?php
declare(strict_types=1);

// Create installation secrets locally under a lock. Never overwrite partial state.
(function (string $dir): void {
    $mask = umask(0077);
    try {
        $lock = fopen($dir . '/setup.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Cannot lock private directory.');
        clearstatcache();
        if (is_file($dir . '/ready')) return;
        $write = static function (string $name, string $value) use ($dir): void {
            $file = fopen($dir . '/' . $name, 'xb');
            if (!$file || fwrite($file, $value) !== strlen($value)) throw new RuntimeException('Private setup incomplete.');
            fclose($file);
        };
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 3072]);
        if (!$key || !openssl_pkey_export($key, $pem)) throw new RuntimeException('OpenSSL key generation failed.');
        $password = bin2hex(random_bytes(20));
        $write('oidc_module.key', $pem);
        $write('oidc_module.crt', openssl_pkey_get_details($key)['key']);
        $write('salt', bin2hex(random_bytes(32)));
        $write('admin.hash', password_hash($password, PASSWORD_DEFAULT));
        $write('initial-password.txt', $password . PHP_EOL);
        $write('ready', "1\n");
    } finally {
        umask($mask);
    }
})($private);
