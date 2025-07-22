<?php

namespace App\Validators;

class LoginValidator {

    public static function validate($data) {
        $errors = [];

        if (empty($data['login'])) {
            $errors[] = 'Login is required';
        }

        if (empty($data['password'])) {
            $errors[] = 'Password is required';
        }

        return $errors;
    }

}