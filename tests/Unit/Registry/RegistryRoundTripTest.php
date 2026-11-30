<?php

declare(strict_types=1);

use SnapMine\Codec\CodecProvider;
use SnapMine\Codec\Io\JsonIO;
use SnapMine\Registry\Registries;

/**
 * Fidelity test: every registry JSON file in resources/ must decode through
 * its codec and re-encode to exactly the same JSON structure. This proves
 * the codec declarations are faithful to the vanilla data.
 */
it('round-trips every registry entry through its codec', function () {
    $resourceDir = dirname(__DIR__, 3) . '/resources/registries';

    $count = 0;

    foreach (Registries::synced() as $key) {
        $pattern = $resourceDir . '/minecraft/' . $key->directory() . '/*.json';

        foreach (glob($pattern) ?: [] as $file) {
            $original = json_decode(file_get_contents($file), true);
            $filename = basename($file, '.json');

            $entry = JsonIO::decode($key->codec(), $original);
            expect($entry)->toBeInstanceOf(CodecProvider::class);

            $reEncoded = JsonIO::encode($key->codec(), $entry);

            expect(sortKeys($reEncoded))->toBe(
                sortKeys($original),
                "Registry entry $filename ({$key->id}) does not round-trip faithfully:\n" .
                    json_encode($original, JSON_PRETTY_PRINT) . "\nvs\n" .
                    json_encode($reEncoded, JSON_PRETTY_PRINT),
            );

            $count++;
        }
    }

    expect($count)->toBeGreaterThan(100);
});

/**
 * Recursively sorts map keys so that JSON key order (not significant) does
 * not break the comparison.
 */
function sortKeys(mixed $data): mixed
{
    if (!is_array($data)) {
        return $data;
    }

    if (array_is_list($data)) {
        return array_map(sortKeys(...), $data);
    }

    ksort($data);

    return array_map(sortKeys(...), $data);
}
