<?php

const CSRF_TOKEN_COUNT = 5;

function getToken(): string
{
    if (
        !isset($_SESSION['csrf_tokens'])
        || !is_array($_SESSION['csrf_tokens'])
        || count($_SESSION['csrf_tokens']) !== CSRF_TOKEN_COUNT
    ) {
        $_SESSION['csrf_tokens'] = [];

        for ($i = 0; $i < CSRF_TOKEN_COUNT; $i++) {
            $_SESSION['csrf_tokens'][] = md5((string) rand());
        }
    } else {
        array_shift($_SESSION['csrf_tokens']);
        $_SESSION['csrf_tokens'][] = md5((string) rand());
    }

    return $_SESSION['csrf_tokens'][CSRF_TOKEN_COUNT - 1];
}

function isTokenNotValid($token): bool
{
    return !is_string($token)
        || !in_array($token, $_SESSION['csrf_tokens'] ?? [], true);
}
