<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\CatalogIqAiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\AskChatbotRequest;
use App\Services\CatalogIqAiClient;
use Illuminate\Http\JsonResponse;

class ChatbotController extends Controller
{
    public function __construct(private readonly CatalogIqAiClient $aiClient) {}

    public function ask(AskChatbotRequest $request): JsonResponse
    {
        try {
            $data = $this->aiClient->ask($request->validated('text'));
        } catch (CatalogIqAiException $exception) {
            return response()->json([
                'status' => 'error',
                'code' => $exception->errorCode,
                'message' => $exception->publicMessage,
            ], $exception->httpStatus);
        }

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
