<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Translation\PotentiallyTranslatedString;

class Recaptcha implements ValidationRule
{
    /**
     * Скільки секунд чекати відповіді Google, щоб завислий сервіс не тримав запит форми.
     */
    private const TIMEOUT_SECONDS = 5;

    private const MIN_SCORE = 0.5;

    /**
     * @param  string  $action  дія, з якою фронтенд викликав grecaptcha.execute(): токен іншої дії не приймається
     */
    public function __construct(private readonly string $action) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $response = Http::asForm()->timeout(self::TIMEOUT_SECONDS)->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);
        } catch (ConnectionException) {
            $fail('Не вдалося перевірити запит. Спробуйте ще раз за хвилину.');

            return;
        }

        if (! $response->json('success')
            || $response->json('action') !== $this->action
            || $response->json('score') < self::MIN_SCORE) {
            $fail('Система безпеки відхилила запит. Спробуйте ще раз.');
        }
    }
}
