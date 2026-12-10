<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Setting;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Texts of the public website that the admin changes in Admin → Site texts.
 *
 * The views keep their English text in __() calls and the Farsi translations
 * stay in lang/fa.json. The admin's changes are saved as overrides per
 * language and laid over those when Laravel loads its JSON translations
 * (see SiteTextLoader), so every __() call on the site returns them.
 */
class SiteTexts
{
    public const KEY = 'site.texts';

    /** @var array<string, array<string, string>> Language files already read, by path. */
    private static array $files = [];

    public const CONTACT_KEY = 'site.contact';

    /**
     * Contact details shown on the Contact page: field => label.
     */
    public const CONTACT_FIELDS = [
        'email' => 'Email',
        'phone' => 'Phone',
        'address' => 'Address (English)',
        'address_fa' => 'Address (Farsi)',
        'instagram' => 'Instagram',
    ];

    /**
     * Pages of the website and the files their texts are read from, in the
     * order the admin sees them. A text used on several pages is listed once,
     * under the first page it appears on; changing it changes it everywhere.
     *
     * @var array<string, array{label: string, help?: string, files: array<int, string>, extra?: array<string, string>}>
     */
    public const PAGES = [
        'home' => [
            'label' => 'Home page',
            'files' => ['resources/views/site/home.blade.php'],
        ],
        'steps' => [
            'label' => 'How a competition works',
            'help' => 'The four steps on the home page and the About page.',
            'files' => ['resources/views/components/site/competition-steps.blade.php'],
        ],
        'competitions' => [
            'label' => 'Competitions',
            'help' => 'The list of competitions and the competition status labels. Each competition’s own title, brief and dates are changed in Admin → Competitions.',
            'files' => [
                'resources/views/site/competitions/index.blade.php',
                'resources/views/site/competitions/_card.blade.php',
                'app/Enums/CompetitionStatus.php',
            ],
        ],
        'competition' => [
            'label' => 'Competition page',
            'files' => ['resources/views/site/competitions/show.blade.php'],
        ],
        'about' => [
            'label' => 'About us',
            'files' => ['resources/views/site/about.blade.php'],
        ],
        'contact' => [
            'label' => 'Contact',
            'files' => ['resources/views/site/contact.blade.php'],
            'extra' => ContactMessage::TOPICS,
        ],
        'layout' => [
            'label' => 'Menu, footer and page titles',
            'files' => [
                'resources/views/components/site/header.blade.php',
                'resources/views/components/site/footer.blade.php',
                'resources/views/components/site/logo.blade.php',
                'resources/views/components/site/locale-switch.blade.php',
                'resources/views/layouts/site.blade.php',
            ],
        ],
        'account' => [
            'label' => 'Log in and register',
            'files' => [
                'resources/views/pages/auth/*.blade.php',
                'resources/views/layouts/auth/*.blade.php',
            ],
        ],
        'projects' => [
            'label' => 'Projects',
            'help' => 'Only seen while projects are shown on the website (Content → Projects).',
            'files' => [
                'resources/views/site/projects/index.blade.php',
                'resources/views/site/projects/show.blade.php',
                'resources/views/components/site/project-card.blade.php',
            ],
        ],
    ];

    /**
     * Texts nobody sees on the site: the hidden spam-trap field and the admin's preview badge.
     */
    public const IGNORE = ['Leave this field empty', 'Preview — not published yet'];

    /**
     * Every editable text, by page.
     *
     * @return array<string, array{label: string, help: ?string, keys: array<int, string>}>
     */
    public static function pages(): array
    {
        $seen = [];
        $pages = [];

        foreach (self::PAGES as $id => $page) {
            $keys = [];

            foreach ($page['files'] as $pattern) {
                foreach (glob(base_path($pattern)) ?: [] as $file) {
                    array_push($keys, ...static::scan(File::get($file)));
                }
            }

            $keys = array_values(array_diff(
                array_unique([...$keys, ...array_values($page['extra'] ?? [])]),
                array_keys($seen),
                self::IGNORE,
            ));
            $seen += array_fill_keys($keys, true);

            $pages[$id] = ['label' => $page['label'], 'help' => $page['help'] ?? null, 'keys' => $keys];
        }

        return $pages;
    }

    /**
     * The English texts passed to __() in a view or class.
     *
     * @return array<int, string>
     */
    public static function scan(string $source): array
    {
        preg_match_all(
            '/(?<![\w$>:])__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\$]|\\\\.)*)")\s*[,)]/s',
            $source,
            $matches,
            PREG_SET_ORDER,
        );

        $keys = array_map(
            fn (array $match) => isset($match[2])
                ? stripcslashes($match[2])
                : strtr($match[1], ['\\\\' => '\\', "\\'" => "'"]),
            $matches,
        );

        return array_values(array_unique(array_filter($keys, fn ($key) => trim($key) !== '')));
    }

    /**
     * Short id for a text, safe to use in form field names.
     */
    public static function id(string $key): string
    {
        return substr(md5($key), 0, 12);
    }

    /**
     * Placeholders such as :date that the site fills in, so must stay in the text.
     *
     * @return array<int, string>
     */
    public static function placeholders(string $key): array
    {
        preg_match_all('/:([A-Za-z_]+)/', $key, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * The texts from the language files: English is the key itself, so only
     * other languages have lines.
     *
     * @return array<string, string>
     */
    public static function defaults(string $locale): array
    {
        $path = lang_path($locale.'.json');

        if ($locale === 'en' || ! is_file($path)) {
            return [];
        }

        return static::$files[$path] ??= json_decode(File::get($path), true) ?: [];
    }

    /**
     * The original text of a key in a language, before any change.
     */
    public static function original(string $key, string $locale): string
    {
        return $locale === 'en' ? $key : (static::defaults($locale)[$key] ?? '');
    }

    /**
     * The admin's changes: locale => [English key => text].
     *
     * @return array<string, array<string, string>>
     */
    public static function overrides(): array
    {
        try {
            $value = Setting::get(self::KEY);
        } catch (Throwable) {
            // No database yet (e.g. before the first migration): the files alone.
            return [];
        }

        return is_array($value) ? $value : [];
    }

    /**
     * Lay the admin's changes over the JSON lines Laravel loaded for a locale.
     *
     * @param  array<string, string>  $lines
     * @return array<string, string>
     */
    public static function apply(string $locale, array $lines): array
    {
        $overrides = static::overrides();

        $lines = array_replace($lines, array_filter($overrides[$locale] ?? [], filled(...)));

        // A changed English text shows in other languages too until it has a translation there.
        if ($locale !== 'en') {
            foreach (array_filter($overrides['en'] ?? [], filled(...)) as $key => $text) {
                $lines[$key] ??= $text;
            }
        }

        return $lines;
    }

    /**
     * @param  array<string, array<string, string>>  $overrides
     */
    public static function save(array $overrides): void
    {
        $clean = [];

        foreach (array_keys(Locale::supported()) as $locale) {
            $clean[$locale] = array_filter(
                $overrides[$locale] ?? [],
                fn ($text, $key) => is_string($key) && is_string($text) && trim($text) !== '',
                ARRAY_FILTER_USE_BOTH,
            );
        }

        Setting::put(self::KEY, $clean);

        // Texts already loaded in this request must not hide the change.
        app('translator')->setLoaded([]);
    }

    /**
     * Contact details: the admin's, or those in .env until the admin saves some.
     *
     * @return array<string, string|null>
     */
    public static function contact(): array
    {
        $saved = Setting::get(self::CONTACT_KEY);
        $contact = config('chareharch.contact');

        return array_intersect_key(
            is_array($saved) ? array_replace($contact, $saved) : $contact,
            self::CONTACT_FIELDS,
        );
    }

    /**
     * @param  array<string, mixed>  $contact
     */
    public static function saveContact(array $contact): void
    {
        Setting::put(self::CONTACT_KEY, array_map(
            fn ($field) => trim((string) ($contact[$field] ?? '')),
            array_combine(array_keys(self::CONTACT_FIELDS), array_keys(self::CONTACT_FIELDS)),
        ));
    }
}
