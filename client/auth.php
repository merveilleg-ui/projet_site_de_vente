<?php

function normaliserEmail(string $email): string
{
    $email = trim($email);
    return function_exists('mb_strtolower')
        ? mb_strtolower($email, 'UTF-8')
        : strtolower($email);
}

function motDePasseValide(string $motDePasse): bool
{
    return strlen($motDePasse) >= 8
        && preg_match('/[A-Za-z]/', $motDePasse) === 1
        && preg_match('/[0-9]/', $motDePasse) === 1
        && preg_match('/[^A-Za-z0-9]/', $motDePasse) === 1;
}
