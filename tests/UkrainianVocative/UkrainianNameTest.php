<?php

declare(strict_types=1);

namespace Granam\Tests\UkrainianVocative;

use Granam\UkrainianVocative\Gender;
use Granam\UkrainianVocative\UkrainianName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class UkrainianNameTest extends TestCase
{
    #[Test]
    #[DataProvider('provideNameOfShevchenkoJs')]
    public function Name_and_patronymic_get_the_vocative_of_shevchenko_js(
        string $name,
        string $vocative,
        Gender $gender,
    ): void {
        $ukrainianName = new UkrainianName();
        self::assertSame($vocative, $ukrainianName->vocative($name));
        self::assertSame($gender, $ukrainianName->gender($name));
    }

    /**
     * The tests of shevchenko-js, without the family name, which this library does not change.
     *
     * @return array<string, array{string, string, Gender}>
     */
    public static function provideNameOfShevchenkoJs(): array
    {
        /** @var list<array{gender: string, grammaticalCases: array{nominative: string, vocative: string}}> $names */
        $names = json_decode(
            (string) file_get_contents(__DIR__ . '/data/shevchenko-js-names.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $cases = [];
        foreach ($names as $name) {
            [, $givenName, $patronymic] = explode(' ', $name['grammaticalCases']['nominative']);
            [, $givenNameVocative, $patronymicVocative] = explode(' ', $name['grammaticalCases']['vocative']);
            $cases["$givenName $patronymic"] = [
                "$givenName $patronymic",
                "$givenNameVocative $patronymicVocative",
                Gender::from($name['gender']),
            ];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('provideName')]
    public function Name_gets_its_vocative(string $name, string $vocative, ?Gender $gender): void
    {
        $ukrainianName = new UkrainianName();
        self::assertSame($vocative, $ukrainianName->vocative($name));
        self::assertSame($gender, $ukrainianName->gender($name));
    }

    /** @return array<array{string, string, Gender|null}> */
    public static function provideName(): array
    {
        return [
            ['Олександр', 'Олександре', Gender::Masculine],
            ['Марія', 'Маріє', Gender::Feminine],
            ['Олег', 'Олегу', Gender::Masculine],
            ['Ігор', 'Ігорю', Gender::Masculine],
            ['Микола', 'Миколо', Gender::Masculine],
            ['Любов', 'Любове', Gender::Feminine],
            ['Оксана Любомирівна', 'Оксано Любомирівно', Gender::Feminine],
            ['Олександр Петрович', 'Олександре Петровичу', Gender::Masculine],
            'capitals, as in a plain text of Mautic' => ['ОЛЕКСАНДР', 'ОЛЕКСАНДРЕ', Gender::Masculine],
            ['олександр', 'олександре', Gender::Masculine],
            ["Мар'яна", "Мар'яно", Gender::Feminine],
            ['Мар’яна', 'Мар’яно', Gender::Feminine],
            ['Марʼяна', 'Марʼяно', Gender::Feminine],
            ['Анна-Марія', 'Анно-Маріє', Gender::Feminine],
            'й written as и and a combining breve' => ["Андріи\u{0306}", 'Андрію', Gender::Masculine],
            ['Олександр (Саша)', 'Олександре (Саша)', Gender::Masculine],
            ['  Олена ', '  Олено ', Gender::Feminine],
            'a salutation stays in the nominative' => ['Шановний пан', 'Шановний пане', Gender::Masculine],
            ['Шановна пані', 'Шановна пані', Gender::Feminine],
            ['пан', 'пане', Gender::Masculine],
            'a title before a name' => ['пан Олександр', 'пане Олександре', Gender::Masculine],
            ['Пані Олена Петрівна', 'Пані Олено Петрівно', Gender::Feminine],
            ['Шановна пані Олена', 'Шановна пані Олено', Gender::Feminine],
            'a salutation which is a name too' => ['Люба', 'Любо', Gender::Feminine],
            ['Люба Іванівна', 'Любо Іванівно', Gender::Feminine],
            ['Дорога Люба', 'Дорога Любо', Gender::Feminine],
            ['Мила', 'Мило', Gender::Feminine],
            'a family name like a patronymic of the other gender' => ['Ольга Шухевич', 'Ольго Шухевич', Gender::Feminine],
            'a family name like a patronymic' => ['Юрій Андрухович', 'Юрію Андруховичу', Gender::Masculine],
            'a family name like a Russian patronymic' => ['Олена Головна', 'Олено Головно', Gender::Feminine],
            'a man whose name the patterns take for a woman' => ['Сава', 'Саво', Gender::Masculine],
            ['Вова', 'Вово', Gender::Masculine],
            ['Петя', 'Петю', Gender::Masculine],
            'a name of both men and women' => ['Саша', 'Сашо', null],
            ['Женя', 'Женю', null],
            ['Саша Петрович', 'Сашо Петровичу', Gender::Masculine],
            'the Latin i of a Russian keyboard' => ['Вiталiй', 'Віталію', Gender::Masculine],
            'a title before a family name' => ['пані Петренко', 'пані Петренко', Gender::Feminine],
            'a title before no name' => ['Пані та панове', 'Пані та панове', Gender::Feminine],
            'a name which is a salutation too, before a family name' => ['Люба Шевченко', 'Любо Шевченко', Gender::Feminine],
            ['Мила Йовович', 'Мило Йовович', Gender::Feminine],
            ['Люба Олена', 'Люба Олено', Gender::Feminine],
            ['Мила пані', 'Мила пані', Gender::Feminine],
            ['пані Люба', 'пані Любо', Gender::Feminine],
            ['пані Олександра-Марія', 'пані Олександро-Маріє', Gender::Feminine],
            'a patronymic in Russian' => ['Ольга Петровна', 'Ольго Петровно', Gender::Feminine],
            ['Дорога Олена', 'Дорога Олено', Gender::Feminine],
            ['Друг', 'Друже', Gender::Masculine],
            ['Шановний друг', 'Шановний друже', Gender::Masculine],
            'a Latin transliteration' => ['Oleksandr', 'Oleksandr', null],
            ['Олександр Shevchenko', 'Олександре Shevchenko', Gender::Masculine],
            ['', '', null],
            ['12345', '12345', null],
            ['Шановний', 'Шановний', null],
        ];
    }

    #[Test]
    public function Given_gender_wins_over_the_detected_one(): void
    {
        $ukrainianName = new UkrainianName();
        self::assertSame('Сашо', $ukrainianName->vocative('Саша', Gender::Masculine));
        self::assertSame('Сашо', $ukrainianName->vocative('Саша', Gender::Feminine));
        self::assertSame('Женю', $ukrainianName->vocative('Женя', Gender::Masculine));
    }
}
