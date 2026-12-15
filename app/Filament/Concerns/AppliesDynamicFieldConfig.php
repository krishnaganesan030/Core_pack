<?php

namespace App\Filament\Concerns;

use App\Services\PlaceholderResolverService;
use Filament\Schemas\Components\Component;

trait AppliesDynamicFieldConfig
{
    /**
     * Apply DB-configured label, placeholder, guideline helperText, and required override to a Filament component.
     *
     * @param  array<string, mixed>  $context
     */
    protected function applyDynamicFieldConfig(
        Component $component,
        string $module,
        string $fieldKey,
        array $context = []
    ): Component {
        $resolver = app(PlaceholderResolverService::class);
        $configs = $resolver->getActiveFieldConfigs($module);
        $config = $configs[$module.'.'.$fieldKey] ?? null;

        if (! $config) {
            return $component;
        }

        if (! empty($config['custom_label']) && method_exists($component, 'label')) {
            $component->label($resolver->render($config['custom_label'], $context));
        }

        if (! empty($config['custom_placeholder']) && method_exists($component, 'placeholder')) {
            $component->placeholder($resolver->render($config['custom_placeholder'], $context));
        }

        if (! empty($config['guideline_text']) && method_exists($component, 'helperText')) {
            $component->helperText($resolver->render($config['guideline_text'], $context));
        }

        if ($config['is_required_override'] !== null && method_exists($component, 'required')) {
            $component->required((bool) $config['is_required_override']);
        }

        return $component;
    }
}
