[![Tests](https://github.com/granam/ukrainian-vocative/actions/workflows/run-tests.yml/badge.svg)](https://github.com/granam/ukrainian-vocative/actions/workflows/run-tests.yml)
[![License](https://poser.pugx.org/granam/ukrainian-vocative/license)](https://packagist.org/packages/granam/ukrainian-vocative)

# Ukrainian vocative

The vocative (кличний відмінок) of Ukrainian first names and patronymics, for a salutation in an email for example.

```bash
composer require granam/ukrainian-vocative
```

It needs PHP 8.2 or newer.

```php
<?php
use Granam\UkrainianVocative\Gender;
use Granam\UkrainianVocative\UkrainianName;

$name = new UkrainianName();
$name->vocative('Олександр'); // 'Олександре'
$name->vocative('Марія'); // 'Маріє'
$name->vocative('Оксана Любомирівна'); // 'Оксано Любомирівно'
$name->vocative('Олександр Петрович Шевченко'); // 'Олександре Петровичу Шевченко', the family name stays
$name->vocative('Шановний пан'); // 'Шановний пане'
$name->vocative('пані Олена'); // 'пані Олено'
$name->vocative('Петя'); // 'Петю'
$name->vocative('Саша', Gender::Feminine); // 'Сашо', with the gender you know
$name->gender('Олена'); // Gender::Feminine
```

- The first word is the given name. The word after it is a patronymic if it ends like one (-ович, -івна…), so a family
name such as *Андрухович* is converted too, unless the given name is known to be of the other gender (*Ольга Шухевич*).
Other words stay as they are.
- Salutations such as *Шановний* or *Дорога* stay in the nominative, as they should, and *пан*, *пані* or *панна*
take the vocative too. Before a name which is not known, a family name for example, they stay alone and give the
gender: `пані Петренко` stays as it is and is feminine.
- Diminutives of men in -а and -я, such as *Петя* or *Вова*, are known to be men's, and *Саша* or *Женя* to be
of both genders, so they get no gender.
- Letter case is kept: `ОЛЕКСАНДР` gives `ОЛЕКСАНДРЕ`.
- Without a gender it is guessed from the patronymic or the given name. If it can not be guessed, `gender()` returns
`null` and the name changes only if both genders give the same vocative.
- A name in the Latin script, *Oleksandr*, is left as it is, with no gender.

## Where the rules come from
The rules, the patterns of gender and the list of names with their gender are those of [shevchenko-js](https://github.com/tooleks/shevchenko-js) 4.0.3 by
Oleksandr, Tetyana and Anna Tolochko (MIT), generated into `src/data/rules.php` by `make rules`. Its own tests of 361 names
are the tests here too.

Checked against [VESUM](https://github.com/brown-uk/dict_uk), the dictionary of Ukrainian:
- of 590 common first names, 583 get a vocative the dictionary knows, and the gender of 588 is guessed right
- of all 5,325 first names there, the gender of 1,610 rare ones is not guessed and of 478 it is guessed wrong

That was checked once, on 17 December 2026; VESUM is not free for commercial use, so it is not part of the tests.

Both *Олегу* and *Олеже* are right, the rules give *Олегу*.

## Development
You need only Docker and `make`. `make ci` runs ECS, PHPStan and Rector on PHP 8.5 and the tests on PHP 8.2 to 8.5.
