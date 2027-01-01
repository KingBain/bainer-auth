<?php
declare(strict_types=1);

namespace SimpleSAML\Module\accessui;

use SimpleSAML\Auth\State;
use SimpleSAML\Module\multiauth\Auth\Source\MultiAuth;
use SimpleSAML\XHTML\TemplateControllerInterface;
use Twig\Environment;

final class Branding implements TemplateControllerInterface
{
    public function setUpTwig(Environment &$twig): void {}

    public function display(array &$data): void
    {
        $config = Themes::load();
        $data['accessBrand'] = $config['default'];
        $data['skin'] = $config['themes'][$config['default']];
        if (!isset($data['sources'], $data['authstate']) || !is_string($data['authstate'])) {
            return;
        }
        // Same stage as DiscoController. Never select a client from query parameters or a session-wide last login.
        $state = State::loadState($data['authstate'], MultiAuth::STAGEID, true);
        $key = self::resolve($state ?? [], $config['clients'], $config['themes'], $config['default']);
        $data['accessBrand'] = $key;
        $data['skin'] = $config['themes'][$key];
    }

    public static function resolve(array $state, array $clients, array $themes = ['velo514'=>true], string $default = 'default'): string
    {
        $id = $state['Destination']['entityid'] ?? null;
        if (!is_string($id) || $id === '' || ($state[MultiAuth::AUTHID] ?? null) !== 'riders') {
            return $default;
        }
        $key = $clients[$id] ?? null;
        return is_string($key) && isset($themes[$key]) ? $key : $default;
    }
}
