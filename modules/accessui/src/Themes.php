<?php

declare(strict_types=1);

namespace SimpleSAML\Module\accessui;

use InvalidArgumentException;
use RuntimeException;
use SimpleSAML\Configuration;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class Themes
{
    public static function directory(): string
    {
        return rtrim(Configuration::getInstance()->getPathValue('accessui.storage', 'data/accessui'), '/');
    }


    public static function load(): array
    {
        $file = self::directory() . '/themes.json';
        if (is_file($file)) {
            $catalog = json_decode(file_get_contents($file), true, 32, JSON_THROW_ON_ERROR);
            // Rebase generated media saved before a domain or mount-point change.
            foreach ($catalog['themes'] as $id => $theme) {
                foreach (['css', 'logo', 'favicon', 'background'] as $field) {
                    $path = parse_url($theme[$field] ?? '', PHP_URL_PATH);
                    if (
                        is_string($path)
                        && preg_match('~/accessui/media/([a-f0-9]{64}\.(?:css|png))$~D', $path, $match)
                    ) {
                        $catalog['themes'][$id][$field] = self::mediaPath($match[1]);
                    }
                }
            }
            return $catalog;
        }
        $base = [
            'name' => 'Sign in', 'mode' => 'auto', 'accent' => '', 'colour' => '',
            'logo' => '', 'background' => '', 'favicon' => '', 'css' => '',
            'enTitle' => 'Sign in', 'frTitle' => 'Connexion',
            'enText' => 'Choose an account to continue.', 'frText' => 'Choisissez un compte pour continuer.',
        ];
        $themes = ['default' => $base];
        foreach (Configuration::getInstance()->getOptionalArray('accessui.themes', []) as $id => $values) {
            $themes[$id] = $values + $base;
        }
        return [
            'default' => 'default', 'themes' => $themes,
            'clients' => Configuration::getInstance()->getOptionalArray('accessui.clients', []),
        ];
    }


    private static function write(string $file, string $bytes): void
    {
        $temp = tempnam(self::directory(), 'tmp');
        if (
            !$temp || file_put_contents($temp, $bytes) !== strlen($bytes)
            || !rename($temp, self::directory() . '/' . $file)
        ) {
            throw new RuntimeException('Cannot write branding.');
        }
    }


    private static function asset(string $bytes, string $ext): string
    {
        $file = hash('sha256', $bytes) . '.' . $ext;
        self::write($file, $bytes);
        return self::mediaPath($file);
    }


    private static function mediaPath(string $file): string
    {
        $url = \SimpleSAML\Module::getModuleURL('accessui/media/' . $file);
        return '/' . ltrim(parse_url($url, PHP_URL_PATH), '/');
    }


    private static function image(UploadedFile $file): string
    {
        $path = $file->getPathname();
        if (!$file->isValid() || filesize($path) > 2097152) {
            throw new InvalidArgumentException('Upload failed. Maximum size is 2 MiB.');
        }
        $info = @getimagesize($path);
        if (
            !$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)
            || max($info[0], $info[1]) > 2400 || !($image = @imagecreatefromstring(file_get_contents($path)))
        ) {
            throw new InvalidArgumentException('Use a PNG or JPEG up to 2400 pixels per side.');
        }
        imagesavealpha($image, true);
        ob_start();
        imagepng($image);
        return self::asset(ob_get_clean(), 'png');
    }


    public static function save(array $data, string $key, array $input, array $files): string
    {
        $theme = $data['themes'][$key];
        $copy = trim($input['copy'] ?? '');
        if ($copy !== '') {
            if (!preg_match('/^[a-z][a-z0-9-]{0,39}$/D', $copy) || isset($data['themes'][$copy])) {
                throw new InvalidArgumentException('Use a new lowercase theme ID starting with a letter.');
            }
            $key = $copy;
        }
        foreach (['name', 'enTitle', 'frTitle', 'enText', 'frText'] as $field) {
            $value = trim($input[$field] ?? '');
            if ($value === '' || mb_strlen($value) > 300) {
                throw new InvalidArgumentException('Enter all labels in both languages (1–300 characters).');
            }
            $theme[$field] = $value;
        }
        if (!in_array($input['mode'] ?? '', ['light', 'dark', 'auto'], true)) {
            throw new InvalidArgumentException('Invalid mode.');
        }
        $theme['mode'] = $input['mode'];
        $css = '';
        foreach (['accent' => '--accent', 'colour' => 'background-color'] as $field => $property) {
            $theme[$field] = '';
            if (isset($input['use' . $field])) {
                $value = $input[$field] ?? '';
                if (!preg_match('/^#[a-f0-9]{6}$/iD', $value)) {
                    throw new InvalidArgumentException('Invalid colour.');
                }
                $theme[$field] = $value;
                $css .= "$property:$value;";
            }
        }
        $directory = self::directory();
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('Cannot create branding directory.');
        }
        foreach (['logo', 'favicon', 'background'] as $field) {
            if (isset($input['clear' . $field])) {
                $theme[$field] = '';
            }
            if (isset($files[$field])) {
                if (!$files[$field] instanceof UploadedFile) {
                    throw new InvalidArgumentException('Invalid upload.');
                }
                $theme[$field] = self::image($files[$field]);
            }
        }
        if ($theme['background']) {
            $css .= "background-image:url(" . $theme['background']
                . ");background-size:cover;background-position:center;";
        } elseif ($theme['colour']) {
            $css .= 'background-image:none;';
        }
        $theme['css'] = $css ? self::asset("body[class], .preview { $css }", 'css') : '';
        $data['themes'][$key] = $theme;
        $data['default'] = isset($input['makeDefault']) ? $key : $data['default'];
        foreach ($input['assign'] ?? [] as $id => $choice) {
            if ($choice === '') {
                unset($data['clients'][$id]);
            } elseif (isset($data['themes'][$choice])) {
                $data['clients'][$id] = $choice;
            }
        }
        self::write('themes.json', json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT));
        return $key;
    }
}
