<?php

/** Chatbot: settings, prepared answers, matching and the chat window. */
class chatbot
{
    public const SETTINGS = [
        'active' => false, 'position' => 'right', 'bottom' => 20, 'color_main' => '#004f99', 'color_main_text' => '#ffffff', 'color_head' => '#0b0d12', 'color_head_text' => '#ffffff',
        'contact' => 0, 'whatsapp' => '', 'keep' => 30,
        'ai' => false, 'ai_provider' => 'anthropic', 'ai_models' => [], 'ai_name' => '', 'ai_url' => '', 'ai_hint' => '', 'ai_day' => 100,
    ];
    public const MAX_QUESTION = 300;
    private const PER_HOUR = 60;
    /** From this score on the answer is shown at once; between both values the visitor chooses. */
    private const SURE = 0.62;
    private const MAYBE = 0.34;

    /** Texts that can be changed for each language. */
    public const TEXTS = [
        'de' => [
            'title' => 'Fragen?', 'subtitle' => 'Automatische Antworten', 'greeting' => 'Hallo! Was möchten Sie wissen?', 'placeholder' => 'Frage eingeben …',
            'fallback' => 'Dazu habe ich leider keine passende Antwort. Unser Team hilft gern weiter.', 'thanks' => 'Gern geschehen!',
            'ai_ask' => 'Dazu habe ich keine fertige Antwort. Soll eine KI in den Texten dieser Website nachsehen? Die Nachrichten aus diesem Chat werden dafür an den Anbieter {provider} gesendet. Bitte keine persönlichen Daten eingeben.',
        ],
        'en' => [
            'title' => 'Questions?', 'subtitle' => 'Automatic answers', 'greeting' => 'Hello! What would you like to know?', 'placeholder' => 'Type your question …',
            'fallback' => 'Sorry, I have no matching answer for this. Our team will be happy to help.', 'thanks' => 'You are welcome!',
            'ai_ask' => 'I have no ready answer for this. Should an AI look it up in the texts of this website? The messages of this chat will be sent to the provider {provider}. Please do not enter personal data.',
        ],
    ];
    private const FIXED = [
        'de' => [
            'open' => 'Chat öffnen', 'close' => 'Chat schließen', 'send' => 'Senden', 'restart' => 'Chat neu beginnen', 'writing' => 'Antwort wird gesucht …', 'choose' => 'Passt eine dieser Fragen?', 'none' => 'Nein, etwas anderes',
            'contact' => 'Zum Kontakt', 'whatsapp' => 'WhatsApp', 'ai_yes' => 'Ja, KI fragen', 'ai_no' => 'Nein, danke', 'ai_label' => 'KI-Antwort, kann Fehler enthalten', 'you' => 'Frage', 'bot' => 'Antwort',
            'limit' => 'Das waren viele Fragen in kurzer Zeit. Bitte später noch einmal versuchen.', 'error' => 'Das hat gerade nicht geklappt. Bitte noch einmal versuchen.',
        ],
        'en' => [
            'open' => 'Open chat', 'close' => 'Close chat', 'send' => 'Send', 'restart' => 'Start again', 'writing' => 'Looking for an answer …', 'choose' => 'Is it one of these questions?', 'none' => 'No, something else',
            'contact' => 'Contact us', 'whatsapp' => 'WhatsApp', 'ai_yes' => 'Yes, ask the AI', 'ai_no' => 'No, thanks', 'ai_label' => 'AI answer, may contain mistakes', 'you' => 'Question', 'bot' => 'Answer',
            'limit' => 'That were many questions in a short time. Please try again later.', 'error' => 'That did not work. Please try again.',
        ],
    ];
    /** Words without meaning for the search, already in the form that words() produces before shortening. */
    private const STOP = 'aber alle alles als also am an auch auf aus bei beim bin bis bitte da damit dann das dass dein deine deinen dem den denn der des die dies diese dieser dieses doch du duerfte eigentlich ein eine einem einen einer eines er es etwas euch euer eure fuer gern gerne gibt haben hab habe habt hat hatte hier ich ihr ihre ihrem ihren ihrer im in ist ja kann kannst kein keine koennen koennt koennte koennten man mal mehr mein meine meinem meinen meiner mich mir mit moechte moechten muss nach nicht noch nun nur ob oder ohne schon sehr sein seine sich sie sind so soll sollte ueber um und uns unser unsere unter vom von vor waere wann war warum was welche welchen welcher welches wenn wer werden wie wieso will wir wird wissen wo wollen wuerde wuerden zu zum zur denen eben halt sagen sag '
        . 'a about all am an and any are as at be been but by can could did do does for from get give had has have hello her him his how i if in into is it its just know like me my need no not of on or our out please she should so some tell than that the their them then there these they this to us was we were what when where which who why will with would you your';

    /** Words that say little; only used if a question has no others ("Was macht ihr?"). */
    private const WEAK = 'mach mache machen macht machst biet biete bieten bietet anbieten arbeit arbeite arbeiten arbeitet brauch brauche brauchen braucht seite seiten website websites webseite webseiten homepage moeglich geht gehen offer offers work works working website site page make makes possible';

    // ------------------------------------------------------------------ settings and texts

    public static function setting(string $key): mixed
    {
        return rex_config::get('chatbot', $key, self::SETTINGS[$key]);
    }

    private static function lang(int $clang): string
    {
        return str_starts_with((string) rex_clang::get($clang)?->getCode(), 'de') ? 'de' : 'en';
    }

    /** @return array<string, string> */
    public static function texts(int $clang): array
    {
        $own = rex_config::get('chatbot', 'texts', [])[$clang] ?? [];

        return array_filter($own, static fn ($text) => '' !== $text) + self::TEXTS[self::lang($clang)];
    }

    public static function fixed(string $key, int $clang): string
    {
        return self::FIXED[self::lang($clang)][$key];
    }

    // ------------------------------------------------------------------ chat window

    public static function widget(): string
    {
        $clang = rex_clang::getCurrentId();
        // works in subfolders too, whatever address the page has
        $base = rtrim(str_replace('\\', '/', dirname(rex_server('SCRIPT_NAME', 'string', '/index.php'))), '/') . '/';
        $asset = static function (string $file) use ($base): string {
            $path = rex_path::addonAssets('chatbot', $file);

            return rex_escape($base . 'assets/addons/chatbot/' . $file . '?v=' . (is_file($path) ? filemtime($path) : 0));
        };
        $data = [
            'url' => $base . 'index.php?rex-api-call=chatbot&clang=' . $clang,
            'key' => 'chatbot-' . $clang,
            'texts' => self::texts($clang) + self::FIXED[self::lang($clang)],
            'start' => array_map(static fn (array $a) => ['id' => $a['id'], 'text' => $a['question']], array_slice(array_values(array_filter(self::answers($clang), static fn ($a) => $a['start'])), 0, 4)),
        ];
        $style = '--cb-bottom:' . (int) self::setting('bottom') . 'px';
        foreach (['main', 'main_text', 'head', 'head_text'] as $key) {
            $style .= ';--cb-' . str_replace('_', '-', $key) . ':' . self::color((string) self::setting('color_' . $key), self::SETTINGS['color_' . $key]);
        }

        return '<link rel="stylesheet" href="' . $asset('chatbot.css') . '">'
            . '<div class="cb' . ('left' === self::setting('position') ? ' is-left' : '') . '" lang="' . self::lang($clang) . '" style="' . rex_escape($style) . '" data-chatbot="' . rex_escape(json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) . '"></div>'
            . '<script src="' . $asset('chatbot.js') . '" defer></script>';
    }

    public static function color(string $value, string $default): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $default;
    }

    // ------------------------------------------------------------------ prepared answers

    /** @return list<array{id: int, clang_id: int, question: string, keywords: string, answer: string, start: bool, status: bool, hits: int}> */
    public static function answers(int $clang = 0, bool $all = false): array
    {
        $where = $all ? '1' : 'status = 1 AND clang_id IN (0, ' . $clang . ')';

        return array_map(static fn (array $row) => [
            'id' => (int) $row['id'], 'clang_id' => (int) $row['clang_id'], 'question' => $row['question'], 'keywords' => $row['keywords'], 'answer' => $row['answer'],
            'start' => (bool) $row['start'], 'status' => (bool) $row['status'], 'draft' => (bool) $row['draft'], 'hits' => (int) $row['hits'],
        ], rex_sql::factory()->getArray('SELECT * FROM ' . rex::getTable('chatbot_answer') . " WHERE $where ORDER BY draft DESC, start DESC, question"));
    }

    /** @param array<string, mixed> $data */
    public static function saveAnswer(array $data, int $id = 0): int
    {
        $sql = rex_sql::factory()->setTable(rex::getTable('chatbot_answer'));
        foreach (['clang_id', 'question', 'keywords', 'answer', 'start', 'status', 'draft'] as $key) {
            $value = $data[$key] ?? ('status' === $key ? 1 : (in_array($key, ['start', 'clang_id', 'draft'], true) ? 0 : ''));
            $sql->setValue($key, is_string($value) ? trim(str_replace("\r", '', $value)) : (int) $value);
        }
        if ($id) {
            $sql->setWhere(['id' => $id])->addGlobalUpdateFields()->update();

            return $id;
        }
        $sql->addGlobalUpdateFields()->addGlobalCreateFields()->insert();

        return (int) $sql->getLastId();
    }

    /**
     * Words of a text for comparing: lower case, without umlauts, filler words and endings.
     *
     * @return list<string>
     */
    public static function words(string $text, bool $weak = false): array
    {
        static $stop = null;
        $stop ??= [array_flip(explode(' ', self::STOP . ' ' . self::WEAK)), array_flip(explode(' ', self::STOP))];
        $text = strtr(mb_strtolower($text), ['e-mail' => 'email', 'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'é' => 'e', 'è' => 'e', 'à' => 'a', 'ç' => 'c']);
        $words = [];
        foreach (preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            if (isset($stop[(int) $weak][$word]) || (strlen($word) < 2 && !ctype_digit($word))) {
                continue;
            }
            for ($i = 0; $i < 2 && strlen($word) > 4; ++$i) {
                $word = (string) preg_replace('/^(.{4,}?)(ungen|ung|ing|en|er|es|em|ed|e|n|s|t)$/', '$1', $word);
            }
            $words[$word] = $word;
        }

        return array_map(strval(...), array_values($words));
    }

    private static function similar(string $a, string $b): float
    {
        if ($a === $b) {
            return 1;
        }
        $short = min(strlen($a), strlen($b));
        if ($short >= 4 && (str_contains($a, $b) || str_contains($b, $a))) {
            return 0.8;
        }
        if ($short >= 5 && abs(strlen($a) - strlen($b)) <= 2 && levenshtein($a, $b) <= ($short >= 8 ? 2 : 1)) {
            return 0.8;
        }

        return 0;
    }

    /**
     * Compares a question with all prepared answers, best first.
     *
     * @return list<array{score: float, answer: array<string, mixed>}>
     */
    public static function match(string $question, int $clang): array
    {
        $weak = !self::words($question);
        $asked = self::words($question, $weak);
        $answers = self::answers($clang);
        if (!$asked || !$answers) {
            return [];
        }
        $phrases = [];
        $count = [];
        foreach ($answers as $i => $answer) {
            foreach ([$answer['question'], ...preg_split('/[\n,;]+/', $answer['keywords']) ?: []] as $phrase) {
                if ($words = self::words($phrase, $weak)) {
                    $phrases[$i][] = $words;
                }
            }
            foreach (array_unique(array_merge(...($phrases[$i] ?? [[]]))) as $word) {
                $count[$word] = ($count[$word] ?? 0) + 1;
            }
        }
        // rare words say more than frequent ones
        $total = count($answers);
        $weight = static fn (string $word): float => isset($count[$word]) ? log(1 + $total / $count[$word]) : 0.7 * log(1 + $total);
        $best = static function (array $from, array $in) use ($weight): float {
            $sum = $hit = 0.0;
            foreach ($from as $word) {
                $w = $weight($word);
                $sum += $w;
                $hit += $w * max(array_map(static fn (string $other) => self::similar($word, $other), $in));
            }

            return $sum > 0 ? $hit / $sum : 0;
        };
        $found = [];
        foreach ($phrases as $i => $list) {
            $score = 0.65 * $best($asked, array_merge(...$list)) + 0.35 * max(array_map(static fn (array $phrase) => $best($phrase, $asked), $list));
            $found[] = ['score' => round($score, 3), 'answer' => $answers[$i]];
        }
        usort($found, static fn ($a, $b) => $b['score'] <=> $a['score']);

        return $found;
    }

    // ------------------------------------------------------------------ reply to a visitor

    /**
     * @param list<string> $history earlier questions and answers of this chat, only for AI
     * @return array{type: string, html: string, choices?: list<array{id: int, text: string}>, links?: list<array{text: string, url: string}>}
     */
    public static function reply(string $question, int $clang, int $answerId = 0, bool $askAi = false, string $aiConsent = '', array $history = [], bool $log = true): array
    {
        $question = trim((string) preg_replace('/\s+/u', ' ', mb_substr($question, 0, self::MAX_QUESTION)));
        $texts = self::texts($clang);
        $ip = $log ? hash_hmac('sha256', rex_server('REMOTE_ADDR', 'string'), (string) rex_config::get('chatbot', 'secret')) : '';
        if ($log && self::count('iphash = ?', [$ip], 3600) >= self::PER_HOUR) {
            return ['type' => 'limit', 'html' => self::html(self::fixed('limit', $clang)), 'links' => self::links($clang)];
        }
        $done = static function (string $result, array $reply, string $text = '') use ($log, $question, $clang, $ip): array {
            if ($log) {
                self::log($question, $clang, $result, $text, $ip);
            }

            return $reply;
        };

        // a button with a prepared question
        foreach ($answerId ? self::answers($clang) : [] as $answer) {
            if ($answer['id'] === $answerId) {
                return $done('answer', self::prepared($answer, $log));
            }
        }
        if ('' === $question) {
            return ['type' => 'greeting', 'html' => self::html($texts['greeting'])];
        }

        $agreed = chatbot_ai::ready() && $aiConsent === chatbot_ai::consent();
        $similar = null;
        if (!$askAi) {
            if (preg_match('/^(hi|hey|hallo|hello|moin|servus|guten (tag|morgen|abend)|good (morning|afternoon|evening))\W*$/iu', $question)) {
                return ['type' => 'greeting', 'html' => self::html($texts['greeting'])];
            }
            if (preg_match('/^(ok(ay)?\W+)?(vielen dank|danke|dankesch(ö|oe)n|thanks|thank you|thx|super|prima)( (dir|euch|ihnen|sch(ö|oe)n|you|a lot|very much))*\W*$/iu', $question)) {
                return ['type' => 'greeting', 'html' => self::html($texts['thanks'])];
            }
            $found = self::match($question, $clang);
            $first = $found[0]['score'] ?? 0;
            $second = $found[1]['score'] ?? 0;
            if ($first >= 0.95 || ($first >= self::SURE && $first - $second >= 0.06)) {
                return $done('answer', self::prepared($found[0]['answer'], $log));
            }
            $choices = [];
            foreach (array_slice($found, 0, 3) as $item) {
                if ($item['score'] >= self::MAYBE && $item['score'] >= $first - 0.25) {
                    $choices[] = ['id' => $item['answer']['id'], 'text' => $item['answer']['question']];
                }
            }
            if ($choices) {
                $similar = ['type' => 'choice', 'html' => self::html(self::fixed('choose', $clang)), 'choices' => $choices];
                // after a yes to AI answers there is no need to choose from similar questions first
                if (!$agreed) {
                    return $done('choice', $similar);
                }
            }
        }

        if (chatbot_ai::ready()) {
            // nothing leaves the website before the visitor has agreed
            if (!$agreed) {
                return ['type' => 'ask_ai', 'consent' => chatbot_ai::consent(), 'html' => self::html(str_replace('{provider}', chatbot_ai::company(), $texts['ai_ask'])), 'more' => self::links($clang)];
            }
            if (self::count("result IN ('ai', 'ai_none')", [], 86400) < (int) self::setting('ai_day')) {
                $text = chatbot_ai::answer($question, $clang, $history);
                if (null !== $text) {
                    return $done('ai', ['type' => 'ai', 'html' => self::html($text, true), 'links' => []], $text);
                }

                return $done('ai_none', $similar ?? ['type' => 'none', 'html' => self::html($texts['fallback']), 'links' => self::links($clang)]);
            }
        }

        return $done($similar ? 'choice' : 'none', $similar ?? ['type' => 'none', 'html' => self::html($texts['fallback']), 'links' => self::links($clang)]);
    }

    /** @param array<string, mixed> $answer */
    private static function prepared(array $answer, bool $count): array
    {
        if ($count) {
            rex_sql::factory()->setQuery('UPDATE ' . rex::getTable('chatbot_answer') . ' SET hits = hits + 1 WHERE id = ?', [$answer['id']]);
        }

        return ['type' => 'answer', 'html' => self::html($answer['answer'])];
    }

    /** @return list<array{text: string, url: string}> */
    private static function links(int $clang): array
    {
        $links = [];
        $contact = (int) self::setting('contact');
        if ($contact && rex_article::get($contact, $clang)?->isOnline()) {
            $links[] = ['text' => self::fixed('contact', $clang), 'url' => rex_getUrl($contact, $clang, [], '&')];
        }
        if ('' !== $number = (string) preg_replace('/\D+/', '', (string) self::setting('whatsapp'))) {
            $links[] = ['text' => self::fixed('whatsapp', $clang), 'url' => 'https://wa.me/' . $number];
        }

        return $links;
    }

    /** Safe HTML from plain text with **bold**, "- " lists and [links](address or page ID). AI texts may only link to this website. */
    public static function html(string $text, bool $ownLinksOnly = false): string
    {
        $inline = static function (string $line) use ($ownLinksOnly): string {
            $line = rex_escape($line);
            $line = (string) preg_replace_callback('/\[([^\]\[]+)\]\(([^)\s]+)\)/', static function (array $m) use ($ownLinksOnly): string {
                $url = html_entity_decode($m[2], ENT_QUOTES);
                $page = ctype_digit($url);
                if ($page) {
                    if (!rex_article::get((int) $url)) {
                        return $m[1];
                    }
                    $url = rex_getUrl((int) $url, rex_clang::getCurrentId(), [], '&');
                }
                $own = $page || (str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '\\')) || parse_url($url, PHP_URL_HOST) === parse_url('http://' . rex_server('HTTP_HOST', 'string', 'localhost'), PHP_URL_HOST);
                $allowed = $own ? !preg_match('~^(?!https?:)[a-z][a-z0-9+.-]*:~i', $url) : (!$ownLinksOnly && preg_match('~^(https?://|mailto:)~i', $url));

                return $allowed ? '<a href="' . rex_escape($url) . '"' . ($own || str_starts_with($url, 'mailto:') ? '' : ' target="_blank" rel="noopener"') . '>' . $m[1] . '</a>' : $m[1];
            }, $line);

            return (string) preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $line);
        };
        $html = '';
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
            $list = '';
            $lines = [];
            foreach (explode("\n", $block) as $line) {
                if (preg_match('/^\s*[-*•]\s+(.+)$/u', $line, $m)) {
                    $list .= '<li>' . $inline($m[1]) . '</li>';
                } else {
                    if ('' !== $list) {
                        $lines[] = '<ul>' . $list . '</ul>';
                        $list = '';
                    }
                    $lines[] = $inline($line);
                }
            }
            $body = (string) preg_replace('~<br>(<ul>)|(</ul>)<br>~', '$1$2', implode('<br>', $lines));
            $html .= ('' !== trim(strip_tags($body)) ? (str_contains($body, '<ul>') ? '<div>' . $body . '</div>' : '<p>' . $body . '</p>') : '') . ('' !== $list ? '<ul>' . $list . '</ul>' : '');
        }

        // other AddOns fill in their placeholders here, just as in a page
        return (string) rex_extension::registerPoint(new rex_extension_point('OUTPUT_FILTER', $html));
    }

    // ------------------------------------------------------------------ questions of visitors

    private static function log(string $question, int $clang, string $result, string $reply, string $ip): void
    {
        $table = rex::getTable('chatbot_question');
        rex_sql::factory()->setTable($table)->setValue('createdate', date('Y-m-d H:i:s'))->setValue('clang_id', $clang)->setValue('question', $question)
            ->setValue('result', $result)->setValue('reply', $reply)->setValue('iphash', $ip)->insert();
        if (1 === random_int(1, 20)) {
            self::cleanUp();
        }
    }

    /** Address codes are only needed for the limit; questions are deleted after the chosen number of days. */
    public static function cleanUp(): void
    {
        $table = rex::getTable('chatbot_question');
        rex_sql::factory()->setQuery("UPDATE $table SET iphash = '' WHERE iphash != '' AND createdate < ?", [date('Y-m-d H:i:s', time() - 86400)]);
        if ($days = (int) self::setting('keep')) {
            rex_sql::factory()->setQuery("DELETE FROM $table WHERE createdate < ?", [date('Y-m-d H:i:s', time() - $days * 86400)]);
        }
    }

    private static function count(string $where, array $params, int $seconds): int
    {
        $params[] = date('Y-m-d H:i:s', time() - $seconds);

        return (int) rex_sql::factory()->getArray('SELECT COUNT(*) c FROM ' . rex::getTable('chatbot_question') . " WHERE $where AND createdate > ?", $params)[0]['c'];
    }
}
