<?php
declare(strict_types=1);

// Apply only to the pinned upstream build. Fail closed on upstream changes.
$path = $argv[1];
// Remove the prefix from both generated links and Symfony's reconstructed request.
$result = str_replace([" . 'module.php/' . ", " . 'module.php'"], [' . ', ''], file_get_contents($path), $count);
if ($count !== 3 || !file_put_contents($path, $result)) {
    throw new RuntimeException('Review SSP module URL generation.');
}
