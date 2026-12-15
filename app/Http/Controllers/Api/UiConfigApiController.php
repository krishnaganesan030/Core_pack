<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PlaceholderResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UiConfigApiController extends Controller
{
    public function index(Request $request, PlaceholderResolverService $resolver, ?string $module = null): JsonResponse
    {
        $context = is_array($request->query('context')) ? $request->query('context') : [];
        $configs = $resolver->getActiveFieldConfigs($module);

        $resolvedFields = [];
        foreach ($configs as $key => $cfg) {
            $resolvedFields[$key] = [
                'module' => $cfg['module'],
                'field_key' => $cfg['field_key'],
                'label' => $cfg['custom_label'] ? $resolver->render($cfg['custom_label'], $context) : null,
                'placeholder' => $cfg['custom_placeholder'] ? $resolver->render($cfg['custom_placeholder'], $context) : null,
                'guideline_text' => $cfg['guideline_text'] ? $resolver->render($cfg['guideline_text'], $context) : null,
                'is_required_override' => $cfg['is_required_override'],
            ];
        }

        $variables = collect($resolver->getActiveVariables())
            ->map(fn (array $v): array => [
                'key' => $v['key'],
                'token' => $v['token'],
                'label' => $v['label'],
                'category' => $v['category'],
                'sample_value' => $v['sample_value'],
            ])
            ->values()
            ->all();

        return response()->json([
            'module' => $module,
            'fields' => $resolvedFields,
            'variables' => $variables,
        ]);
    }
}
