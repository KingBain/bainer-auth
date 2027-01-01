<?php
declare(strict_types=1);

namespace SimpleSAML\Module\accessui;

use SimpleSAML\Auth\State;
use SimpleSAML\Configuration;
use SimpleSAML\Module\multiauth\Auth\Source\MultiAuth;
use SimpleSAML\XHTML\TemplateControllerInterface;
use Twig\Environment;

final class Branding implements TemplateControllerInterface
{
    public function setUpTwig(Environment &$twig): void {}

    public function display(array &$data): void
    {
        $data['accessBrand'] = 'default';
        if (!isset($data['sources'], $data['authstate']) || !is_string($data['authstate'])) {
            return;
        }
        // Same stage as DiscoController. Never select a client from query parameters or a session-wide last login.
        $state = State::loadState($data['authstate'], MultiAuth::STAGEID, true);
        $clients = Configuration::getInstance()->getOptionalArray('accessui.clients', []);
        $data['accessBrand'] = self::resolve($state ?? [], $clients);
    }

    public static function resolve(array $state, array $clients): string
    {
        $id = $state['Destination']['entityid'] ?? null;
        if (!is_string($id) || $id === '' || ($state[MultiAuth::AUTHID] ?? null) !== 'riders') {
            return 'default';
        }
        return ($clients[$id] ?? null) === 'velo514' ? 'velo514' : 'default';
    }
}
