<?php

namespace App\Services;

final class IntegrationSettings
{
    public static function googleConfigured(): bool
    {
        return self::hasValues('google', ['client_id', 'client_secret', 'redirect']);
    }

    public static function emailConfigured(): bool
    {
        return self::hasValues('emailjs', ['user_id', 'service_id', 'template_id']);
    }

    private static function hasValues(string $provider, array $keys): bool
    {
        foreach ($keys as $key) {
            $value = config("services.$provider.$key");
            // Laravel converts unquoted false in .env to a boolean.
            if (!is_string($value) || trim($value) === '') {
                return false;
            }
        }

        return true;
    }
}
