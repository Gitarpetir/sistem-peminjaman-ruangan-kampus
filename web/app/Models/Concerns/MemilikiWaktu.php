<?php

namespace App\Models\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait MemilikiWaktu
{
    protected function rentangJam(): Attribute
    {
        return Attribute::get(fn () => str_replace(':', '.', substr($this->jam_mulai, 0, 5).'–'.substr($this->jam_selesai, 0, 5)));
    }

    protected function waktuLengkap(): Attribute
    {
        return Attribute::get(fn () => $this->tanggal->copy()->locale('id')->translatedFormat('l, j F').', '.$this->rentang_jam);
    }

    protected function mulaiPada(): Attribute
    {
        return Attribute::get(fn (): CarbonInterface => $this->tanggal->copy()->setTimeFromTimeString($this->jam_mulai));
    }

    protected function selesaiPada(): Attribute
    {
        return Attribute::get(fn (): CarbonInterface => $this->tanggal->copy()->setTimeFromTimeString($this->jam_selesai));
    }
}
