# Hinweise zu Drittanbietern

ARK selbst steht unter der MIT-Lizenz, siehe [LICENSE](LICENSE). ARK verwendet die folgende Software anderer. Sie bleibt unter ihrer jeweiligen Lizenz. Diese Übersicht ist eine Orientierung und keine Rechtsberatung. Maßgeblich sind die Lizenztexte der jeweiligen Projekte.

Stand: 22.12.2026.

## In den Container-Images

Die veröffentlichten Images enthalten neben ARK:

| Bestandteil | Verwendung | Lizenz |
|---|---|---|
| PHP 8.4 (offizielles Image `php:8.4-fpm-alpine`) | Laufzeit der Anwendung | PHP License 3.01 |
| nginx 1.30 (offizielles Image `nginx:1.30-alpine`) | Webserver | BSD-2-Clause |
| Alpine Linux 3.22 und seine Pakete | Grundsystem der Images | je Paket verschieden, unter anderem MIT, BSD und GPL |
| kiwix-tools 3.8.2 (`kiwix-serve`, `kiwix-manage`) | Ausliefern der Wissensarchive | GPL-3.0-or-later |
| dumb-init | Prozessverwaltung im Kiwix-Container | MIT |

Die Programme von kiwix-tools werden unverändert aus dem Image `ghcr.io/kiwix/kiwix-tools:3.8.2` des Kiwix-Projekts übernommen. Ihr Quelltext liegt unter <https://github.com/kiwix/kiwix-tools>, der der enthaltenen Bibliotheken unter <https://github.com/kiwix/libkiwix> und <https://github.com/openzim/libzim>. ARK spricht Kiwix nur über HTTP an und enthält keinen Code daraus.

## Im Browser ausgelieferte Dateien

| Bestandteil | Version | Lizenz |
|---|---|---|
| Alpine.js | 3.17.6 | MIT |
| Schrift Geist (über `@fontsource-variable/geist`) | 5.3.1 | SIL Open Font License 1.1 |
| Schrift Geist Mono (über `@fontsource-variable/geist-mono`) | 5.3.1 | SIL Open Font License 1.1 |
| Schrift Source Serif 4 (über `@fontsource-variable/source-serif-4`) | 5.3.2 | SIL Open Font License 1.1 |
| Tailwind CSS (nur das erzeugte Stylesheet) | 4.3.5 | MIT |

Die Verwaltung liefert zusätzlich die Skripte und Stile von Filament und Livewire aus, siehe die folgende Liste. ARK lädt keine Schriften, Skripte oder Bilder von fremden Servern.

## PHP-Bibliotheken

Im Image enthalten sind die 112 Pakete ohne Entwicklungswerkzeuge. Ihre Lizenztexte liegen im Image jeweils unter `vendor/<paket>/`. Die Liste stammt aus `composer licenses --no-dev`.

| Paket | Version | Lizenz |
|---|---|---|
| anourvalar/eloquent-serialize | 1.3.13 | MIT |
| blade-ui-kit/blade-heroicons | 2.7.0 | MIT |
| blade-ui-kit/blade-icons | 1.11.0 | MIT |
| brick/math | 1.0.0 | MIT |
| carbonphp/carbon-doctrine-types | 3.2.1 | MIT |
| chillerlan/php-qrcode | 5.0.5 | MIT oder Apache-2.0 |
| chillerlan/php-settings-container | 3.3.0 | MIT |
| composer/class-map-generator | 1.9.2 | MIT |
| composer/pcre | 3.4.0 | MIT |
| danharrin/date-format-converter | v0.3.1 | MIT |
| danharrin/livewire-rate-limiting | v2.3.0 | MIT |
| dflydev/dot-access-data | v3.0.3 | MIT |
| doctrine/inflector | 2.1.1 | MIT |
| doctrine/lexer | 3.0.3 | MIT |
| dragonmantank/cron-expression | v3.6.1 | MIT |
| egulias/email-validator | 4.0.5 | MIT |
| filament/actions | v5.12.7 | MIT |
| filament/filament | v5.12.7 | MIT |
| filament/forms | v5.12.7 | MIT |
| filament/infolists | v5.12.7 | MIT |
| filament/notifications | v5.12.7 | MIT |
| filament/query-builder | v5.12.7 | MIT |
| filament/schemas | v5.12.7 | MIT |
| filament/support | v5.12.7 | MIT |
| filament/tables | v5.12.7 | MIT |
| filament/widgets | v5.12.7 | MIT |
| fruitcake/php-cors | v1.4.0 | MIT |
| graham-campbell/result-type | v1.2.0 | MIT |
| guzzlehttp/guzzle | 8.8.1 | MIT |
| guzzlehttp/promises | 3.2.0 | MIT |
| guzzlehttp/psr7 | 3.7.0 | MIT |
| guzzlehttp/uri-template | v2.0.1 | MIT |
| kirschbaum-development/eloquent-power-joins | 4.3.7 | MIT |
| laravel/framework | v13.48.0 | MIT |
| laravel/prompts | v0.3.29 | MIT |
| laravel/serializable-closure | v2.2.0 | MIT |
| laravel/tinker | v3.2.0 | MIT |
| league/commonmark | 2.11.1 | BSD-3-Clause |
| league/config | v1.2.0 | BSD-3-Clause |
| league/csv | 9.31.1 | MIT |
| league/flysystem | 3.36.0 | MIT |
| league/flysystem-local | 3.35.3 | MIT |
| league/mime-type-detection | 1.17.0 | MIT |
| league/uri | 7.10.1 | MIT |
| league/uri-components | 7.10.1 | MIT |
| league/uri-interfaces | 7.10.1 | MIT |
| livewire/livewire | v4.4.13 | MIT |
| monolog/monolog | 3.14.0 | MIT |
| nesbot/carbon | 3.16.0 | MIT |
| nette/php-generator | v4.2.5 | BSD-3-Clause oder GPL-2.0-only oder GPL-3.0-only |
| nette/schema | v1.4.0 | BSD-3-Clause oder GPL-2.0-only oder GPL-3.0-only |
| nette/utils | v4.1.6 | BSD-3-Clause oder GPL-2.0-only oder GPL-3.0-only |
| nikic/php-parser | v5.10.0 | BSD-3-Clause |
| nunomaduro/termwind | v2.4.1 | MIT |
| openspout/openspout | v4.33.0 | MIT |
| paragonie/constant_time_encoding | v3.1.5 | MIT |
| phpoption/phpoption | 1.10.0 | Apache-2.0 |
| pragmarx/google2fa | v9.1.0 | MIT |
| pragmarx/google2fa-qrcode | v4.0.0 | MIT |
| psr/clock | 1.0.0 | MIT |
| psr/container | 2.0.2 | MIT |
| psr/event-dispatcher | 1.0.0 | MIT |
| psr/http-client | 1.0.3 | MIT |
| psr/http-factory | 1.1.0 | MIT |
| psr/http-message | 2.0 | MIT |
| psr/log | 3.0.2 | MIT |
| psr/simple-cache | 3.0.0 | MIT |
| psy/psysh | v0.12.24 | MIT |
| ramsey/collection | 2.1.1 | MIT |
| ramsey/uuid | 4.10.0 | MIT |
| ryangjchandler/blade-capture-directive | v1.1.1 | MIT |
| scrivo/highlight.php | v9.18.1.10 | BSD-3-Clause |
| spatie/invade | 2.2.0 | MIT |
| spatie/laravel-package-tools | 1.93.3 | MIT |
| spatie/shiki-php | 2.4.0 | MIT |
| symfony/clock | v8.2.0 | MIT |
| symfony/console | v8.2.2 | MIT |
| symfony/css-selector | v8.2.1 | MIT |
| symfony/deprecation-contracts | v3.8.1 | MIT |
| symfony/error-handler | v8.2.2 | MIT |
| symfony/event-dispatcher | v8.2.1 | MIT |
| symfony/event-dispatcher-contracts | v3.8.1 | MIT |
| symfony/finder | v8.2.2 | MIT |
| symfony/html-sanitizer | v8.2.2 | MIT |
| symfony/http-foundation | v8.2.2 | MIT |
| symfony/http-kernel | v8.2.2 | MIT |
| symfony/mailer | v8.2.2 | MIT |
| symfony/mime | v8.2.2 | MIT |
| symfony/polyfill-ctype | v1.37.0 | MIT |
| symfony/polyfill-deepclone | v1.44.1 | MIT |
| symfony/polyfill-intl-grapheme | v1.44.1 | MIT |
| symfony/polyfill-intl-idn | v1.43.0 | MIT |
| symfony/polyfill-intl-normalizer | v1.43.0 | MIT |
| symfony/polyfill-mbstring | v1.44.1 | MIT |
| symfony/polyfill-php80 | v1.43.0 | MIT |
| symfony/polyfill-php82 | v1.43.0 | MIT |
| symfony/polyfill-php84 | v1.43.0 | MIT |
| symfony/polyfill-php85 | v1.44.0 | MIT |
| symfony/polyfill-php86 | v1.44.1 | MIT |
| symfony/polyfill-time | v1.42.0 | MIT |
| symfony/process | v8.2.2 | MIT |
| symfony/routing | v8.2.2 | MIT |
| symfony/service-contracts | v3.8.1 | MIT |
| symfony/string | v8.2.2 | MIT |
| symfony/translation | v8.2.2 | MIT |
| symfony/translation-contracts | v3.8.1 | MIT |
| symfony/uid | v8.2.1 | MIT |
| symfony/var-dumper | v8.2.1 | MIT |
| tijsverkoyen/css-to-inline-styles | v2.4.0 | BSD-3-Clause |
| ueberdosis/tiptap-php | 2.2.1 | MIT |
| vlucas/phpdotenv | v5.8.1 | BSD-3-Clause |
| voku/portable-ascii | 2.1.1 | MIT |

## Nur für Entwicklung und Bau

Vite, das Tailwind-Plugin, PHPUnit, Pint und weitere Werkzeuge werden nur zum Bauen und Testen verwendet und nicht ausgeliefert. Ihre Lizenzen nennen `composer licenses` und die Paketdateien unter `node_modules`.

## Inhalte

Wissensarchive gehören nicht zu ARK und werden nicht mitgeliefert. Jedes Archiv hat eine eigene Lizenz, bei Wikipedia zum Beispiel CC BY-SA. ARK zeigt den Quellenhinweis unter jedem Artikel an.
