<?php

namespace IcemanFx\Seocheckup\Rex5;

/** Message texts for the browser: one array, built once per request. */
final class Messages
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        return require Service::addon()->getPath('lib/Core/messages.de.php');
    }

    public static function json(): string
    {
        return (string) json_encode(self::all(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
