# Alexa Music Skill Package

Package per lo streaming audio via Alexa in Laravel.

## Requisiti
- PHP ^7.4 | ^8.0
- Laravel ^8.0 | ^9.0 | ^10.0 | ^11.0

## Installazione
Aggiungi il package al tuo `composer.json` locale (o caricalo su repository privato):

```bash
composer require rboschin/music-dir
```

## Configurazione
Pubblica il file di configurazione:
```bash
php artisan vendor:publish --provider="Rbosc\MusicDir\AlexaMusicServiceProvider"
```
Il file `config/alexa.php` punta di default a `public/audio`.

## Rotte
Aggiungi la rotta nel tuo `routes/api.php`:
```php
use Rbosc\MusicDir\Http\Controllers\AlexaSkillController;
Route::post('/alexa-skill', [AlexaSkillController::class, 'handle']);
```
