<?php

if (! function_exists('format_rupiah')) {
    function format_rupiah(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);

        return 'Rp '.number_format($value, 0, ',', '.');
    }
}
