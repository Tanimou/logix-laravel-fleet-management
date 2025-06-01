<?php

namespace App\Services;

class PasswordGenerator
{
    public static function generate(): string
    {
        $letters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $numbers = '0123456789';
        
        // Get 4 random letters
        $password = '';
        for ($i = 0; $i < 4; $i++) {
            $password .= $letters[rand(0, strlen($letters) - 1)];
        }
        
        // Get 2 random numbers
        for ($i = 0; $i < 2; $i++) {
            $password .= $numbers[rand(0, strlen($numbers) - 1)];
        }
        
        // Shuffle the password
        return str_shuffle($password);
    }
}
