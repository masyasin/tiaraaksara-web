<?php

declare(strict_types=1);

namespace App\Domain\Ops;

use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Throwable;

/**
 * Daftar berkas rilis beserta hash-nya (SEC-018). Dibuat saat build, lalu
 * dibandingkan dengan isi server.
 */
final class FileManifest
{
    /** Folder rilis yang isinya tidak berubah setelah dipasang. */
    public const DIRECTORIES = [
        'app', 'bootstrap', 'config', 'database', 'deploy', 'lang', 'public', 'resources', 'routes', 'vendor',
    ];

    public const ROOT_FILES = ['artisan', 'composer.json', 'composer.lock'];

    public const UNREADABLE = 'unreadable';

    /** Ditulis server setelah rilis; diperiksa dengan aturan tersendiri. */
    private const EXCLUDED = ['bootstrap/cache', 'public/storage', 'public/hot'];

    public function __construct(private readonly string $base) {}

    /**
     * @return array<string, string> path relatif => sha256
     */
    public function build(): array
    {
        $files = [];

        foreach (self::ROOT_FILES as $file) {
            if (is_file($this->base.'/'.$file)) {
                $files[$file] = self::hashFile($this->base.'/'.$file);
            }
        }

        foreach (self::DIRECTORIES as $directory) {
            foreach ($this->walk($directory, self::EXCLUDED) as $path => $file) {
                $files[$path] = $this->hash($file);
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Hash isi `bootstrap/cache`. Folder itu di luar manifest rilis karena baru
     * terisi oleh `optimize` di server; deploy menyegelnya sesudah itu.
     *
     * @return array<string, string> path relatif => sha256
     */
    public function cache(): array
    {
        $files = [];

        foreach ($this->walk('bootstrap/cache') as $path => $file) {
            $files[$path] = $this->hash($file);
        }

        ksort($files);

        return $files;
    }

    /**
     * Berkas di bawah satu folder, tanpa mengikuti symlink.
     *
     * @param  list<string>  $excluded
     * @return iterable<string, SplFileInfo>
     */
    public function walk(string $directory, array $excluded = []): iterable
    {
        $root = $this->base.'/'.$directory;

        if (! is_dir($root)) {
            return;
        }

        $filter = new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            fn (SplFileInfo $file): bool => ! in_array($this->relative($file), $excluded, true),
        );

        /** @var SplFileInfo $file */
        foreach (new RecursiveIteratorIterator($filter) as $file) {
            yield $this->relative($file) => $file;
        }
    }

    /** Tautan (termasuk junction Windows) dicatat sebagai tautan, tidak diikuti. */
    private function hash(SplFileInfo $file): string
    {
        if ($file->isLink() || ! $file->isFile()) {
            return 'link:'.($file->isLink() ? $file->getLinkTarget() : '?');
        }

        return self::hashFile($file->getPathname());
    }

    /**
     * Berkas yang tak terbaca menjadi temuan sendiri; satu berkas tidak boleh
     * menghentikan pemeriksaan yang lain.
     */
    public static function hashFile(string $path): string
    {
        try {
            $hash = hash_file('sha256', $path);
        } catch (Throwable) {
            return self::UNREADABLE;
        }

        return $hash === false ? self::UNREADABLE : $hash;
    }

    private function relative(SplFileInfo $file): string
    {
        return ltrim(substr(str_replace('\\', '/', $file->getPathname()), strlen(str_replace('\\', '/', $this->base))), '/');
    }
}
