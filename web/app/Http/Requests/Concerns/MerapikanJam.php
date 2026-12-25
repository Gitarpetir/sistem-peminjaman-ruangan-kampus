<?php

namespace App\Http\Requests\Concerns;

trait MerapikanJam
{
    protected function rapikanJam(array $kolom): void
    {
        foreach ($kolom as $nama) {
            $jam = $this->input($nama);

            if (is_string($jam) && preg_match('/^(\d{1,2})(?:[.:](\d{2}))?$/', trim($jam), $bagian)) {
                $this->merge([$nama => sprintf('%02d:%s', $bagian[1], $bagian[2] ?? '00')]);
            }
        }
    }
}
