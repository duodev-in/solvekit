<?php

namespace App\Support;

/**
 * Links to DD Help (help.duodev.in), where SolveKit's help, bug reports and feature requests live
 * (DD Help G-07, DH-04, DH-11). The product is pre-selected on DD Help's forms.
 */
final class DdHelp
{
    /**
     * SolveKit's help home on DD Help.
     */
    public static function home(): string
    {
        return self::base().'/p/'.rawurlencode(self::product());
    }

    /**
     * DD Help's bug report form ("type=bug") or feature request form ("type=feature").
     */
    public static function feedback(string $type = 'bug'): string
    {
        return self::base().'/feedback/new?'.http_build_query([
            'product' => self::product(),
            'type' => $type === 'feature' ? 'feature' : 'bug',
        ]);
    }

    /**
     * The DD Help page of a report filed from SolveKit, with its access key in the #fragment
     * (DD Help reads it in the browser; it never reaches a server).
     */
    public static function report(string $reference, string $accessKey): string
    {
        return self::base().'/feedback/'.rawurlencode($reference).'#key='.rawurlencode($accessKey);
    }

    private static function base(): string
    {
        return rtrim((string) config('services.dd_help.url'), '/');
    }

    private static function product(): string
    {
        return (string) config('services.dd_help.product');
    }
}
