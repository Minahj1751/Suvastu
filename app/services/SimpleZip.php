<?php
/**
 * Minimal ZIP writer (stored entries, no compression) so bulk CV downloads
 * work even when the PHP zip extension is not installed. Output is a valid
 * .zip readable by every common archiver.
 */
final class SimpleZip
{
    /**
     * @param array<int,array{data:string,name:string}> $entries
     */
    public static function build(array $entries): string
    {
        $out = '';
        $central = '';
        $offset = 0;

        foreach ($entries as $e) {
            $name = self::dosName((string)$e['name']);
            $data = (string)$e['data'];
            $crc = crc32($data);
            $size = strlen($data);

            $out .= "PK\x03\x04"
                . pack('v', 20)        // version needed
                . pack('v', 0x0800)    // UTF-8 filename flag
                . pack('v', 0)         // method: stored
                . pack('v', 0) . pack('v', 0) // mod time/date (DOS epoch)
                . pack('V', $crc)
                . pack('V', $size) . pack('V', $size)
                . pack('v', strlen($name)) . pack('v', 0)
                . $name . $data;

            $central .= "PK\x01\x02"
                . pack('v', 20) . pack('v', 20) . pack('v', 0x0800) . pack('v', 0)
                . pack('v', 0) . pack('v', 0)
                . pack('V', $crc)
                . pack('V', $size) . pack('V', $size)
                . pack('v', strlen($name)) . pack('v', 0) . pack('v', 0)
                . pack('v', 0) . pack('v', 0) . pack('V', 0)
                . pack('V', $offset)
                . $name;

            $offset += 30 + strlen($name) + $size;
        }

        $cdOffset = strlen($out);
        $cdSize = strlen($central);
        $count = count($entries);

        return $out . $central
            . "PK\x05\x06"
            . pack('v', 0) . pack('v', 0)
            . pack('v', $count) . pack('v', $count)
            . pack('V', $cdSize) . pack('V', $cdOffset)
            . pack('v', 0);
    }

    /** Keep entry names ASCII-safe; directories become trailing-slash entries' parents implicitly. */
    private static function dosName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = preg_replace('#/+#', '/', $name);
        $name = ltrim($name, '/');
        // Strip anything that could escape the archive or break parsers.
        $name = preg_replace('/[^\x20-\x7E]/', '_', $name);
        $name = str_replace(["\x00", ':', '*', '?', '"', '<', '>', '|'], '_', $name);
        return substr($name, 0, 200);
    }
}
