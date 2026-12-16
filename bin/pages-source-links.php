<?php

declare(strict_types=1);

/**
 * Points the relative links of docs/*.md whose target Pages does not publish at that file on GitHub.
 *
 * Unpublished means outside docs/, or under a path in the exclude list of docs/_config.yml.
 * Rewrites docs/ in place, so run it only on a checkout about to be built, as the Pages workflow does.
 */

chdir(dirname(__DIR__));

set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$sourceUrl = rtrim($argv[1] ?? '', '/');
if ($sourceUrl === '') {
    fwrite(STDERR, "Usage: php bin/pages-source-links.php https://github.com/<owner>/<repo>/blob/<branch>\n");

    exit(1);
}

$excluded = excludedPaths((string) file_get_contents('docs/_config.yml'));
$rewritten = 0;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator('docs', FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = $file->getPathname();
    if ($file->getExtension() !== 'md' || ! isPublished(substr($path, strlen('docs/')), $excluded)) {
        continue;
    }

    $markdown = (string) file_get_contents($path);
    $linked = sourceLinks($markdown, dirname($path), $excluded, $sourceUrl, $rewritten);
    if ($linked === $markdown) {
        continue;
    }

    file_put_contents($path, $linked);
}

fwrite(STDOUT, "Pointed {$rewritten} links at {$sourceUrl}\n");

/** @return list<string> */
function excludedPaths(string $config): array
{
    if (! preg_match('/^exclude:\R((?:[ \t]+-.*\R?)+)/m', $config, $block)) {
        return [];
    }

    preg_match_all('/^[ \t]+-[ \t]*(.+?)[ \t]*$/m', $block[1], $items);

    return array_map(static fn (string $item): string => trim($item, '\'"/'), $items[1]);
}

/** @param list<string> $excluded */
function isPublished(string $docsPath, array $excluded): bool
{
    foreach (explode('/', $docsPath) as $segment) {
        if ($segment !== '' && $segment[0] === '.') {
            return false;
        }
    }

    foreach ($excluded as $path) {
        if ($docsPath === $path || str_starts_with($docsPath, $path . '/')) {
            return false;
        }
    }

    return true;
}

/** @param list<string> $excluded */
function sourceLinks(string $markdown, string $dir, array $excluded, string $sourceUrl, int &$rewritten): string
{
    $lines = preg_split('/(?<=\n)/', $markdown) ?: [];
    $fence = null;
    foreach ($lines as $i => $line) {
        if ($fence !== null) {
            // A fence closes only on a bare run of its own character at least as long as the opening one.
            if (preg_match('/^[ \t]*' . preg_quote($fence[0], '/') . '{' . strlen($fence) . ',}[ \t]*\R?$/', $line)) {
                $fence = null;
            }

            continue;
        }

        if (preg_match('/^[ \t]*(`{3,}|~{3,})/', $line, $open)) {
            $fence = $open[1];

            continue;
        }

        // A code span is matched first so that a link written inside one stays as written.
        $lines[$i] = (string) preg_replace_callback(
            '/`[^`]*`|\]\(([^)\s]+)((?:\s+"[^"]*")?)\)/',
            static function (array $m) use ($dir, $excluded, $sourceUrl, &$rewritten): string {
                if (! isset($m[1])) {
                    return $m[0];
                }

                $url = sourceUrl($m[1], $dir, $excluded, $sourceUrl);
                if ($url === null) {
                    return $m[0];
                }

                $rewritten++;

                return '](' . $url . $m[2] . ')';
            },
            $line,
        );
    }

    return implode('', $lines);
}

/** @param list<string> $excluded */
function sourceUrl(string $target, string $dir, array $excluded, string $sourceUrl): string|null
{
    if (preg_match('#^([a-z][a-z0-9+.-]*:|/|\#)#i', $target)) {
        return null;
    }

    $cut = strcspn($target, '?#');
    $path = substr($target, 0, $cut);
    if ($path === '') {
        return null;
    }

    $segments = [];
    foreach (explode('/', $dir . '/' . $path) as $segment) {
        if ($segment === '..') {
            if ($segments === []) {
                return null;
            }

            array_pop($segments);
        } elseif ($segment !== '.' && $segment !== '') {
            $segments[] = $segment;
        }
    }

    $repoPath = implode('/', $segments) . (str_ends_with($path, '/') ? '/' : '');
    $inDocs = $repoPath === 'docs' || str_starts_with($repoPath, 'docs/');
    if ($inDocs && isPublished(substr($repoPath, strlen('docs/')), $excluded)) {
        return null;
    }

    return $sourceUrl . '/' . $repoPath . substr($target, $cut);
}
