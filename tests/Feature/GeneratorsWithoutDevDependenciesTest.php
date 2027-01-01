<?php

use App\Generators\IbanGenerator;
use App\Generators\PersonGenerator;

it('does not use Faker in application code, because production installs without dev dependencies', function () {
    $offenders = collect(File::allFiles(app_path()))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === 'php')
        // The one place that may use Faker: it is only offered while Faker is installed.
        ->reject(fn (SplFileInfo $file): bool => $file->getRelativePathname() === 'Support/FakerGenerator.php')
        ->filter(fn (SplFileInfo $file): bool => preg_match('/\bfake\s*\(|Faker\\\\/', file_get_contents($file->getPathname())) === 1)
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->values()
        ->all();

    expect($offenders)->toBe([]);
});

/**
 * The IBAN check of ISO 13616: move the first four characters to the back, letters become
 * 10-35, and the number modulo 97 must be 1.
 */
function ibanPassesIsoCheck(string $iban): bool
{
    $digits = collect(str_split(substr($iban, 4).substr($iban, 0, 4)))
        ->map(fn (string $character): string => ctype_alpha($character) ? (string) (ord($character) - 55) : $character)
        ->implode('');
    $remainder = 0;

    foreach (str_split($digits) as $digit) {
        $remainder = ($remainder * 10 + (int) $digit) % 97;
    }

    return $remainder === 1;
}

it('generates IBANs with the right length and a valid check number for every offered country', function () {
    $lengths = ['BE' => 16, 'DE' => 22, 'ES' => 24, 'FR' => 27, 'GB' => 22, 'NL' => 18];
    $generator = new IbanGenerator;

    expect(array_keys($generator->settings()['country']['options']))->toEqualCanonicalizing(array_keys($lengths));

    foreach ($lengths as $country => $length) {
        foreach (range(1, 50) as $attempt) {
            $iban = $generator->generate(['country' => $country])['IBAN'];

            expect($iban)->toHaveLength($length)->toStartWith($country)->toMatch('/^[A-Z]{2}[0-9]{2}[A-Z0-9]+$/');
            expect(ibanPassesIsoCheck($iban))->toBeTrue("$iban fails the IBAN check");
        }
    }
});

describe('numbers that can never belong to a real account', function () {
    it('uses the bank code TEST for the Netherlands and the United Kingdom', function () {
        foreach (['NL', 'GB'] as $country) {
            foreach (range(1, 20) as $attempt) {
                $iban = (new IbanGenerator)->generate(['country' => $country])['IBAN'];

                expect(substr($iban, 4, 4))->toBe('TEST');
            }
        }
    });

    it('uses a German bank code outside the clearing areas 1 to 8', function () {
        foreach (range(1, 50) as $attempt) {
            expect(substr((new IbanGenerator)->generate(['country' => 'DE'])['IBAN'], 4, 1))->toBe('0');
        }
    });

    it('gets the national check digits of Belgium, France and Spain wrong on purpose', function () {
        $generator = new IbanGenerator;

        foreach (range(1, 200) as $attempt) {
            $be = substr($generator->generate(['country' => 'BE'])['IBAN'], 4);
            expect((int) substr($be, 10, 2))->not->toBe((int) substr($be, 0, 10) % 97 ?: 97);

            $fr = substr($generator->generate(['country' => 'FR'])['IBAN'], 4);
            $key = 97 - ((89 * (int) substr($fr, 0, 5) + 15 * (int) substr($fr, 5, 5) + 3 * (int) substr($fr, 10, 11)) % 97);
            expect((int) substr($fr, 21, 2))->not->toBe($key);

            $es = substr($generator->generate(['country' => 'ES'])['IBAN'], 4);
            $control = function (string $digits): int {
                $weights = [1, 2, 4, 8, 5, 10, 9, 7, 3, 6];
                $sum = 0;
                foreach (str_split($digits) as $position => $digit) {
                    $sum += (int) $digit * $weights[$position];
                }

                return match ($result = 11 - ($sum % 11)) {
                    11 => 0,
                    10 => 1,
                    default => $result,
                };
            };
            expect((int) $es[8])->not->toBe($control('00'.substr($es, 0, 8)));
        }
    });
});

it('validates a known real IBAN with the same check, so the check itself is right', function () {
    $iban = 'NL91ABNA0417164300';
    $digits = collect(str_split(substr($iban, 4).substr($iban, 0, 4)))
        ->map(fn (string $character): string => ctype_alpha($character) ? (string) (ord($character) - 55) : $character)
        ->implode('');
    $remainder = 0;
    foreach (str_split($digits) as $digit) {
        $remainder = ($remainder * 10 + (int) $digit) % 97;
    }

    expect($remainder)->toBe(1);
});

it('generates a name and a safe example email address', function () {
    $person = app(PersonGenerator::class)->generate();

    expect(array_keys($person))->toBe(['Name', 'Email'])
        ->and($person['Name'])->not->toBeEmpty()
        ->and($person['Email'])->toBeEmail()->toMatch('/@example\.(com|org|net)$/');
});

describe('Faker as an option for later', function () {
    it('has a Faker base class that works while Faker is installed', function () {
        $generator = new class extends App\Support\FakerGenerator
        {
            public function key(): string
            {
                return 'test';
            }

            public function name(): string
            {
                return 'Test';
            }

            public function settings(): array
            {
                return [];
            }

            public function generate(array $settings = []): array
            {
                return ['City' => $this->faker()->city()];
            }
        };

        expect(App\Support\FakerGenerator::isAvailable())->toBeTrue()
            ->and($generator->generate()['City'])->toBeString()->not->toBeEmpty();
    });
});
