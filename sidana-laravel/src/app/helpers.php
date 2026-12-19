<?php

if (! function_exists('rupiah')) {
    /** Format angka integer menjadi "Rp 1.250.000". */
    function rupiah(int|float|string|null $nilai): string
    {
        return 'Rp '.number_format((int) $nilai, 0, ',', '.');
    }
}
