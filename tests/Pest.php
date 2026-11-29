<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Pointe l'application vers un dossier public temporaire contenant un faux build Vite,
 * pour exporter le site sans dépendre de « npm run build ».
 */
function fakeBuiltSiteAssets(string $publicPath): void
{
    File::ensureDirectoryExists("{$publicPath}/build/assets");
    File::put("{$publicPath}/build/manifest.json", json_encode([
        'resources/css/site.css' => ['file' => 'assets/site.css', 'src' => 'resources/css/site.css', 'isEntry' => true, 'assets' => ['assets/anybody.woff2']],
        'resources/js/site.js' => ['file' => 'assets/site.js', 'src' => 'resources/js/site.js', 'isEntry' => true],
        'resources/css/app.css' => ['file' => 'assets/app.css', 'src' => 'resources/css/app.css', 'isEntry' => true],
    ]));
    File::put("{$publicPath}/build/assets/site.css", '@font-face{src:url(/build/assets/anybody.woff2)}');
    File::put("{$publicPath}/build/assets/site.js", 'console.log("site")');
    File::put("{$publicPath}/build/assets/app.css", 'body{}');
    File::put("{$publicPath}/build/assets/anybody.woff2", 'font');
    File::put("{$publicPath}/favicon.svg", '<svg></svg>');

    app()->usePublicPath($publicPath);
}
