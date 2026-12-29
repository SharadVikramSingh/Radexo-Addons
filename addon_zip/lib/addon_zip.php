<?php

/** Packs the source folders of AddOns into a ZIP file. */
class addon_zip
{
    /** Files and folders that never belong into a package. */
    private const SKIP = ['.git', '.svn', '.idea', '.vscode', 'node_modules', '.DS_Store', 'Thumbs.db'];

    /**
     * Files of an AddOn.
     *
     * @return array<string, string> path in the ZIP => path on the server
     */
    public static function files(rex_addon $addon): array
    {
        $base = rtrim($addon->getPath(), '/\\');
        $directory = new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS);
        $filter = new RecursiveCallbackFilterIterator($directory, static fn (SplFileInfo $file) => !$file->isLink() && !in_array($file->getFilename(), self::SKIP, true));
        $files = [];
        foreach (new RecursiveIteratorIterator($filter) as $file) {
            if ($file->isFile()) {
                $files[$addon->getName() . '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($base) + 1))] = $file->getPathname();
            }
        }
        ksort($files);

        return $files;
    }

    /**
     * Creates the ZIP in the cache folder and returns its path. The caller deletes it.
     *
     * @param list<rex_addon> $addons
     */
    public static function create(array $addons): string
    {
        $folder = rex_path::addonCache('addon_zip');
        rex_dir::create($folder);
        $path = $folder . bin2hex(random_bytes(8)) . '.zip';
        $zip = new ZipArchive();
        if (true !== $zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL)) {
            throw new rex_exception('Could not create the ZIP file.');
        }
        $complete = true;
        foreach ($addons as $addon) {
            foreach (self::files($addon) as $name => $file) {
                $complete = is_readable($file) && $zip->addFile($file, $name) && $complete;
            }
        }
        if (!$zip->close() || !$complete) {
            rex_file::delete($path);
            throw new rex_exception('Not all files could be added to the ZIP file.');
        }

        return $path;
    }

    /** @param list<rex_addon> $addons */
    public static function fileName(array $addons): string
    {
        $name = 1 === count($addons) ? $addons[0]->getName() . '-' . $addons[0]->getVersion() : 'redaxo-addons-' . date('Y-m-d');

        return preg_replace('/[^A-Za-z0-9._-]+/', '-', $name) . '.zip';
    }
}
