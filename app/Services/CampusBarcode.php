<?php

namespace App\Services;

final class CampusBarcode
{
    // Code 39 characters, in alternating bar/space order, starting at bit 8.
    // Set bits indicate wide elements. The asterisk is the start/stop character.
    private const PATTERNS = [
        '0' => 0x034, '1' => 0x121, '2' => 0x061, '3' => 0x160,
        '4' => 0x031, '5' => 0x130, '6' => 0x070, '7' => 0x025,
        '8' => 0x124, '9' => 0x064, 'A' => 0x109, 'B' => 0x049,
        'C' => 0x148, 'D' => 0x019, 'E' => 0x118, 'F' => 0x058,
        '-' => 0x085, '*' => 0x094,
    ];

    public static function studentSerial(int $studentId): string
    {
        if ($studentId < 1) {
            throw new \InvalidArgumentException('A student ID must be positive.');
        }

        // Start the first block at CE00. XOR is one-to-one and preserves higher
        // bits, so larger keys never wrap around and reuse a four-digit serial.
        return sprintf('%04X', ($studentId - 1) ^ 0xCE00);
    }

    /** @return array{serial: string, width: int, path: string} */
    public static function forStudent(int $studentId): array
    {
        return self::encode(self::studentSerial($studentId));
    }

    /** @return array{serial: string, width: int, path: string} */
    public static function forFaculty(int $facultyId): array
    {
        if ($facultyId < 1) {
            throw new \InvalidArgumentException('A faculty ID must be positive.');
        }

        // The hyphen keeps faculty codes distinct from every hexadecimal student code.
        return self::encode(sprintf('F-%04X', ($facultyId - 1) ^ 0xFA00));
    }

    private static function encode(string $serial): array
    {
        $x = 10; // Leave ten narrow modules clear at each end.
        $path = '';
        foreach (str_split('*'.$serial.'*') as $character) {
            $pattern = self::PATTERNS[$character];
            for ($bit = 8; $bit >= 0; --$bit) {
                $width = ($pattern & (1 << $bit)) ? 3 : 1;
                if ($bit % 2 === 0) {
                    $path .= "M{$x} 0h{$width}v22h-{$width}Z";
                }
                $x += $width;
            }
            ++$x; // One narrow space between characters.
        }

        return ['serial' => $serial, 'width' => $x - 1 + 10, 'path' => $path];
    }
}
