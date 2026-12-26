<?php

return [
    'length' => (int) env('OTP_LENGTH', 6),
    'expires_minutes' => (int) env('OTP_EXPIRES_MINUTES', 10),
    'resend_seconds' => (int) env('OTP_RESEND_SECONDS', 60),
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'max_sends_per_hour' => (int) env('OTP_MAX_SENDS_PER_HOUR', 5),
    'phone_demo' => filter_var(env('OTP_PHONE_DEMO', true), FILTER_VALIDATE_BOOLEAN),
    'registration_expires_minutes' => (int) env('OTP_REGISTRATION_EXPIRES_MINUTES', 30),
];
