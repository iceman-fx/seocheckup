<?php

namespace IcemanFx\Seocheckup;

/** Meldungstexte für den Browser: ein Array, einmal je Anfrage gebaut. */
final class Messages
{
    /** @return array<string, mixed> */
    public static function all(): array
    {
        return require __DIR__ . '/Core/messages.de.php';
    }
}
