<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

abstract class DuskTestCase extends BaseTestCase
{
    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || ! str_ends_with(str_replace('\\', '/', $database), 'dusk.sqlite')) {
            throw new \RuntimeException(
                "Dusk dihentikan demi keamanan: koneksi harus sqlite (database/dusk.sqlite), saat ini {$connection} ({$database})."
            );
        }

        if (! file_exists($database)) {
            touch($database);
        }

        $this->artisan('migrate:fresh');
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--use-fake-ui-for-media-stream',
            '--use-fake-device-for-media-stream',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    /**
     * Tunggu navigasi penuh setelah klik tombol submit form agar tidak terjadi
     * race condition (StaleElementReferenceException) di ChromeDriver modern.
     */
    protected function newBrowser($driver): Browser
    {
        return new class($driver) extends Browser
        {
            public function click($selector = null)
            {
                if ($selector === null) {
                    return parent::click($selector);
                }

                $element = $this->resolver->findOrFail($selector);
                $willSubmit = (bool) $this->driver->executeScript(
                    'const el = arguments[0]; const btn = el.closest("button, input"); if (!btn || !btn.form) return false; const t = (btn.getAttribute("type") || (btn.tagName === "BUTTON" ? "submit" : "")).toLowerCase(); return t === "submit" && btn.form.checkValidity();',
                    [$element]
                );

                if (! $willSubmit) {
                    $element->click();

                    return $this;
                }

                $this->driver->executeScript('window.__duskPendingNav = true;');
                $element->click();

                $this->waitUsing(10, 50, function () {
                    try {
                        return (bool) $this->driver->executeScript(
                            'return window.__duskPendingNav !== true && document.readyState === "complete";'
                        );
                    } catch (\Throwable) {
                        return false;
                    }
                });

                return $this;
            }
        };
    }
}
