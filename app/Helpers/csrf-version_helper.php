<?php

declare(strict_types=1);

if (! function_exists('csrf_token_version')) {
    function csrf_token_version(): int
    {
        $session = session();
        $fingerprint = hash('sha256', csrf_hash());
        $previousFingerprint = $session->get('_csrf_token_fingerprint');
        $storedVersion = $session->get('_csrf_token_version');
        $version = is_int($storedVersion) && $storedVersion >= 0 ? $storedVersion : 0;

        if (! is_string($previousFingerprint) || ! hash_equals($previousFingerprint, $fingerprint)) {
            $version++;
            $session->set('_csrf_token_fingerprint', $fingerprint);
            $session->set('_csrf_token_version', $version);
        }

        return $version;
    }
}
