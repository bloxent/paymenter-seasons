<?php

namespace Paymenter\Extensions\Others\BloxentSeasons;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use App\Helpers\ExtensionHelper;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;

#[ExtensionMeta(
    name: 'Seasons',
    description: 'Dress your shop for Ramadan, both Eids, Christmas, New Year and 25 more celebrations, or for the season. The right days come by themselves, and everybody can switch it off.',
    version: '1.0.0',
    author: 'Bloxent by Zrzur',
    url: 'https://github.com/bloxent/paymenter-seasons',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBmaWxsPSJub25lIj48cmVjdCB4PSIxMiIgeT0iMjAiIHdpZHRoPSIxMDQiIGhlaWdodD0iOTgiIHJ4PSIyMSIgZmlsbD0iIzhFODdFMCIvPjxwYXRoIGQ9Ik0xMiA0OFY0MWEyMSAyMSAwIDAgMSAyMS0yMUg5NWEyMSAyMSAwIDAgMSAyMSAyMVY0OFoiIGZpbGw9IiNGMkFCNjIiLz48cmVjdCB4PSIzNSIgeT0iOCIgd2lkdGg9IjExIiBoZWlnaHQ9IjI0IiByeD0iNS41IiBmaWxsPSIjRUFFNkZDIi8+PHJlY3QgeD0iODIiIHk9IjgiIHdpZHRoPSIxMSIgaGVpZ2h0PSIyNCIgcng9IjUuNSIgZmlsbD0iI0VBRTZGQyIvPjxwYXRoIGQ9Ik03MiA1OEEyNSAyNSAwIDEgMCA4NSA5NkEyMSAyMSAwIDEgMSA3MiA1OFoiIGZpbGw9IiNFQUU2RkMiLz48L3N2Zz4=',
)]
class BloxentSeasons extends Extension
{
    private const string PATH = 'extensions/Others/BloxentSeasons/database/migrations';

    public function boot(): void
    {
        View::addNamespace('bxseasons', __DIR__.'/resources/views');
        Lang::addNamespace('bxseasons', __DIR__.'/lang');
        require __DIR__.'/routes/web.php';
        Event::listen('permissions', fn (): array => ['admin.bxseasons.change' => 'Change the seasons of the shop']);
        Event::listen('footer', function (): ?array {
            $route = request()->route()?->getName();
            $live = rescue(fn () => Seasons::live(Auth::user(), $route));

            return $live ? ['view' => view('bxseasons::live', ['live' => $live, 'greeting' => Seasons::greeting($route, app()->getLocale())])] : null;
        });
        Event::listen('bxguard.data', fn (User $user): array => ['seasons_off' => Seasons::off($user)]);
        Event::listen('bxguard.forget', fn (User $user) => DB::table('ext_bloxent_seasons_off')->where('user_id', $user->id)->delete());
    }

    public static function file(string $name = 'seasons.js'): string
    {
        static $version = null;
        $version ??= substr(md5(implode('', array_map(fn (string $one): string => basename($one).filesize($one).filemtime($one), glob(__DIR__.'/dist/*.js') ?: []))), 0, 10);

        return route('bxseasons.file', ['version' => $version, 'name' => $name]);
    }

    public function installed(): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function upgraded($old = null): void
    {
        ExtensionHelper::runMigrations(self::PATH);
    }

    public function uninstalled(): void
    {
        ExtensionHelper::rollbackMigrations(self::PATH);
    }
}
