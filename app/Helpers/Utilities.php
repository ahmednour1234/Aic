<?php
namespace App\Helpers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
class Utilities
{
    public const PUBLISHED = 1;
    public const PENDING = 0;
    public static function trimParagraph($data): array|string|null
    {
        $re = '/<p.*?>|<pre.*?>|<\/p>|<\/pre>/m';
        return self::trimUnOrderedList(preg_replace($re, '', $data));
    }
    public static function trimUnOrderedList($data, $class='sharing'): array|string|null
    {
        $re = '/<ul.*?>/m';
        return preg_replace($re, "<ul class='{$class}'>", $data);
    }
    public static function trimOrderList($data, $class='number'): array|string|null
    {
        $re = '/<ol.*?>/m';
        return preg_replace($re, "<ol class='{$class}'>", $data);
    }
    private static function removeLocale($link){
        $segments = explode('/', $link);
        if (in_array($segments[0], array_keys(config('app.locales')))){
            unset($segments[0]);
            $link = implode('/', $segments);
        }
        return $link;
    }
    public static function getActiveLink($child): string
    {
        $link_url = trim($child->link, '/');
        $link_url = self::removeLocale($link_url);
        $request_url = trim(implode('/', request()->segments()), '/');
        $request_url = self::removeLocale($request_url);
        if ($link_url == $request_url)
            return "active";
        foreach($child->children ?? [] as $child){
            if (!isset($child->link))
                continue;
            $child_link_url = trim($child->link, '/');
            $child_link_url = self::removeLocale($child_link_url);
            if ($child_link_url == $request_url)
                return "active";
        }
        return "";
    }
    public static function str_replace_limit($search, $replace, $string, $limit = 1) {
        $pos = strpos($string, $search);
        if ($pos === false) {
            return $string;
        }
        $searchLen = strlen($search);
        for ($i = 0; $i < $limit; $i++) {
            $string = substr_replace($string, $replace, $pos, $searchLen);
            $pos = strpos($string, $search);
            if ($pos === false) {
                break;
            }
        }
        return $string;
    }
    static function getMimeType($fileName)
    {
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $fileName);
                finfo_close($finfo);
            }
        }
        if (is_null($mime) && function_exists('mime_content_type')) {
            $mime = mime_content_type($fileName);
        }
        if (is_null($mime)) {
            $extension = self::getTypeIcon(getTypeIcon);
            if (array_key_exists($extension, self::$mimeMap)) {
                $mime = self::$mimeMap[$extension];
            } else {
                $mime = "application/octet-stream";
            }
        }
        return $mime;
    }
    public static function slug($value, $separator = '-') {
        $value = mb_strtolower($value, 'UTF-8');
        foreach (static::charsArray() as $key => $val) {
            $value = str_replace($val, $key, $value);
        }
        $string = preg_replace('/[^\x20-\x7E\x{0621}-\x{063A}x{0641}-\x{064A}]/u', '', $value);
        $string = preg_replace("/[\s-]+/", " ", $string);
        return preg_replace("/[\s_]/", $separator, $string);
    }
    public static function getRealPhone($phone)
    {
        if (!$phone)
            return '';
        if (str_starts_with($phone, '962'))
            $phone = substr($phone, 3);
        if ($phone[0] === '0')
            $phone = substr($phone, 1);
        return $phone;
    }
    public static function convert_arabic_numbers_to_english_number($input){
        $numbers = [
            '.' => '0',
                    '١' => '1',
                    '٢' => '2',
                    '٣' => '3',
                    '٤' => '4',
                    '٥' => '6',
                    '٦' => '6',
                    '٧' => '7',
                    '٨' => '8',
                    '٩' => '9'
        ];
        foreach ($numbers as $arabic => $english){
            $numbers = str_replace($arabic, $english, $input);
        }
        return $numbers;
    }
    private static function removeInlineStyle($node, &$output_style): void
    {
        foreach ($node->childNodes as $child){
            if ($node instanceof \DOMText)
                continue;
            if ($inline_style = $node->getAttribute('style')){
                $node->removeAttribute('style');
                $inline_class_name = "inline-" . uuid_create();
                $output_style .= ".{$inline_class_name}{ {$inline_style} }\n";
                if ($element_class_name = $node->getAttribute('class'))
                    $node->removeAttribute('class');
                $element_class_name .= " " . $inline_class_name;
                $node->setAttribute('class', trim($element_class_name));
            }
            if ($node->hasChildNodes())
                Utilities::removeInlineStyle($child, $output_style);
        }
    }
    public static function view($viewPath, $content = [], $status=200, $headers=[]): bool|\Illuminate\Http\JsonResponse|string
    {
        $rendered_html = view($viewPath, $content)->render();
        if (config('app.env') == "production")
            $rendered_html = str_replace('site.', '', $rendered_html);
        $html = new \DOMDocument;
        libxml_use_internal_errors(true);
        $html->loadHTML($rendered_html);
        libxml_clear_errors();
        $style = "";
        Utilities::removeInlineStyle($html->getElementsByTagName('body')->item(0), $style);
        $inline_style_element = $html->createElement('style', $style);
        $html->getElementsByTagName('head')->item(0)->appendChild($inline_style_element);
        return $html->saveHTML();
    }
}
