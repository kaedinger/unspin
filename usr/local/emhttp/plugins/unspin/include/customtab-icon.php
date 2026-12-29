<?php
/* Custom Tabs icon: a tab of the Custom Tabs plugin that shows this plugin's page gets the
 * plugin's own icon (Custom Tabs' "Azure / Gray Icon" field), if that field is empty.
 * Call it when the plugin's page opens; the menu shows the icon from the next page load.
 *
 * The same file works in any plugin:
 *   customtab_icon('/usr/local/emhttp/plugins/<plugin>/<Plugin>.page');
 * The icon is the .page's Icon="<font awesome name>", looked up in Unraid's font-awesome.css.
 * For a .page whose Icon is an image, pass the Font Awesome code: customtab_icon($page, 'f1b3'). */

if (!function_exists('customtab_icon')) {

function customtab_icon(string $pageFile, string $code = ''): void {
    $cfgFile = '/boot/config/plugins/customtab/customtab.json';
    $create  = '/usr/local/emhttp/plugins/customtab/scripts/createTab.php';
    if (!is_file($create) || !is_file($cfgFile)) return;   // Custom Tabs not installed or no tabs
    $tabs = json_decode((string)@file_get_contents($cfgFile), true);
    if (!is_array($tabs)) return;

    // built-in page tabs showing this page, with no icon of their own
    $real = realpath($pageFile) ?: $pageFile;
    $hits = [];
    foreach ($tabs as $i => $t) {
        if (!is_array($t) || ($t['selectPage'] ?? '') !== 'page' || trim((string)($t['fontawesome'] ?? '')) !== '') continue;
        $p = (string)($t['page'] ?? '');
        if ($p !== '' && ($p === $pageFile || realpath($p) === $real)) $hits[] = $i;
    }
    if (!$hits) return;

    if ($code === '') $code = customtab_icon_code($pageFile);
    if (!preg_match('/^f[0-9a-f]{3}$/i', $code)) return;
    foreach ($hits as $i) $tabs[$i]['fontawesome'] = strtolower($code);

    // written as Custom Tabs writes it; then its own script rebuilds the tab pages (as its Apply)
    $tmp = "$cfgFile.tmp";
    if (@file_put_contents($tmp, json_encode($tabs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false
        || !@rename($tmp, $cfgFile)) { @unlink($tmp); return; }
    exec(escapeshellarg($create) . ' >/dev/null 2>&1');
}

// "cubes" in the .page's Icon="cubes" (or "fa-cubes") -> "f1b3"; '' for an image or an unknown name.
function customtab_icon_code(string $pageFile): string {
    $page = (string)@file_get_contents($pageFile);
    $head = preg_split('/^-{3,4}\s*$/m', $page, 2)[0];
    if (!preg_match('/^Icon\s*=\s*["\']?([a-z0-9-]+)["\']?\s*$/mi', $head, $m)) return '';
    $name = preg_replace('/^fa-/', '', strtolower($m[1]));
    $css = (string)@file_get_contents('/usr/local/emhttp/webGui/styles/font-awesome.css');
    // aliases share one rule: ".fa-a:before,.fa-b:before{content:"\f000"}"
    return preg_match('/\.fa-' . preg_quote($name, '/') . ':before[^{]*\{\s*content:\s*"\\\\(f[0-9a-f]{3})"/i', $css, $c)
        ? strtolower($c[1]) : '';
}

}
