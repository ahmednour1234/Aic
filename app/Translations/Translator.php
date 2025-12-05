<?php
namespace App\Translations;
use Illuminate\Support\Arr;
class Translator extends \Illuminate\Translation\Translator
{
    public function get($key, array $replace = [], $locale = null, $fallback = true): array|string|null
    {
        $locale = $locale ?? $this->locale;
        $value = parent::get($key, $replace, $locale, $fallback);
        if (config('app.debug') && $value === $key && count(explode('.', $value)) == 1) {
            $lines = $this->loader->load($locale, 'admin');
            if (!Arr::has($lines, $value)) {
                return $value;
            }
        }
        return $value;
    }
}