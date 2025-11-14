<?php

declare(strict_types=1);

namespace Config;

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Auth.php';
require_once __DIR__ . '/models/TagModel.php';

use Config\Auth;
use function Config\send_json;
use Models\TagModel;

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$scriptName = dirname($_SERVER['SCRIPT_NAME']);
$base = rtrim($scriptName, '/');
$path = $base === '/' ? $uri : preg_replace('#^' . preg_quote($base) . '#', '', $uri);
$path = trim($path, '/');

$segments = $path === '' ? [] : explode('/', $path);

// Endpoints:
// GET    /api/tags
// GET    /api/tags/{id}
// POST   /api/tags
// PUT    /api/tags/{id}
// DELETE /api/tags/{id}

Auth::requireApiKey();

$model = new TagModel();

if (count($segments) >= 2 && $segments[0] === 'api' && $segments[1] === 'tags') {
    $id = $segments[2] ?? null;
    if ($id !== null) {
        if (!ctype_digit($id)) {
            send_json(['error' => 'Invalid id'], 400);
        }
        $id = (int)$id;
    }

    switch ($method) {
        case 'GET':
            if ($id === null) {
                send_json(['data' => $model->getAll()], 200);
            } else {
                $row = $model->getById($id);
                if (!$row) send_json(['error' => 'Not found'], 404);
                send_json(['data' => $row], 200);
            }
            break;

        case 'POST':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) send_json(['error' => 'Invalid JSON'], 400);

            $validation = validateTagInput($input, false);
            if ($validation !== true) send_json(['error' => $validation], 400);

            if ($model->existsBySlug($input['slug'])) {
                send_json(['error' => 'Slug already exists'], 409);
            }

            $newId = $model->create($input);
            send_json(['message' => 'Created', 'data' => $model->getById($newId)], 201);
            break;

        case 'PUT':
            if ($id === null) send_json(['error' => 'ID required'], 400);

            $input = json_decode(file_get_contents('php://input'), true);
            if (!is_array($input)) send_json(['error' => 'Invalid JSON'], 400);

            $validation = validateTagInput($input, true);
            if ($validation !== true) send_json(['error' => $validation], 400);

            $existing = $model->getById($id);
            if (!$existing) send_json(['error' => 'Not found'], 404);

            if ($input['slug'] !== $existing['slug'] && $model->existsBySlug($input['slug'])) {
                send_json(['error' => 'Slug already exists'], 409);
            }

            $model->update($id, $input);
            send_json(['message' => 'Updated', 'data' => $model->getById($id)], 200);
            break;

        case 'DELETE':
            if ($id === null) send_json(['error' => 'ID required'], 400);
            if (!$model->getById($id)) send_json(['error' => 'Not found'], 404);
            $model->delete($id);
            send_json(['message' => 'Deleted'], 200);
            break;

        default:
            send_json(['error' => 'Method not allowed'], 405);
    }

} else {
    send_json(['error' => 'Endpoint not found'], 404);
}


function validateTagInput(array $input, bool $isUpdate): true|string {
    $name = $input['name'] ?? null;
    $slug = $input['slug'] ?? null;

    if (!$isUpdate) {
        if ($name === null || $slug === null) {
            return 'Missing required fields: name, slug';
        }
    }

    if ($name !== null) {
        if (!is_string($name) || trim($name) === '') return 'Invalid name';
        if (mb_strlen($name) > 100) return 'Name too long';
    }

    if ($slug !== null) {
        if (!is_string($slug) || trim($slug) === '') return 'Invalid slug';
        if (mb_strlen($slug) > 100) return 'Slug too long';
        if (!preg_match('#^[a-z0-9-]+$#', $slug)) return 'Slug must contain lowercase letters, numbers, hyphens only';
    }

    return true;
}
