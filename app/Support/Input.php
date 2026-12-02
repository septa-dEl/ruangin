<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Baca isian query/form sebagai teks; nilai bukan skalar (mis. ?q[]=x) dianggap kosong, bukan galat 500. */
final class Input
{
    public static function text(Request $request, string $key): string
    {
        $v = $request->input($key);

        return is_scalar($v) ? (string) $v : '';
    }
}
