<?php

namespace QuackHost\Livery;

use Filament\Facades\Filament;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator;

/**
 * QuackPlane's words. design.md: a name takes capitals; everything else is a sentence, titles and buttons included.
 * Pelican writes its labels in Title Case ("Startup Command", "Make Primary", "Required for Admins Only"), so, first,
 * each of its own English lines that is a label is set as a sentence, keeping the capitals of names and of letters
 * that stand for words (Wings, Docker, SFTP, IP). Then livery's own words (resources/words.php) go over Pelican's and
 * Filament's where saying it differently gives the reader something: a concrete word for a vague one, the reader's
 * own word for Pelican's (ports, not allocations), a limit said plainly.
 */
final class Language
{
    /** Words that keep their capital inside a sentence: names, of things and of the parts of the panel. */
    private const NAMES = [
        'Admin', 'Amazon', 'Apple', 'Authentik', 'Bitbucket', 'Cloudflare', 'Crowdin', 'Discord', 'Docker', 'English',
        'Facebook', 'GitHub', 'GitLab', 'Gitlab', 'Google', 'Gravatar', 'Java', 'Laravel', 'Linux', 'MariaDB',
        'Microsoft', 'Minecraft', 'MySQL', 'Paper', 'Pelican', 'PostgreSQL', 'QuackHost', 'QuackPlane', 'Redis',
        'SQLite', 'Slack', 'Steam', 'Twitter', 'Valkey', 'Windows', 'Wings', 'I', 'Hub',
        'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday',
        'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November',
        'December',
    ];

    /** Names of more than one word, kept whole: Pelican's store of plugins and eggs is "the Plugin Hub". */
    private const PHRASES = ['Plugin Hub', 'Docker Hub', "Let's Encrypt"];

    /** Pelican's groups of lines that are messages to developers or to the console, not words on a page. */
    private const NOT_PAGES = ['validation', 'exceptions', 'commands', 'installer', 'mail'];

    /**
     * The English lines with QuackPlane's words in them, handed to the translator as if it had loaded them. Setting
     * them takes about 10 ms, so outside local development they are set once and kept in bootstrap/cache, which each
     * new image starts without (as it does Filament's caches there), and every request after reads them from it.
     */
    public static function boot(Translator $translator): void
    {
        $words = app()->isLocal() ? self::lines($translator) : self::cached($translator);

        (function () use ($words) {
            foreach ($words as $namespace => $groups) {
                foreach ($groups as $group => $lines) {
                    $this->loaded[$namespace][$group]['en'] = $lines;
                }
            }
        })->call($translator);

        // Filament writes a thing's name with capitals ("New Schedule", "Delete Node"); with the names above set as
        // words ("node"), its titles and buttons read as sentences too.
        Filament::serving(function () {
            foreach (Filament::getPanels() as $panel) {
                foreach ($panel->getResources() as $resource) {
                    $resource::titleCaseModelLabel(false);
                }
            }
        });
    }

    /**
     * Pelican's English groups with each label set as a sentence, then livery's words over them and over Filament's:
     * by namespace and group, each group whole, as the translator keeps them.
     *
     * @return array<string, array<string, array<array-key, mixed>>>
     */
    private static function lines(Translator $translator): array
    {
        $loader = $translator->getLoader();
        $words = [];

        foreach (self::pelicanGroups() as $group) {
            $lines = $loader->load('en', $group, '*');
            foreach (Arr::dot($lines) as $key => $line) {
                if (is_string($line)) {
                    Arr::set($lines, $key, self::sentence($line));
                }
            }
            $words['*'][$group] = $lines;
        }

        foreach (require plugin_path('livery', 'resources', 'words.php') as $namespace => $groups) {
            foreach ($groups as $group => $ours) {
                $lines = $words[$namespace][$group] ?? $loader->load('en', $group, $namespace);
                foreach (Arr::dot($ours) as $key => $line) {
                    Arr::set($lines, $key, $line);
                }
                $words[$namespace][$group] = $lines;
            }
        }

        return $words;
    }

    /** lines(), from bootstrap/cache once it is there, and put there when it is not. */
    private static function cached(Translator $translator): array
    {
        $path = base_path('bootstrap/cache/livery-words.php');
        if (is_file($path)) {
            return require $path;
        }

        $words = self::lines($translator);

        // Written whole under another name and then renamed, so a request running beside this one reads either no
        // file or all of it.
        $part = $path . '.' . getmypid();
        if (@file_put_contents($part, '<?php return ' . var_export($words, true) . ';' . PHP_EOL) !== false) {
            @rename($part, $path);
        }

        return $words;
    }

    /**
     * A label in Title Case as a sentence: "Startup Command" is "Startup command", "IP Address" is "IP address". A line
     * that is already a sentence, or that reads as one ("The name of the server jarfile to run the server with."), is
     * left as it is, and so is a single word. A line with plural forms ("Backup Host|Backup Hosts") is set form by form.
     */
    public static function sentence(string $line): string
    {
        if (str_contains($line, '|') && !str_contains($line, '<')) {
            return implode('|', array_map(self::sentence(...), explode('|', $line)));
        }

        if (!self::isLabel($line)) {
            return $line;
        }

        // Names of more than one word stand aside while the rest is set, each as one mark the words skip.
        $kept = [];
        foreach (self::PHRASES as $index => $phrase) {
            if (str_contains($line, $phrase)) {
                $kept["\u{E000}{$index}\u{E000}"] = $phrase;
            }
        }
        $line = strtr($line, array_flip($kept));

        $first = !str_starts_with($line, "\u{E000}");

        // A word starts after a space, a bracket or a quote; not after a letter, a placeholder's colon or a slash, so
        // "I/O" is one word.
        $line = preg_replace_callback('/(?<![\w:\'\/])[A-Z][\w\'-]*/u', function (array $match) use (&$first) {
            $word = $match[0];
            if ($first) {
                $first = false;

                // The first word keeps its capital, and only that: "Two-factor authentication".
                [$head, $tail] = array_pad(explode('-', $word, 2), 2, null);

                return $tail === null ? $word : $head . '-' . self::lower($tail);
            }

            return self::keepsCapital($word) ? $word : self::lower($word);
        }, $line);

        return strtr($line, $kept);
    }

    /** Whether a line is a label (a few words, each with a capital) rather than a sentence or a single word. */
    private static function isLabel(string $line): bool
    {
        $words = preg_split('/\s+/', trim($line), flags: PREG_SPLIT_NO_EMPTY);
        $capitals = array_filter(array_slice($words, 1), fn (string $word) => preg_match('/^[(\'"]?[A-Z]/', $word) === 1);

        return count($words) >= 2
            && count($words) <= 8
            && $capitals !== []
            && !preg_match('/[.!](\s|$)|<|\{\{/', $line);
    }

    /** "SFTP", "2FA", "IPv4", "MiB", "OAuth" and the names above keep their capitals. */
    private static function keepsCapital(string $word): bool
    {
        $bare = str_ends_with($word, "'s") ? substr($word, 0, -2) : $word;

        return in_array($word, self::NAMES, true)
            || in_array($bare, self::NAMES, true)
            || preg_match('/\d/', $word) === 1
            || preg_match('/^[A-Z]{2,}/', $word) === 1
            || preg_match('/^[A-Z][a-z]+[A-Z]/', $word) === 1;
    }

    /** "Two-Factor" is "two-factor", "E-Mail" "e-mail". */
    private static function lower(string $word): string
    {
        return implode('-', array_map(fn (string $part) => self::keepsCapital($part) ? $part : lcfirst($part), explode('-', $word)));
    }

    /** @return list<string> Pelican's English groups of lines on its pages, as "admin/node", "server/startup", "profile". */
    private static function pelicanGroups(): array
    {
        $root = lang_path('en');
        $groups = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $group = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1, -4));
            if (!in_array(explode('/', $group)[0], [...self::NOT_PAGES, 'command'], true)) {
                $groups[] = $group;
            }
        }

        sort($groups);

        return $groups;
    }

    /**
     * What sentence() changes in Pelican's lines, for reading over: "group.key: before → after", one a line.
     *
     * @return list<string>
     */
    public static function changes(Translator $translator): array
    {
        $changes = [];
        foreach (self::pelicanGroups() as $group) {
            foreach (Arr::dot([$group => $translator->getLoader()->load('en', $group, '*')]) as $key => $line) {
                if (is_string($line) && ($after = self::sentence($line)) !== $line) {
                    $changes[] = "{$key}: {$line} → {$after}";
                }
            }
        }

        return $changes;
    }
}
