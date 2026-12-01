<?php

namespace Rbosc\MusicDir\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Routing\Controller;

class AlexaSkillController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $data = $request->json()->all();
        $type = $data['request']['type'] ?? '';

        Log::info('Alexa request received', ['type' => $type]);

        return match (true) {
            $type === 'LaunchRequest', $type === 'IntentRequest' => $this->playNextTrack($data, true),
            $type === 'AudioPlayer.PlaybackNearlyFinished' => $this->enqueueNextTrack($data),
            $type === 'AudioPlayer.PlaybackFinished' => $this->playNextTrack($data, false),
            $type === 'AudioPlayer.PlaybackStopped',
            $type === 'AudioPlayer.PlaybackPlayerUnavailable',
            $type === 'SessionEndedRequest' => $this->buildEmptyResponse(),
            $type === 'System.ExceptionEncountered',
            $type === 'SystemException' => $this->logSystemException($data),
            $type === 'AudioPlayer.PlaybackFailed' => $this->logPlaybackFailure($data),
            strpos($type, 'AudioPlayer.') === 0 => $this->buildEmptyResponse(),
            $type !== '' => $this->buildUnknownCommandResponse(),
            default => $this->buildEmptyResponse(),
        };
    }

    private function getPersistentKey(array $data): string
    {
        $userId = $data['context']['System']['user']['userId'] ?? ($data['session']['user']['userId'] ?? 'anonymous');
        return 'alexa_playlist_'.md5($userId);
    }

    private function playNextTrack(array $data, bool $reset): JsonResponse
    {
        $files = $this->availableAudioFiles();

        if (empty($files)) {
            return response()->json([
                'version' => '1.0',
                'response' => [
                    'outputSpeech' => ['type' => 'PlainText', 'text' => 'Nessun brano disponibile.'],
                    'shouldEndSession' => true,
                ],
            ]);
        }

        $key = $this->getPersistentKey($data);
        $playlist = Cache::get($key, []);

        if ($reset || empty($playlist)) {
            shuffle($files);
            $playlist = $files;
        }

        $file = array_shift($playlist);

        if ($file === null) {
            shuffle($files);
            $playlist = $files;
            $file = array_shift($playlist);
        }

        if ($file === ($data['request']['token'] ?? '') && count($playlist) > 0 && count($files) > 1) {
            $playlist[] = $file;
            $file = array_shift($playlist);
        }

        Cache::put($key, $playlist, 86400);

        $token = substr(md5($file), 0, 16);
        $title = $this->readAudioMetadata($file);

        return response()->json([
            'version' => '1.0',
            'response' => [
                'directives' => [
                    [
                        'type' => 'AudioPlayer.Play',
                        'playBehavior' => 'REPLACE_ALL',
                        'audioItem' => [
                            'stream' => [
                                'url' => config('app.url').'/audio/'.rawurlencode(basename($file)),
                                'token' => $token,
                                'offsetInMilliseconds' => 0,
                            ],
                            'metadata' => [
                                'title' => $title,
                            ],
                        ],
                    ],
                ],
                'shouldEndSession' => true,
            ],
        ]);
    }

    private function enqueueNextTrack(array $data): JsonResponse
    {
        $key = $this->getPersistentKey($data);
        $playlist = Cache::get($key, []);

        if (empty($playlist)) {
            $files = $this->availableAudioFiles();
            if (empty($files)) return $this->buildEmptyResponse();
            shuffle($files);
            $playlist = $files;
        }

        $file = array_shift($playlist);
        Cache::put($key, $playlist, 86400);

        $token = substr(md5($file), 0, 16);
        $title = $this->readAudioMetadata($file);

        return response()->json([
            'version' => '1.0',
            'response' => [
                'directives' => [
                    [
                        'type' => 'AudioPlayer.Play',
                        'playBehavior' => 'ENQUEUE',
                        'audioItem' => [
                            'stream' => [
                                'url' => config('app.url').'/audio/'.rawurlencode(basename($file)),
                                'token' => $token,
                                'offsetInMilliseconds' => 0,
                                'expectedPreviousToken' => $data['request']['token'] ?? null,
                            ],
                            'metadata' => [
                                'title' => $title,
                            ],
                        ],
                    ],
                ],
                'shouldEndSession' => true,
            ],
        ]);
    }

    private function availableAudioFiles(): array
    {
        $files = glob(config('alexa.audio_path').'/*.mp3') ?: [];
        return array_values(array_filter($files, fn (string $file): bool => str_ends_with($file, '.mp3')));
    }

    private function buildEmptyResponse(): JsonResponse { return response()->json(['version' => '1.0', 'response' => new \stdClass]); }

    private function buildUnknownCommandResponse(): JsonResponse { return response()->json(['version' => '1.0', 'response' => ['outputSpeech' => ['type' => 'PlainText', 'text' => 'Non ho capito il comando.'], 'shouldEndSession' => true]]); }

    private function logSystemException(array $data): JsonResponse { Log::error('Alexa system exception', ['data' => $data]); return $this->buildEmptyResponse(); }

    private function logPlaybackFailure(array $data): JsonResponse { Log::error('Alexa playback failed', ['data' => $data]); return $this->buildEmptyResponse(); }

    private function readAudioMetadata(string $file): string
    {
        $title = pathinfo($file, PATHINFO_FILENAME);

        try {
            $getID3 = new \getID3;
            $info = $getID3->analyze($file);

            $tagTitle = $info['tags']['id3v2']['title'][0]
                ?? $info['tags']['id3v1']['title'][0]
                ?? null;

            if (is_string($tagTitle) && trim($tagTitle) !== '') {
                $title = $tagTitle;
            }
        } catch (\Throwable) {
            // Fall back to the file name when the file cannot be analyzed.
        }

        return trim(preg_replace('/\s+/', ' ', $title));
    }
}
