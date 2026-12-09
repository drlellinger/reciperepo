<?php
declare(strict_types=1);

namespace Recipe;

use RuntimeException;

final class PageRepository
{
    /**
     * Das Verzeichnis wird erst beim ersten Speichern angelegt: Die Seiten werden für die
     * Navigation bei jedem Aufruf gelesen, und ohne Seiten soll dabei nichts geschrieben werden.
     */
    public function __construct(
        private readonly string $directory,
        private readonly PageValidator $validator = new PageValidator(),
        private readonly Slugger $slugger = new Slugger(),
    ) {
    }

    /**
     * @return list<array{slug: string, yaml: string, page: array, modifiedAt: int}> nach Titel sortiert
     */
    public function all(): array
    {
        $pages = [];
        foreach (glob($this->directory . '/*.yaml') ?: [] as $path) {
            $pages[] = $this->load(basename($path, '.yaml'), $path);
        }
        usort($pages, static fn (array $left, array $right): int => strnatcasecmp($left['page']['title'], $right['page']['title']));

        return $pages;
    }

    /**
     * @return array<string, list<array{slug: string, title: string}>> Menü => Links, nach Titel sortiert
     */
    public function menus(): array
    {
        $menus = array_fill_keys(PageValidator::MENUS, []);
        foreach ($this->all() as $item) {
            foreach ($this->validator->menus($item['page']) as $menu) {
                $menus[$menu][] = ['slug' => $item['slug'], 'title' => $item['page']['title']];
            }
        }

        return $menus;
    }

    public function find(string $slug): ?array
    {
        $path = $this->path($slug);
        return is_file($path) ? $this->load($slug, $path) : null;
    }

    public function save(string $contents, array $page): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0750, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Das Seitenverzeichnis konnte nicht angelegt werden.');
        }

        $slug = $this->slugger->slug($page['title']);
        $temporaryPath = tempnam($this->directory, '.page-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Eine temporäre Seitendatei konnte nicht angelegt werden.');
        }

        try {
            if (file_put_contents($temporaryPath, $contents, LOCK_EX) !== strlen($contents)) {
                throw new RuntimeException('Die Seite konnte nicht vollständig gespeichert werden.');
            }
            chmod($temporaryPath, 0640);
            if (!rename($temporaryPath, $this->path($slug))) {
                throw new RuntimeException('Die Seite konnte nicht gespeichert werden.');
            }
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }

        return $slug;
    }

    public function delete(string $slug): bool
    {
        $path = $this->path($slug);
        return is_file($path) && unlink($path);
    }

    private function load(string $slug, string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('Eine Seitendatei konnte nicht gelesen werden.');
        }

        return [
            'slug' => $slug,
            'yaml' => $contents,
            'page' => $this->validator->parse($contents),
            'modifiedAt' => (int) filemtime($path),
        ];
    }

    private function path(string $slug): string
    {
        if (!preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $slug)) {
            throw new RuntimeException('Ungültiger Seitenname.');
        }

        return $this->directory . '/' . $slug . '.yaml';
    }
}
