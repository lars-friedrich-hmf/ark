<?php

namespace App\Kiwix;

use Generator;
use RuntimeException;

/**
 * Reads the table of contents of a ZIM file: which entries exist and what type they are.
 * Kiwix serves single entries but cannot list them. Content is never read here, so nothing
 * has to be decompressed. Layout as in the openZIM file format, versions 5 and 6.
 */
final class ZimDirectory
{
    private const MAGIC = 0x044D495A;

    private const REDIRECT = 0xFFFF;

    /**
     * The file types an archive contains. They stand in a short list at its start, so this answers
     * at once, however many entries the archive has.
     *
     * @return list<string>
     */
    public static function types(string $file): array
    {
        $handle = @fopen($file, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Cannot open '.$file);
        }

        try {
            return self::header($handle, $file)[1];
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return Generator<int, array{path: string, title: string, type: string}> entries of the content namespace, redirects left out
     */
    public static function entries(string $file): Generator
    {
        $handle = @fopen($file, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Cannot open '.$file);
        }

        try {
            [$header, $types] = self::header($handle, $file);

            for ($index = 0; $index < $header['entries']; $index++) {
                fseek($handle, $header['pathPointers'] + $index * 8);
                fseek($handle, unpack('P', (string) fread($handle, 8))[1]);

                $entry = unpack('vtype/Cextra/anamespace/Vrevision', (string) fread($handle, 8));
                // A redirect carries one target index, everything else a cluster and a blob number.
                fseek($handle, $entry['type'] === self::REDIRECT ? 4 : 8, SEEK_CUR);
                $path = self::text($handle);
                $title = self::text($handle);

                if ($entry['type'] !== self::REDIRECT && $entry['namespace'] === 'C' && isset($types[$entry['type']])) {
                    yield ['path' => $path, 'title' => $title !== '' ? $title : $path, 'type' => $types[$entry['type']]];
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     * @return array{array<string, int|string>, list<string>} header fields and the list of file types
     */
    private static function header($handle, string $file): array
    {
        $start = (string) fread($handle, 64);
        $header = strlen($start) === 64
            ? unpack('Vmagic/vmajor/vminor/a16uuid/Ventries/Vclusters/PpathPointers/PtitlePointers/PclusterPointers/PmimeList', $start)
            : false;

        if ($header === false || $header['magic'] !== self::MAGIC) {
            throw new RuntimeException('Not a ZIM file: '.$file);
        }

        fseek($handle, $header['mimeList']);
        $types = [];
        while (($type = self::text($handle)) !== '') {
            $types[] = $type;
        }

        return [$header, $types];
    }

    /**
     * @param  resource  $handle
     */
    private static function text($handle): string
    {
        $text = '';

        while (($char = fgetc($handle)) !== false && $char !== "\0") {
            $text .= $char;
        }

        return $text;
    }
}
