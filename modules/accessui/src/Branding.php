<?php
declare(strict_types=1);

namespace SimpleSAML\Module\accessui;

use SimpleSAML\Configuration;
use SimpleSAML\Module;
use SimpleSAML\Utils\HTTP;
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
        $settings = Configuration::getInstance();
        $key = $config['default'];
        $source = $settings->getOptionalString('accessui.source', null);
        if ($source && isset($data['sources'], $data['authstate']) && is_string($data['authstate'])) {
            // Only trust the saved MultiAuth state, never a query parameter.
            $state = State::loadState($data['authstate'], MultiAuth::STAGEID, true);
            $key = self::resolve($state ?? [], $config['clients'], $config['themes'], $key, $source);
        }
        $data['accessHome'] = (new HTTP())->getBaseURL();
        $data['accessAdmin'] = Module::getModuleURL('admin/');
        $data['accessEditor'] = Module::getModuleURL('accessui/branding');
        $data['accessAssets'] = Module::getModuleURL('accessui/assets/');
        $data['accessStyle'] = $settings->getOptionalArray('accessui.styles', [])[$key] ?? '';
        $data['accessPreview'] = $settings->getOptionalString('accessui.previewCss', '');
        $data['accessBrand'] = $key;
        $data['skin'] = $config['themes'][$key];
    }

    public static function resolve(array $state, array $clients, array $themes, string $default, string $source): string
    {
        $id = $state['Destination']['entityid'] ?? null;
        if (!is_string($id) || $id === '' || ($state[MultiAuth::AUTHID] ?? null) !== $source) {
            return $default;
        }
        $key = $clients[$id] ?? null;
        return is_string($key) && isset($themes[$key]) ? $key : $default;
    }
}
