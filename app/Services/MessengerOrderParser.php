<?php

namespace App\Services;

/**
 * MessengerOrderParser — pure function, no DB.
 *
 * Turns a customer's free-text Messenger order (Bangla / Banglish) into
 * structured fields: name, phone, address, product codes, and the raw note.
 */
class MessengerOrderParser
{
    /**
     * Convert Bangla digits (০-৯) and Arabic-Indic digits (٠-٩, ۰-۹) to 0-9.
     */
    public static function normalizeBanglaDigits(string $text): string
    {
        $bangla = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];
        $arabicIndic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $extendedArabicIndic = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace(
            array_merge($bangla, $arabicIndic, $extendedArabicIndic),
            array_merge($latin, $latin, $latin),
            $text
        );
    }

    /**
     * Parse raw Messenger text.
     *
     * @return array{name: string|null, phone: string|null, address: string|null, codes: string[], note: string}
     */
    public static function parse(string $rawText): array
    {
        $raw = trim($rawText);
        $text = self::normalizeBanglaDigits($raw);

        // --- Phone: first 01XXXXXXXXX (11 digits starting with 01). ---
        $phone = null;
        if (preg_match('/\b01[3-9]\d{8}\b/', $text, $m)) {
            $phone = $m[0];
        } elseif (preg_match('/\b01\d{9}\b/', $text, $m)) {
            $phone = $m[0];
        }

        // --- Product codes: TAN-001 style, and bare numbers. ---
        $codes = [];
        // Prefixed codes: 2-5 letters, optional hyphen/space, 1-4 digits.
        if (preg_match_all('/\b([A-Z]{2,5})[-\s]?(\d{1,4})\b/', $text, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $code = strtoupper($match[1]).'-'.str_pad($match[2], 3, '0', STR_PAD_LEFT);
                // Skip anything that is actually part of the phone number.
                if ($phone !== null && str_contains($phone, $match[2])) {
                    continue;
                }
                $codes[] = $code;
            }
        }
        // Bare numbers: a line that is just a code, optionally after "code:".
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^(?:code|কোড|no|নং)\s*[:\-]?\s*(\d{3,4})$/i', $line, $m)) {
                $codes[] = $m[1];
            } elseif (preg_match('/^(\d{3,4})$/', $line, $m) && $phone === null) {
                // A lone 3-4 digit line with no phone in the message is a code.
                $codes[] = $m[1];
            }
        }
        $codes = array_values(array_unique($codes));

        // --- Name: first meaningful line that is not a phone, code, or address label. ---
        $name = null;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if ($phone !== null && str_contains($line, $phone)) {
                continue;
            }
            if (preg_match('/\b[A-Z]{2,5}[-\s]?\d{1,4}\b/', $line)) {
                continue;
            }
            if (preg_match('/^(?:name|নাম|address|ঠিকানা|phone|ফোন|mobile|মোবাইল)\s*[:\-]/iu', $line)) {
                if (preg_match('/^(?:name|নাম)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                    $name = trim($m[1]);
                }
                continue;
            }
            $name = $line;
            break;
        }
        // Strip a leading "name:" style label if the first line carried it.
        if ($name !== null) {
            $name = trim(preg_replace('/^(?:name|নাম)\s*[:\-]\s*/iu', '', $name));
        }

        // --- Address: lines after the phone line (or after the name, when no phone). ---
        $address = null;
        $addressLines = [];
        $phoneLineIndex = null;
        foreach ($lines as $i => $line) {
            if ($phone !== null && str_contains($line, $phone)) {
                $phoneLineIndex = $i;
                break;
            }
        }
        $start = $phoneLineIndex !== null ? $phoneLineIndex + 1 : 1;
        for ($i = $start; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }
            // Skip lines that are only a product code.
            if (preg_match('/^(?:[A-Z]{2,5}[-\s]?\d{1,4}|\d{3,4})$/', $line)) {
                continue;
            }
            // A labelled address line contributes its value.
            if (preg_match('/^(?:address|ঠিকানা)\s*[:\-]\s*(.+)$/iu', $line, $m)) {
                $addressLines[] = trim($m[1]);
                continue;
            }
            $addressLines[] = $line;
        }
        if ($addressLines !== []) {
            $address = implode(', ', $addressLines);
        }

        return [
            'name' => $name !== '' ? $name : null,
            'phone' => $phone,
            'address' => $address !== '' ? $address : null,
            'codes' => $codes,
            'note' => $raw,
        ];
    }

    // Instance wrappers so callers can use either style.
    public function normalize(string $text): string
    {
        return self::normalizeBanglaDigits($text);
    }

    public function parseText(string $rawText): array
    {
        return self::parse($rawText);
    }
}
