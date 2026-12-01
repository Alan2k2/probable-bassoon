<?php
declare(strict_types=1);

namespace Cms;

use PDO;

final class Pages
{
    public function __construct(private readonly PDO $db) {}

    public function list(bool $publishedOnly): array
    {
        $sql = 'SELECT id, slug, title, published FROM pages';
        if ($publishedOnly) {
            $sql .= ' WHERE published = 1';
        }
        return $this->db->query($sql . ' ORDER BY id DESC')->fetchAll();
    }

    public function published(string $slug): array|false
    {
        $query = $this->db->prepare('SELECT slug, title, body FROM pages WHERE slug = ? AND published = 1');
        $query->execute([$slug]);
        return $query->fetch();
    }

    public function find(int $id): array|false
    {
        $query = $this->db->prepare('SELECT * FROM pages WHERE id = ?');
        $query->execute([$id]);
        return $query->fetch();
    }

    public function save(int $actor, int $id, string $slug, string $title, string $body, bool $published): int
    {
        $this->db->beginTransaction();
        try {
            $fields = [$slug, $title, $body, (int) $published];
            if ($id === 0) {
                $this->db->prepare('INSERT INTO pages (slug, title, body, published) VALUES (?, ?, ?, ?)')->execute($fields);
                $id = (int) $this->db->lastInsertId();
            } else {
                $this->db->prepare('UPDATE pages SET slug = ?, title = ?, body = ?, published = ? WHERE id = ?')
                    ->execute([...$fields, $id]);
            }
            $this->db->prepare('INSERT INTO audit_log (actor_id, action, subject) VALUES (?, ?, ?)')
                ->execute([$actor, $published ? 'page.published' : 'page.draft_saved', (string) $id]);
            $this->db->commit();
            return $id;
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
