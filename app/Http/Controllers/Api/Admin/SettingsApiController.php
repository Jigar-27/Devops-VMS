<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class SettingsApiController extends Controller
{
    private const FALLBACK_LOCALE_CACHE_KEY = 'mobile_admin_preferred_locale_guest';

    public function general(Request $request)
    {
        $currentLocale = $this->resolvePreferredLocale($request);

        return response()->json([
            'status' => true,
            'data' => [
                'current_locale' => $currentLocale,
                'languages' => [
                    ['code' => 'en', 'label' => 'English'],
                    ['code' => 'hi', 'label' => 'हिन्दी'],
                    ['code' => 'gu', 'label' => 'ગુજરાતી'],
                ],
            ],
        ]);
    }

    public function updateLanguage(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', 'in:en,hi,gu'],
        ]);

        $locale = $validated['locale'];
        app()->setLocale($locale);

        $authUser = $request->user() ?? auth()->user();
        if ($authUser) {
            $authUser->language = $locale;
            $authUser->save();
        } else {
            cache()->forever(self::FALLBACK_LOCALE_CACHE_KEY, $locale);
        }

        return response()->json([
            'status' => true,
            'message' => 'Language updated successfully.',
            'data' => [
                'current_locale' => $locale,
            ],
        ]);
    }

    public function translations(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'in:en,hi,gu'],
        ]);

        $locale = $validated['locale'] ?? $this->resolvePreferredLocale($request);
        app()->setLocale($locale);

        $groups = [
            'sidebar',
            'today',
            'visits',
            'visitors',
            'documents',
            'officials',
            'departments',
            'floors',
            'blocks',
            'buildings',
            'users',
            'roles',
            'permissions',
            'log',
            'dataentry',
            'nav',
            'scan',
        ];

        $translations = [];
        foreach ($groups as $group) {
            $groupData = __($group);
            if (!is_array($groupData)) {
                continue;
            }
            $translations = array_merge(
                $translations,
                $this->flattenTranslations($groupData, $group . '.')
            );
        }

        return response()->json([
            'status' => true,
            'data' => [
                'locale' => $locale,
                'translations' => $translations,
            ],
        ]);
    }

    public function pages(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));
        $locale = (string) ($request->query('locale') ?: $this->resolvePreferredLocale($request));

        $query = Page::query()->latest('created_at');

        if ($search !== '') {
            $keyword = '%' . mb_strtolower($search) . '%';
            $query->where(function ($pageQuery) use ($keyword) {
                $pageQuery
                    ->whereRaw('LOWER(CAST(title AS CHAR)) like ?', [$keyword])
                    ->orWhereRaw('LOWER(CAST(slug AS CHAR)) like ?', [$keyword]);
            });
        }

        $pages = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $pages->getCollection()->map(function (Page $page) use ($locale) {
                $title = $page->getTranslation('title', $locale, false)
                    ?: $page->getTranslation('title', 'en', false)
                    ?: 'Untitled';
                $slug = $page->getTranslation('slug', $locale, false)
                    ?: $page->getTranslation('slug', 'en', false)
                    ?: '';

                return [
                    'id' => $page->id,
                    'title' => (string) $title,
                    'slug' => (string) $slug,
                    'url' => $slug ? url('/' . ltrim($slug, '/')) : null,
                    'edit_url' => url('/pages/' . $page->id . '/edit'),
                    'created_at' => $this->toIsoString($page->created_at),
                    'updated_at' => $this->toIsoString($page->updated_at),
                ];
            })->values(),
            'meta' => [
                'current_page' => $pages->currentPage(),
                'last_page' => $pages->lastPage(),
                'per_page' => $pages->perPage(),
                'total' => $pages->total(),
            ],
        ]);
    }

    public function activityLogs(Request $request)
    {
        $perPage = min(max((int) $request->integer('per_page', 10), 1), 100);
        $search = trim((string) $request->query('search', ''));
        $priority = trim((string) $request->query('priority', ''));

        $query = Activity::query()
            ->with('causer:id,name')
            ->latest('id');

        if ($priority !== '') {
            $query->whereRaw('LOWER(priority) = ?', [mb_strtolower($priority)]);
        }

        if ($search !== '') {
            $query->where(function ($logQuery) use ($search) {
                $logQuery
                    ->where('description', 'like', '%' . $search . '%')
                    ->orWhere('priority', 'like', '%' . $search . '%')
                    ->orWhereHas('causer', function ($causerQuery) use ($search) {
                        $causerQuery->where('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $logs = $query->paginate($perPage);

        return response()->json([
            'status' => true,
            'data' => $logs->getCollection()->map(function (Activity $log) {
                $userName = $log->causer?->name ?? 'System';
                $priority = ucfirst(mb_strtolower((string) ($log->priority ?? 'Low')));

                return [
                    'id' => $log->id,
                    'user_name' => $userName,
                    'description' => 'User ' . $userName . ' ' . mb_strtolower((string) $log->description) . '.',
                    'priority' => $priority,
                    'created_at' => $this->toIsoString($log->created_at),
                ];
            })->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    private function toIsoString($value): ?string
    {
        if (!$value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTime::createFromInterface($value))->toISOString();
        }

        try {
            return Carbon::parse((string) $value)->toISOString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function resolvePreferredLocale(Request $request): string
    {
        $requestLocale = trim((string) $request->query('locale', ''));
        if (in_array($requestLocale, ['en', 'hi', 'gu'], true)) {
            return $requestLocale;
        }

        $authUser = $request->user() ?? auth()->user();
        if ($authUser?->language && in_array($authUser->language, ['en', 'hi', 'gu'], true)) {
            return $authUser->language;
        }

        $cachedGuestLocale = cache()->get(self::FALLBACK_LOCALE_CACHE_KEY);
        if (is_string($cachedGuestLocale) && in_array($cachedGuestLocale, ['en', 'hi', 'gu'], true)) {
            return $cachedGuestLocale;
        }

        $appLocale = app()->getLocale();
        if (in_array($appLocale, ['en', 'hi', 'gu'], true)) {
            return $appLocale;
        }

        return 'en';
    }

    /**
     * @param array<string, mixed> $items
     * @return array<string, string>
     */
    private function flattenTranslations(array $items, string $prefix = ''): array
    {
        $result = [];
        foreach ($items as $key => $value) {
            $fullKey = $prefix . $key;
            if (is_array($value)) {
                $result = array_merge($result, $this->flattenTranslations($value, $fullKey . '.'));
                continue;
            }
            if (is_string($value)) {
                $result[$fullKey] = $value;
            }
        }

        return $result;
    }
}
