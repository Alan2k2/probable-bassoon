<?php
declare(strict_types=1);

namespace Cms;

use PDOException;
use Throwable;

final class Kernel
{
    public function __construct(private readonly string $root) {}

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (!in_array($method, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            Http::error(405, 'Method not allowed.');
        }

        if ($path === '/healthz' && $method === 'GET') {
            $db = Database::connect();
            foreach (['users', 'pages', 'login_limits', 'audit_log'] as $table) {
                $db->query("SELECT 1 FROM {$table} LIMIT 0");
            }
            Http::error(200, 'OK');
        }

        if ($path === '/admin' || (is_string($path) && str_starts_with($path, '/admin/'))) {
            $db = Database::connect();
            $this->admin($method, $path, new Auth($db), new Pages($db));
            return;
        }

        if ($method !== 'GET') {
            Http::error(404, 'Page not found.');
        }
        if ($path === '/api/pages') {
            $this->json((new Pages(Database::connect()))->list(true));
            return;
        }
        if (is_string($path) && preg_match('~^/api/pages/([a-z0-9-]{1,100})$~D', $path, $match)) {
            $page = (new Pages(Database::connect()))->published($match[1]);
            if (!$page) {
                http_response_code(404);
            }
            $this->json($page ?: ['error' => 'Page not found.']);
            return;
        }

        if ($path === '/') {
            $extensions = new Extensions($this->root);
            $site = $extensions->filter('site.title', Config::get('CMS_SITE_NAME', 'Bassoon CMS'));
            $extensions->render('index', ['site' => $site, 'pages' => (new Pages(Database::connect()))->list(true)]);
            return;
        }
        if (is_string($path) && preg_match('~^/p/([a-z0-9-]{1,100})$~D', $path, $match)) {
            $page = (new Pages(Database::connect()))->published($match[1]);
            if ($page) {
                $extensions = new Extensions($this->root);
                $extensions->render('page', [
                    'site' => $extensions->filter('site.title', Config::get('CMS_SITE_NAME', 'Bassoon CMS')),
                    'page' => $page,
                ]);
                return;
            }
        }
        Http::error(404, 'Page not found.');
    }

    private function json(array $data): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_THROW_ON_ERROR);
    }

    private function admin(string $method, string $path, Auth $auth, Pages $pages): void
    {
        if ($path === '/admin/login') {
            $error = '';
            if ($method === 'POST') {
                $auth->checkToken();
                if ($auth->login(strtolower(trim(Http::field('email'))), Http::field('password'), $_SERVER['REMOTE_ADDR'] ?? 'unknown')) {
                    Http::redirect('/admin');
                }
                http_response_code(401);
                $error = 'The email or password is incorrect.';
            }
            $this->view('login', ['csrf' => $auth->token(), 'error' => $error]);
            return;
        }

        $actor = $auth->actor();
        if ($actor === null) {
            Http::redirect('/admin/login');
        }
        if ($method === 'POST') {
            $auth->checkToken();
        }
        if ($path === '/admin/logout' && $method === 'POST') {
            $auth->reset();
            Http::redirect('/admin/login');
        }
        if ($path === '/admin' && $method === 'GET') {
            $this->view('dashboard', ['csrf' => $auth->token(), 'pages' => $pages->list(false)]);
            return;
        }
        if ($path !== '/admin/edit') {
            Http::error(404, 'Page not found.');
        }

        $rawId = $_GET['id'] ?? '0';
        $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $page = $id === 0 ? ['slug' => '', 'title' => '', 'body' => '', 'published' => 0] : ($id === false ? false : $pages->find($id));
        if (!$page) {
            Http::error(404, 'Page not found.');
        }

        $error = '';
        if ($method === 'POST') {
            $page = [
                'slug' => trim(Http::field('slug')),
                'title' => trim(Http::field('title')),
                'body' => Http::field('body'),
                'published' => Http::field('published') === '1',
            ];
            if (Http::field('action') === 'ai') {
                $brief = trim(Http::field('brief'));
                if ($brief === '' || strlen($brief) > 2000 || !preg_match('//u', $brief)) {
                    $error = 'Enter a valid AI brief of up to 2,000 bytes.';
                } else {
                    try {
                        $page['body'] = (new Ai())->draft($brief);
                        $page['published'] = false;
                    } catch (Throwable) {
                        $error = 'AI drafting is temporarily unavailable.';
                    }
                }
            } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $page['slug'])
                || strlen($page['slug']) > 100 || $page['title'] === '' || strlen($page['title']) > 200
                || strlen($page['body']) > 60000 || !preg_match('//u', $page['title'] . $page['body'])) {
                http_response_code(422);
                $error = 'Use a lowercase hyphenated slug, a title of up to 200 bytes, and a body of up to 60,000 bytes.';
            } else {
                try {
                    $saved = $pages->save($actor, $id, $page['slug'], $page['title'], $page['body'], $page['published']);
                    Http::redirect('/admin/edit?id=' . $saved);
                } catch (PDOException $failure) {
                    if (($failure->errorInfo[1] ?? null) !== 1062) {
                        throw $failure;
                    }
                    http_response_code(409);
                    $error = 'That slug is already in use.';
                }
            }
        }
        $this->view('edit', ['csrf' => $auth->token(), 'id' => $id, 'page' => $page, 'error' => $error]);
    }

    private function view(string $view, array $data): void
    {
        require $this->root . '/src/views/admin.php';
    }
}
