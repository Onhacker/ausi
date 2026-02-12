<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Output extends CI_Output
{
    public function _display($output = '')
{
    if ($output == '') {
        $output = $this->final_output;
    }

    $content_type = $this->get_content_type();

    // ❗ JANGAN minify selain HTML
    if (
        strpos($content_type, 'text/html') !== false &&
        strpos($_SERVER['REQUEST_URI'], 'manifest') === false &&
        strpos($_SERVER['REQUEST_URI'], 'service_worker') === false
    ) {
        $output = $this->minify_html($output);
    }

    parent::_display($output);
}

   private function minify_html($html)
{
    $pattern = '#(?>[^<]+|<(?!/?(?:script|style)\b)[^<]*)+|<script\b[^>]*>.*?</script>|<style\b[^>]*>.*?</style>#is';
    preg_match_all($pattern, $html, $matches);
    $result = '';
    foreach ($matches[0] as $part) {
        if (preg_match('#^<script|^<style#i', $part)) {
            $result .= $part; // Jangan ubah isi <script> dan <style>
        } else {
            $minified = preg_replace([
                '/\s{2,}/',
                '/\n|\r|\t/',
                '/>\s+</'
            ], [' ', '', '><'], $part);
            $result .= $minified;
        }
    }
    return $result;
}

}
