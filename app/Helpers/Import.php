<?php
namespace App\Helpers;
use Matrix\Exception;
trait Import
{
    private int $row_index = 0;
    private function translate($collection){
        foreach ($this->translatable as $item){
            foreach (config('app.locales') as $locale => $language){
                $collection[$item][$locale] = $collection[$item."_".$locale];
                unset($collection[$item."_".$locale]);
            }
        }
        return $collection;
    }
}
