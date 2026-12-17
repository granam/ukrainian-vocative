<?php

declare(strict_types=1);

namespace Granam\UkrainianVocative;

/**
 * The vocative of the first given name in a text and of the patronymic after it, by the rules of shevchenko-js.
 * Other words, a family name for example, stay as they are.
 *
 * @phpstan-type Rule array{gender: list<string>, find: string, modify: string, groups: int, vocative: array<int, array{string, string}>}
 * @phpstan-type Patterns array{masculine: string, feminine: string}
 * @phpstan-type Rules array{givenName: list<Rule>, patronymicName: list<Rule>, givenNameGender: Patterns, patronymicNameGender: Patterns, givenNames: array<string, string>}
 * @phpstan-type Parsed array{words: list<string>, title: int|null, givenName: int|null, patronymic: int|null}
 */
class UkrainianName
{
    /** They stay in the nominative before a name in the vocative: Шановний пане, Дорога Олено */
    private const SALUTATION_ADJECTIVES = [
        'вельмишановна', 'вельмишановний', 'високоповажна', 'високоповажний', 'дорога', 'дорогий', 'люба', 'любий',
        'мила', 'милий', 'поважна', 'поважний', 'шановна', 'шановний',
    ];
    /** Salutations which are names too, so they are salutations only before a known name or a title: Люба Олено */
    private const NAMES_AMONG_SALUTATIONS = ['люба', 'мила'];
    /** Before a known name both are in the vocative: пане Олександре */
    private const TITLES = [
        'пан' => ['пане', Gender::Masculine],
        'пані' => ['пані', Gender::Feminine],
        'панна' => ['панно', Gender::Feminine],
    ];
    /**
     * Names shevchenko-js does not know: of men, which it would take for women's, of women, and with null of both.
     * They all decline as names of women do, Петя → Петю.
     */
    private const GENDERS = [
        'альоша' => Gender::Masculine, 'боря' => Gender::Masculine, 'ваня' => Gender::Masculine,
        'вітя' => Gender::Masculine, 'вова' => Gender::Masculine, 'володя' => Gender::Masculine,
        'гена' => Gender::Masculine, 'гриша' => Gender::Masculine, 'данила' => Gender::Masculine,
        'дима' => Gender::Masculine, 'діма' => Gender::Masculine, 'єремія' => Gender::Masculine,
        'жора' => Gender::Masculine, 'захарія' => Gender::Masculine, 'ілія' => Gender::Masculine,
        'ісая' => Gender::Masculine, 'йона' => Gender::Masculine, 'коля' => Gender::Masculine,
        'костя' => Gender::Masculine, 'льоша' => Gender::Masculine, 'миша' => Gender::Masculine,
        'мина' => Gender::Masculine, 'міша' => Gender::Masculine, 'паша' => Gender::Masculine,
        'петя' => Gender::Masculine, 'рома' => Gender::Masculine, 'сава' => Gender::Masculine,
        'сеня' => Gender::Masculine, 'стьопа' => Gender::Masculine, 'толя' => Gender::Masculine,
        'федя' => Gender::Masculine, 'фома' => Gender::Masculine, 'хома' => Gender::Masculine,
        'юра' => Gender::Masculine,
        'люба' => Gender::Feminine, 'мила' => Gender::Feminine,
        'валя' => null, 'женя' => null, 'саша' => null, 'слава' => null, 'шура' => null,
    ];
    /** Common nouns used as an alias, which the rules for names get wrong (Другу is a dative) */
    private const WORDS_OF_ADDRESS = ['друг' => 'друже'];
    private const UKRAINIAN_WORD = '~^[\p{Cyrillic}\'’ʼ]+(?:-[\p{Cyrillic}\'’ʼ]+)*$~u';
    /** A Cyrillic word with the Latin i, which a Russian keyboard has instead of the Ukrainian і */
    private const WORD_WITH_LATIN_I = '~^(?=.*\p{Cyrillic})[\p{Cyrillic}iI\'’ʼ]+(?:-[\p{Cyrillic}iI\'’ʼ]+)*$~u';
    private const PATRONYMIC = '~(?:[иі]ч|[іїоеє]вна|ична)$~iu';
    /** The rules know й and ї only as one character, not as a letter with a combining mark */
    private const COMPOSED_LETTERS = [
        "и\u{0306}" => 'й',
        "И\u{0306}" => 'Й',
        "і\u{0308}" => 'ї',
        "І\u{0308}" => 'Ї',
    ];

    /** @var Rules */
    private readonly array $rules;

    public function __construct()
    {
        $this->rules = self::loadRules();
    }

    /** @return Rules */
    private static function loadRules(): array
    {
        /** @phpstan-ignore return.type (tools/build-rules.php generates it in this shape) */
        return require __DIR__ . '/data/rules.php';
    }

    /** @param Gender|null $gender null to guess it from the name */
    public function vocative(string $name, ?Gender $gender = null): string
    {
        $parsed = $this->parse($name);
        ['words' => $words, 'title' => $titleIndex, 'givenName' => $givenNameIndex] = $parsed;
        if ($titleIndex === null && $givenNameIndex === null) {
            return $name;
        }
        $gender ??= $this->detectGender($parsed);
        if ($titleIndex !== null) {
            $words[$titleIndex] = $this->copyLetterCase(
                $words[$titleIndex],
                self::TITLES[\mb_strtolower($words[$titleIndex])][0],
            );
        }
        if ($givenNameIndex !== null) {
            $givenName = $words[$givenNameIndex];
            $words[$givenNameIndex] = $this->inflectAnyGender(
                $givenName,
                \array_key_exists($this->toKey($givenName), self::GENDERS) ? Gender::Feminine : $gender,
                $this->rules['givenName'],
            );
        }
        if ($parsed['patronymic'] !== null) {
            $words[$parsed['patronymic']] = $this->inflectAnyGender(
                $words[$parsed['patronymic']],
                $gender,
                $this->rules['patronymicName'],
            );
        }

        return \implode('', $words);
    }

    /** @return Gender|null null if the text has no Ukrainian name or its gender is not known */
    public function gender(string $name): ?Gender
    {
        return $this->detectGender($this->parse($name));
    }

    /**
     * The first word with a letter which is not a salutation is the given name, if it is in Cyrillic. A title before
     * anything else than a known name stays alone, so that Петренко in пані Петренко keeps its form and her gender.
     * A word after it is a patronymic if it ends like one, unless a known name has another gender (Ольга Шухевич).
     *
     * @return Parsed
     */
    private function parse(string $name): array
    {
        $words = \preg_split('~(\s+)~u', \strtr($name, self::COMPOSED_LETTERS), -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $words = \array_map(
            static fn(string $word): string => \preg_match(self::WORD_WITH_LATIN_I, $word) === 1
                ? \strtr($word, ['i' => 'і', 'I' => 'І'])
                : $word,
            $words,
        );
        $parsed = ['words' => $words, 'title' => null, 'givenName' => null, 'patronymic' => null];
        foreach ($words as $index => $word) {
            if (\preg_match('~\p{L}~u', $word) !== 1) {
                continue;
            }
            $lowerCaseWord = \mb_strtolower($word);
            $next = $words[$index + 2] ?? null;
            $isBeforeKnownName = $next !== null && $this->isKnownName($next);
            if (\in_array($lowerCaseWord, self::SALUTATION_ADJECTIVES, true)
                && ($isBeforeKnownName
                    || !\in_array($lowerCaseWord, self::NAMES_AMONG_SALUTATIONS, true)
                    || isset(self::TITLES[\mb_strtolower($next ?? '')]))
            ) {
                continue;
            }
            if ($isBeforeKnownName && $parsed['title'] === null && isset(self::TITLES[$lowerCaseWord])) {
                $parsed['title'] = $index;
                continue;
            }
            if (\preg_match(self::UKRAINIAN_WORD, $word) !== 1) {
                break;
            }
            if (isset(self::TITLES[$lowerCaseWord])) {
                $parsed['title'] = $index;
                break;
            }
            $parsed['givenName'] = $index;
            $knownGender = $this->findKnownGender($word);
            if ($next !== null
                && $this->isPatronymic($next)
                && ($knownGender === null
                    || $knownGender === $this->detectGenderBy($next, $this->rules['patronymicNameGender']))
            ) {
                $parsed['patronymic'] = $index + 2;
            }
            break;
        }

        return $parsed;
    }

    /** Every part of a double name has to be known */
    private function isKnownName(string $word): bool
    {
        foreach (\explode('-', $this->toKey($word)) as $key) {
            if (!\array_key_exists($key, self::GENDERS) && !isset($this->rules['givenNames'][$key])) {
                return false;
            }
        }

        return true;
    }

    private function isPatronymic(string $word): bool
    {
        return \preg_match(self::UKRAINIAN_WORD, $word) === 1 && \preg_match(self::PATRONYMIC, $word) === 1;
    }

    /** @param Parsed $parsed */
    private function detectGender(array $parsed): ?Gender
    {
        ['words' => $words, 'title' => $titleIndex, 'givenName' => $givenNameIndex] = $parsed;
        $gender = match (true) {
            $parsed['patronymic'] !== null => $this->detectGenderBy(
                $words[$parsed['patronymic']],
                $this->rules['patronymicNameGender'],
            ),
            $givenNameIndex !== null => $this->detectGivenNameGender($words[$givenNameIndex]),
            default => null,
        };

        return $gender ?? ($titleIndex !== null ? self::TITLES[\mb_strtolower($words[$titleIndex])][1] : null);
    }

    private function detectGivenNameGender(string $givenName): ?Gender
    {
        return \array_key_exists($this->toKey($givenName), self::GENDERS)
            ? self::GENDERS[$this->toKey($givenName)]
            : $this->findKnownGender($givenName) ?? $this->detectGenderBy($givenName, $this->rules['givenNameGender']);
    }

    private function findKnownGender(string $givenName): ?Gender
    {
        $key = $this->toKey($givenName);
        $gender = $this->rules['givenNames'][$key] ?? null;

        return match (true) {
            \array_key_exists($key, self::GENDERS) => self::GENDERS[$key],
            $gender !== null => Gender::from($gender),
            default => null,
        };
    }

    private function toKey(string $name): string
    {
        return \strtr(\mb_strtolower($name), ['’' => "'", 'ʼ' => "'"]);
    }

    /**
     * When both patterns match, the longer ending wins, as in shevchenko-js.
     *
     * @param Patterns $patterns
     */
    private function detectGenderBy(string $word, array $patterns): ?Gender
    {
        $word = \mb_strtolower($word);
        $masculineMatches = \preg_match($patterns['masculine'], $word, $masculine) === 1;
        $feminineMatches = \preg_match($patterns['feminine'], $word, $feminine) === 1;

        return match (true) {
            $masculineMatches && $feminineMatches => \mb_strlen($masculine[0]) > \mb_strlen($feminine[0])
                ? Gender::Masculine
                : Gender::Feminine,
            $masculineMatches => Gender::Masculine,
            $feminineMatches => Gender::Feminine,
            default => null,
        };
    }

    /**
     * Without a gender the name changes only if it would change the same for both, Саша → Сашо.
     *
     * @param list<Rule> $rules
     */
    private function inflectAnyGender(string $name, ?Gender $gender, array $rules): string
    {
        if ($gender !== null) {
            return $this->inflect($name, $gender, $rules);
        }
        $masculine = $this->inflect($name, Gender::Masculine, $rules);

        return $masculine === $this->inflect($name, Gender::Feminine, $rules) ? $masculine : $name;
    }

    /**
     * Every part of a double name has its own vocative: Анна-Марія → Анно-Маріє.
     *
     * @param list<Rule> $rules
     */
    private function inflect(string $name, Gender $gender, array $rules): string
    {
        return \implode('-', \array_map(
            fn(string $part): string => $this->inflectWord($part, $gender, $rules),
            \explode('-', $name),
        ));
    }

    /**
     * The first rule which fits decides, even if it leaves the word as it is.
     *
     * @param list<Rule> $rules
     */
    private function inflectWord(string $word, Gender $gender, array $rules): string
    {
        $wordOfAddress = self::WORDS_OF_ADDRESS[\mb_strtolower($word)] ?? null;
        if ($wordOfAddress !== null) {
            return $this->copyLetterCase($word, $wordOfAddress);
        }
        foreach ($rules as $rule) {
            if (!\in_array($gender->value, $rule['gender'], true) || \preg_match($rule['find'], $word) !== 1) {
                continue;
            }
            if ($rule['vocative'] === []) {
                return $word;
            }
            $inflected = \preg_replace_callback(
                $rule['modify'],
                static function (array $matches) use ($rule): string {
                    $replacement = '';
                    for ($groupIndex = 0; $groupIndex < $rule['groups']; $groupIndex++) {
                        $value = $matches[$groupIndex + 1] ?? '';
                        [$action, $commandValue] = $rule['vocative'][$groupIndex] ?? ['', ''];
                        $value = match ($action) {
                            'replace' => $commandValue,
                            'append' => $value . $commandValue,
                            default => $value,
                        };
                        $replacement .= $value;
                    }

                    return $replacement;
                },
                $word,
            );

            return $this->copyLetterCase($word, (string) $inflected);
        }

        return $word;
    }

    /** A letter beyond the end of the original word takes the case of its last letter: ОЛЕГ → ОЛЕГУ */
    private function copyLetterCase(string $original, string $inflected): string
    {
        $originalLetters = \mb_str_split($original);
        $result = '';
        foreach (\mb_str_split($inflected) as $index => $letter) {
            $originalLetter = $originalLetters[$index] ?? $originalLetters[\count($originalLetters) - 1] ?? '';
            $result .= match (true) {
                \mb_strtolower($originalLetter) === $originalLetter => \mb_strtolower($letter),
                \mb_strtoupper($originalLetter) === $originalLetter => \mb_strtoupper($letter),
                default => $letter,
            };
        }

        return $result;
    }
}
