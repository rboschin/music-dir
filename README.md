# Alexa Music Skill Package

Laravel package for streaming sequential audio tracks via an Alexa Custom Skill, featuring seamless track queuing and metadata display for screen-enabled devices.

## Requirements

- PHP ^8.0
- Laravel ^9.0 | ^10.0 | ^11.0 | ^12.0 | ^13.0
- `james-heinrich/getid3` ^1.9

## Installation

Add the package repository to your project's `composer.json` (or via Packagist) and require it:

```bash
composer require rboschin/music-dir
```

## Configuration

Publish the configuration file:

```bash
php artisan vendor:publish --tag=alexa-config
```

The configuration file `config/alexa.php` sets the audio directory location (defaulting to `public/audio`).

## Routing

Register the skill endpoint in your `routes/api.php`:

```php
use Rbosc\MusicDir\Http\Controllers\AlexaSkillController;

Route::post('/alexa-skill', [AlexaSkillController::class, 'handle']);
```

## Setting up your Alexa Skill

To use this package, you must create an Alexa Custom Skill in the [Alexa Developer Console](https://developer.amazon.com/alexa/console/ask).

1. **Interfaces**: You **must** enable the **Audio Player** interface in your skill's "Interfaces" configuration tab.
2. **Endpoint**: Set your skill's endpoint to the URL where you registered the `/alexa-skill` route (e.g., `https://your-domain.com/api/alexa-skill`).
3. **Interaction Model**: Import the included `interaction.json` file into the **JSON Editor** in the Alexa Developer Console, or copy its structure to set up the required intents.

### Interaction Model Example (`interaction.json`)

You can find a ready-to-use interaction model file in `interaction.json` at the root of this package:

```json
{
  "interactionModel": {
    "languageModel": {
      "invocationName": "my music player",
      "intents": [
        {
          "name": "AMAZON.CancelIntent",
          "samples": []
        },
        {
          "name": "AMAZON.HelpIntent",
          "samples": []
        },
        {
          "name": "AMAZON.StopIntent",
          "samples": []
        },
        {
          "name": "AMAZON.PauseIntent",
          "samples": []
        },
        {
          "name": "AMAZON.ResumeIntent",
          "samples": []
        },
        {
          "name": "AMAZON.NextIntent",
          "samples": []
        },
        {
          "name": "AMAZON.PreviousIntent",
          "samples": []
        },
        {
          "name": "PlayMusicIntent",
          "slots": [],
          "samples": [
            "play music",
            "start playing",
            "play audio",
            "start music"
          ]
        }
      ],
      "types": []
    }
  }
}
```

### Recommended Resources

For up-to-date guidance on building Alexa Skills, consult the official documentation:

- [Alexa Skills Kit (ASK) Documentation](https://developer.amazon.com/en-US/docs/alexa/ask-overviews/build-skills-with-the-alexa-skills-kit.html)
- [Audio Player Interface Documentation](https://developer.amazon.com/en-US/docs/alexa/custom-skills/audioplayer-interface-reference.html)
