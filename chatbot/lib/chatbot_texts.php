<?php

/** Texts of the website, read from the sections of all public pages. */
class chatbot_texts
{
    private const PIECE = 1500;

    /** @return list<array{article: rex_article, values: list<string>}> */
    private static function sections(int $clang): array
    {
        $columns = implode(', ', array_map(static fn (int $i) => 'value' . $i, range(1, 20)));
        $sections = [];
        $public = [];
        $rows = rex_sql::factory()->getArray("SELECT article_id, $columns FROM " . rex::getTable('article_slice') . ' WHERE clang_id = ? AND revision = 0 AND status = 1 ORDER BY article_id, ctype_id, priority', [$clang]);
        foreach ($rows as $row) {
            $article = rex_article::get((int) $row['article_id'], $clang);
            unset($row['article_id']);
            if ($article && ($public[$article->getId()] ??= self::isPublic($article))) {
                $sections[] = ['article' => $article, 'values' => array_values(array_filter(array_map(strval(...), $row), static fn ($v) => '' !== trim($v)))];
            }
        }

        return $sections;
    }

    private static function isPublic(rex_article $article): bool
    {
        // pages for members (AddOn YCom) stay private
        if (!$article->isOnline() || (int) $article->getValue('ycom_auth_type') > 0) {
            return false;
        }
        for ($category = $article->getCategory(); $category; $category = $category->getParent()) {
            if (!$category->isOnline() && $category->getId() !== $article->getId()) {
                return false;
            }
        }

        return true;
    }

    /** Text with **bold** and [links](page) instead of HTML. */
    public static function plain(string $html): string
    {
        $html = (string) preg_replace('~<(script|style|svg)\b.*?</\1>~is', '', $html);
        $html = (string) preg_replace_callback('~<a\b[^>]*href="([^"]*)"[^>]*>(.*?)</a>~is', static function (array $m): string {
            $text = trim(strip_tags($m[2]));
            $url = (string) preg_replace('~^redaxo://(\d+).*$~', '$1', html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5));

            return '' === $text || '#' === ($url[0] ?? '#') ? $text : '[' . $text . '](' . str_replace(' ', '%20', $url) . ')';
        }, $html);
        $html = (string) preg_replace(['~<li\b[^>]*>~i', '~<br\s*/?>~i', '~</(p|ul|ol|h\d|div)>~i', '~</?(strong|b)\b[^>]*>~i'], ["\n- ", "\n", "\n\n", '**'], $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim((string) preg_replace(['~[ \t\x{00a0}]+~u', '~ ?\n ?~', '~\n{3,}~', '~\n+(?=\n- )~'], [' ', "\n", "\n\n", ''], $text));
    }

    /**
     * Questions with answers that are already on the website, for example in FAQ sections.
     *
     * @return list<array{clang_id: int, question: string, answer: string, page: string}>
     */
    public static function faq(): array
    {
        $known = [];
        foreach (chatbot::answers(0, true) as $answer) {
            $known[$answer['clang_id'] . mb_strtolower($answer['question'])] = true;
        }
        $found = [];
        foreach (rex_clang::getAll() as $clang) {
            foreach (self::sections($clang->getId()) as $section) {
                $add = static function (string $question, string $answer) use (&$known, &$found, $clang, $section): void {
                    $question = mb_substr(str_replace("\n", ' ', self::plain($question)), 0, 255);
                    $answer = self::plain($answer);
                    $key = $clang->getId() . mb_strtolower($question);
                    if ('' !== $question && '' !== $answer && !isset($known[$key])) {
                        $known[$key] = true;
                        $found[] = ['clang_id' => $clang->getId(), 'question' => $question, 'answer' => self::withLink($answer, $section['article'], $clang), 'page' => $section['article']->getName()];
                    }
                };
                $walk = static function (array $item) use (&$walk, $add): void {
                    $question = $answer = null;
                    foreach ($item as $key => $value) {
                        if (is_string($value) && '' !== trim($value)) {
                            $question ??= preg_match('/(question|frage)$/i', (string) $key) ? $value : null;
                            $answer ??= preg_match('/(answer|antwort)$/i', (string) $key) ? $value : null;
                        }
                    }
                    if (null !== $question && null !== $answer) {
                        $add($question, $answer);

                        return;
                    }
                    foreach ($item as $child) {
                        if (is_array($child)) {
                            $walk($child);
                        } elseif (is_string($child)) {
                            self::questionsInHtml($child, $add);
                        }
                    }
                };
                foreach ($section['values'] as $value) {
                    $data = in_array($value[0], ['[', '{'], true) ? json_decode($value, true) : null;
                    is_array($data) ? $walk($data) : self::questionsInHtml($value, $add);
                }
            }
        }

        return $found;
    }

    /** Headings with a question mark and the text below them. */
    private static function questionsInHtml(string $html, callable $add): void
    {
        if (!str_contains($html, '?') || !str_contains($html, '<')) {
            return;
        }
        $html = (string) preg_replace('~<p\b[^>]*>\s*<(strong|b)>([^<]*\?)\s*</\1>\s*</p>~i', '<h6>$2</h6>', $html);
        preg_match_all('~<(h[2-6]|summary|dt)\b[^>]*>(.*?)</\1>(.*?)(?=<(?:h[1-6]|summary|dt|details)\b|$)~is', $html, $items, PREG_SET_ORDER);
        foreach ($items as [, , $question, $answer]) {
            $question = self::plain($question);
            // "Ready to start?" is an invitation and not a question of a visitor
            if (str_ends_with($question, '?') && str_word_count($question) >= 3 && mb_strlen(self::plain($answer)) >= 40 && !preg_match('/^(bereit|noch|lust|interesse|neugierig|ready|interested|still|curious|got|any)\b/i', $question)) {
                $add($question, $answer);
            }
        }
    }

    /** Adds a link to the page the answer comes from. */
    public static function withLink(string $answer, rex_article $page, rex_clang $clang): string
    {
        // the start page itself is no help as a link
        if ($page->getId() === rex_article::getSiteStartArticleId() || str_contains($answer, '](' . $page->getId() . ')')) {
            return $answer;
        }

        return $answer . "\n\n" . (self::isGerman($clang) ? 'Mehr dazu: ' : 'Read more: ') . '[' . str_replace(['[', ']'], '', $page->getName()) . '](' . $page->getId() . ')';
    }

    private static function isGerman(rex_clang $clang): bool
    {
        return str_starts_with($clang->getCode(), 'de');
    }

    /**
     * First start on a website: takes over all questions with answers and finds the contact page.
     * Only texts the website already shows are used, nothing is sent anywhere.
     */
    public static function firstReview(): int
    {
        $count = 0;
        $start = [];
        $items = self::faq();
        foreach (rex_clang::getAll() as $clang) {
            $contact = rex_article::get((int) chatbot::setting('contact'), $clang->getId());
            foreach ($contact ? [] : self::pages($clang->getId()) as $page) {
                if (preg_match('/^(kontakt|contact)/i', $page['article']->getName())) {
                    $contact = $page['article'];
                    rex_config::set('chatbot', 'contact', $contact->getId());
                    break;
                }
            }
            if ($contact && self::isPublic($contact)) {
                $german = self::isGerman($clang);
                array_unshift($items, ['clang_id' => $clang->getId(), 'question' => $german ? 'Wie kann ich Kontakt aufnehmen?' : 'How can I get in touch?',
                    'keywords' => $german ? 'Kontakt, erreichen, anrufen, Telefon, E-Mail, schreiben, Anfrage, Termin' : 'contact, reach, call, phone, email, write, enquiry, appointment',
                    'answer' => ($german ? 'Alle Kontaktmöglichkeiten stehen auf dieser Seite: ' : 'You find all contact options on this page: ') . '[' . str_replace(['[', ']'], '', $contact->getName()) . '](' . $contact->getId() . ')']);
            }
        }
        foreach ($items as $item) {
            $start[$item['clang_id']] = ($start[$item['clang_id']] ?? 0) + 1;
            chatbot::saveAnswer(['start' => $start[$item['clang_id']] <= 4] + $item);
            ++$count;
        }

        return $count;
    }

    /**
     * Public pages with their texts.
     *
     * @return array<int, array{article: rex_article, text: string}>
     */
    public static function pages(int $clang): array
    {
        $pages = [];
        foreach (self::sections($clang) as $section) {
            $id = $section['article']->getId();
            $pages[$id] ??= ['article' => $section['article'], 'text' => ''];
            foreach ($section['values'] as $value) {
                $data = in_array($value[0], ['[', '{'], true) ? json_decode($value, true) : null;
                $parts = [];
                if (is_array($data)) {
                    array_walk_recursive($data, static function ($leaf) use (&$parts): void {
                        // settings such as "sand" or an ID are no texts
                        if (is_string($leaf) && preg_match('/\S\s+\S/u', $leaf)) {
                            $parts[] = self::plain($leaf);
                        }
                    });
                } elseif (preg_match('/\S\s+\S/u', $value) && !str_starts_with(ltrim($value), '<?')) {
                    $parts[] = self::plain($value);
                }
                $pages[$id]['text'] .= implode("\n", $parts) . "\n";
            }
        }

        return $pages;
    }

    /**
     * Parts of the website that fit a question best.
     *
     * @return list<array{title: string, url: string, text: string}>
     */
    public static function search(string $question, int $clang, int $max = 8): array
    {
        $pages = self::pages($clang);
        $asked = chatbot::words($question);
        $pieces = [];
        $count = [];
        foreach ($pages as $page) {
            foreach (self::split($page['text']) as $i => $text) {
                $words = array_flip(chatbot::words($page['article']->getName() . ' ' . $text));
                $pieces[] = ['title' => $page['article']->getName(), 'url' => rex_getUrl($page['article']->getId(), $clang, [], '&'), 'text' => $text, 'words' => $words, 'score' => 0.0, 'first' => 0 === $i];
                foreach ($asked as $word) {
                    $count[$word] = ($count[$word] ?? 0) + (self::has($words, $word) ? 1 : 0);
                }
            }
        }
        foreach ($pieces as &$piece) {
            foreach ($asked as $word) {
                if (self::has($piece['words'], $word)) {
                    $piece['score'] += log(1 + count($pieces) / max(1, $count[$word]));
                }
            }
            // first part of a page: usually says what the page is about
            $piece['score'] += $piece['first'] && $piece['score'] > 0 ? 0.3 : 0;
        }
        unset($piece);
        usort($pieces, static fn ($a, $b) => $b['score'] <=> $a['score']);
        $pieces = array_slice(array_filter($pieces, static fn ($p) => $p['score'] > 0), 0, $max);

        return array_map(static fn ($p) => ['title' => $p['title'], 'url' => $p['url'], 'text' => $p['text']], $pieces);
    }

    /** @param array<string, int> $words */
    private static function has(array $words, string $word): bool
    {
        if (isset($words[$word])) {
            return true;
        }
        if (strlen($word) >= 5) {
            foreach ($words as $other => $_) {
                if (str_contains((string) $other, $word)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function split(string $text): array
    {
        $pieces = [];
        $current = '';
        foreach (explode("\n", trim((string) preg_replace('/\n{2,}/', "\n", $text))) as $line) {
            if ('' !== $current && mb_strlen($current) + mb_strlen($line) > self::PIECE) {
                $pieces[] = $current;
                $current = '';
            }
            $current .= ('' === $current ? '' : "\n") . $line;
        }
        if ('' !== trim($current)) {
            $pieces[] = $current;
        }

        return $pieces;
    }
}
