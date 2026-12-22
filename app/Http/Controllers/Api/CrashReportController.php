<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClientCrashReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Recebe o relatório de erro do client (Services.crashReport no init.lua do OTClient). O corpo é JSON:
 * Type "crashReport", FullReport, MinimalInformation e, só no completo, Comment, Character e Report.
 */
class CrashReportController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // O OTClient manda JSON rotulado como formulário.
        if (! $request->isJson() && is_array($body = json_decode($request->getContent(), true))) {
            $request->merge($body);
        }

        $validator = Validator::make($request->all(), [
            'FullReport' => ['required', 'boolean'],
            'MinimalInformation' => ['required', 'string', 'max:4000'],
            'Comment' => ['nullable', 'string', 'max:1024'],
            'Character' => ['nullable', 'string', 'max:40'],
            'Report' => ['nullable', 'string', 'max:200000'],
        ]);

        if ($validator->fails()) {
            return $this->answer(['Success' => false], 422);
        }

        $data = $validator->validated();
        $full = (bool) $data['FullReport'];
        $minimal = $data['MinimalInformation'];
        $field = fn (string $key, int $max) => ($value = ClientCrashReport::field($minimal, $key)) === null ? null : mb_substr($value, 0, $max);

        ClientCrashReport::create([
            'full' => $full,
            'app_version' => $field('app version', 60),
            'operating_system' => $field('operating system', 120),
            'exception' => $field('exception', 160),
            'minimal' => $minimal,
            'character_name' => $full ? ($data['Character'] ?? null) : null,
            'comment' => $full ? ($data['Comment'] ?? null) : null,
            'report' => $full ? ($data['Report'] ?? null) : null,
        ]);

        return $this->answer(['Success' => true]);
    }

    /** O HTTP do OTClient não lê o corpo sem Content-Length. */
    private function answer(array $body, int $status = 200): JsonResponse
    {
        $response = response()->json($body, $status);
        $response->headers->set('Content-Length', (string) strlen($response->getContent()));

        return $response;
    }
}
