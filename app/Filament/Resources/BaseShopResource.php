<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Blogs\BlogResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\CmsPages\CmsPageResource;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Resources\FaqCategories\FaqCategoryResource;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\JournalCategories\JournalCategoryResource;
use App\Filament\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Taxes\TaxResource;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

abstract class BaseShopResource extends Resource
{
    /** @var array<class-string<resource>> */
    private const SIDEBAR_RESOURCES = [
        ActivityLogResource::class,
        CategoryResource::class,
        CmsPageResource::class,
        ContactMessageResource::class,
        EmailTemplateResource::class,
        FaqCategoryResource::class,
        FaqResource::class,
        JournalCategoryResource::class,
        BlogResource::class,
        NewsletterSubscriberResource::class,
        OrderResource::class,
        ProductResource::class,
        TaxResource::class,
        UserResource::class,
    ];

    public static function configureTable(Table $table): void
    {
        parent::configureTable($table);

        $table
            ->recordUrl(null)
            ->recordAction(null);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return in_array(static::class, self::SIDEBAR_RESOURCES, true) && static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return Auth::user()?->canManage(static::permissionKey()) ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->canManage(static::permissionKey()) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return Auth::user()?->canManage(static::permissionKey()) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return Auth::user()?->canManage(static::permissionKey()) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return Auth::user()?->canManage(static::permissionKey()) ?? false;
    }

    protected static function permissionKey(): string
    {
        $resource = class_basename(static::class);
        $modelName = Str::beforeLast($resource, 'Resource');

        return Str::of(Str::plural($modelName))->snake()->append('.manage')->toString();
    }
}
