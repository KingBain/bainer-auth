<?php
declare(strict_types=1);

namespace SimpleSAML\Module\accessui\Controller;

use InvalidArgumentException;
use PDO;
use SimpleSAML\Configuration;
use SimpleSAML\Database;
use SimpleSAML\Locale\Translate;
use SimpleSAML\Module;
use SimpleSAML\Module\accessui\Themes;
use SimpleSAML\Module\admin\Controller\Menu;
use SimpleSAML\Session;
use SimpleSAML\Utils\Auth;
use SimpleSAML\Utils\HTTP;
use SimpleSAML\XHTML\Template;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Twig\Markup;

final class Editor
{
    public function media(string $file): Response
    {
        if (!preg_match('/^[a-f0-9]{64}\.(png|css)$/D', $file, $match)) {
            return new Response('', 404);
        }
        $path = Themes::directory() . '/' . $file;
        if (!is_file($path)) {
            return new Response('', 404);
        }
        return new BinaryFileResponse($path, 200, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $match[1] === 'png' ? 'image/png' : 'text/css',
        ]);
    }

    public function edit(Request $request): Response
    {
        $auth = new Auth();
        $auth->requireAdmin();
        if (!$auth->isAdmin()) {
            return new Response('', 403);
        }

        $session = Session::getSessionFromRequest();
        $token = $session->getData('branding', 'token', false);
        if (!$token) {
            $token = bin2hex(random_bytes(32));
            $session->setData('branding', 'token', $token);
        }
        $catalog = Themes::load();
        $key = $request->query->get('theme', $catalog['default']);
        if (!is_string($key) || !isset($catalog['themes'][$key])) {
            return new Response('', 404);
        }
        $config = Configuration::getInstance();
        $clients = $config->getOptionalArray('accessui.applications', []);
        if ($config->getOptionalBoolean('accessui.oidc', false)) {
            $db = Database::getInstance();
            $table = $db->applyPrefix('oidc_client');
            $clients += $db->read("SELECT id, name FROM $table ORDER BY name")->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        if ($request->isMethod('POST')) {
            $input = $request->request->all();
            if (!is_string($input['csrf'] ?? null) || !hash_equals($token, $input['csrf'])) {
                return new Response('', 403);
            }
            $input['assign'] = array_intersect_key($request->request->all('assign'), $clients);
            try {
                $key = Themes::save($catalog, $key, $input, $request->files->all());
                return new RedirectResponse(Module::getModuleURL('accessui/branding', [
                    'saved' => 1, 'theme' => $key,
                ]), 303);
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }

        $t = $catalog['themes'][$key];
        $home = (new HTTP())->getBaseURL();
        $saved = $request->query->has('saved');
        $escape = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $template = new Template($config, 'branding.twig');
        ob_start();
        require dirname(__DIR__, 2) . '/views/form.php';
        $template->data['editorForm'] = new Markup(ob_get_clean(), 'UTF-8');
        $menu = new Menu();
        $menu->addOption('logout', $auth->getAdminLogoutURL(), Translate::noop('Log out'));
        return new Response($menu->insert($template)->getContents(), 200, [
            'Cache-Control' => 'no-store',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' blob:; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'",
        ]);
    }
}
