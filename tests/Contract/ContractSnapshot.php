<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use PHPUnit\Framework\Assert;

trait ContractSnapshot
{
    /** @param array<mixed> $actual */
    protected function assertContract(string $name, array $actual): void
    {
        $file = __DIR__ . '/snapshots/' . $name . '.json';
        $json = json_encode(
            self::canonicalize(self::normalizeVolatile($actual)),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ) . "\n";

        $update = getenv('UPDATE_SNAPSHOTS') === '1';

        if ($update || !is_file($file))
        {
            if (!$update && getenv('CI') !== false)
                Assert::fail("Chýba snapshot '$name'. Vygeneruj ho lokálne a commitni.");

            if (!is_dir(dirname($file)))
                mkdir(dirname($file), 0777, true);

            file_put_contents($file, $json);
            fwrite(STDERR, sprintf("[snapshot] %s: %s\n", $update ? 'aktualizovaný' : 'VYTVORENÝ', 'skontroluj a commitni', $name));

            return;
        }

        Assert::assertSame(
            str_replace("\r\n", "\n", (string) file_get_contents($file)),
            $json,
            "Kontrakt '$name' sa zmenil."
        );
    }

    private static function normalizeVolatile(mixed $value) : mixed
    {
        if (is_array($value))
            return array_map(fn ($v) => self::normalizeVolatile($v), $value);

        if (is_string($value))
        {
            if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value))
                return '<uuid>';

            if (preg_match('/^[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}\.[A-Za-z0-9_-]{10,}$/', $value))
                return '<jwt>';
        }

        return $value;
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (!is_array($value))
            return $value;

        $value = array_map(static fn (mixed $v) => self::canonicalize($v), $value);

        if (!array_is_list($value))
            ksort($value, SORT_STRING);

        return $value;
    }
}
