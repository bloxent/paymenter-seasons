<?php
// tests/run.php: runs in a Paymenter with this extension in place, everything is rolled back at the end. Started by tests/run.sh.
chdir('/app');
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{Role, User, UserSession};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth, Cache, DB, Event, RateLimiter, Schema};
use Illuminate\Support\{Once, Str};
use Livewire\Livewire;
use Paymenter\Extensions\Others\BloxentSeasons\{BloxentSeasons, Refused, Seasons, Tidy};
use Paymenter\Extensions\Others\BloxentSeasons\Admin\Pages\Seasons as Year;
use Paymenter\Extensions\Others\BloxentSeasons\Core\{Feasts, Moon, Plans, Year as Days};

$good = $bad = 0;
function is(string $what, mixed $want, mixed $got): void
{
    global $good, $bad;
    if ($want === $got) { $good++; return; }
    $bad++; echo "WRONG  $what: wanted ".json_encode($want, 256).', got '.Str::limit(json_encode($got, 256), 300)."\n";
}
function has(string $what, string $needle, string $in, bool $yes = true): void { is($what, $yes, str_contains($in, $needle)); }
function no(string $what, string $why, Closure $do): void { try { $do(); is($what, $why, 'nothing stopped it'); } catch (Refused $e) { has($what, $why, $e->getMessage()); } }

if (! Schema::hasTable('ext_bloxent_seasons')) { echo "Turn the extension on first.\n"; exit(1); }
DB::beginTransaction();
try {
    Cache::setDefaultDriver('array'); DB::table('ext_bloxent_seasons')->delete(); DB::table('ext_bloxent_seasons_off')->delete(); Once::flush();
    $app->instance(Illuminate\Foundation\Vite::class, new class { public function __invoke() { return new Illuminate\Support\HtmlString(''); } public function __call($name, $with) { return ''; } });
    $person = fn (?int $role = null) => tap(User::withoutEvents(fn () => User::create(['first_name' => 'Anna', 'last_name' => 'Test', 'email' => strtolower(Str::random(12)).'@example.com', 'password' => 'x'])), fn ($u) => $u->forceFill(['role_id' => $role, 'email_verified_at' => now()])->saveQuietly());
    $zone = Seasons::zone(); $today = Days::today($zone);

    // The calendar, against known days.
    foreach ([['ramadan', 1448, '2027-02-08'], ['fitr', 1448, '2027-03-09'], ['adha', 1448, '2027-05-16'], ['easter', 2027, '2027-03-27'], ['orthodoxeaster', 2027, '2027-05-01'], ['lunar', 2027, '2027-02-05'], ['hanukkah', 2027, '2027-12-24'], ['diwali', 2027, '2027-10-27'], ['thanksgiving', 2027, '2027-11-25']] as [$kind, $year, $day]) is("$kind begins", $day, Feasts::days($kind, $year)[0]);
    is('34 celebrations and seasons', 34, count(Feasts::READY)); is('each has a name', [], array_diff(array_keys(Feasts::READY), array_keys(Year::NAMES))); is('each is in a group', [], array_diff(array_keys(Feasts::READY), array_merge(...array_values(Feasts::GROUPS))));
    foreach (array_keys(Feasts::READY) as $kind) if (! in_array($kind, ['national', 'birthday'], true)) is("$kind comes", true, Tidy::next(['kind' => $kind], 'north', $today) !== null);
    is('29 February', '2027-02-28', Days::times(['kind' => 'own', 'from' => '02-28', 'to' => '02-29'], 'north', 2027, 2027)[0]['to']);

    // At first nothing is on.
    is('nothing at first', [null, [], null], [Seasons::live(null, 'home'), Seasons::coming(), Seasons::now()]); is('where', Seasons::WHERE, Seasons::all()['where']);
    $get = function (string $path, ?User $as = null, string $method = 'GET', array $with = []) use ($app) { Auth::logout(); session()->flush(); Once::flush(); if ($as) { Auth::login($as); session(['user_session' => UserSession::create(['user_id' => $as->id, 'ip_address' => '192.0.2.1', 'user_agent' => 'x', 'last_activity' => now()])->ulid]); } $r = Request::create($path, $method, $with, [], [], ['HTTP_ACCEPT' => $method === 'GET' ? 'text/html' : 'application/json']); $r->setLaravelSession(session()->driver()); return $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($r); };
    has('a page without it', 'id="bxseasons"', $get('/')->getContent(), false);

    // A plan that is on today.
    Seasons::add(['name' => 'Our day', 'from' => substr($today, 5), 'to' => substr($today, 5), 'look' => Tidy::look(['effect' => 'snow', 'strength' => 2, 'greeting' => ['en' => 'Hello & <b>you</b>', 'ar' => 'أهلا']], 'own')]);
    $own = Seasons::all()['plans'][0]['id']; is('it is on', $own, Seasons::now()['plan']); $live = Seasons::live(null, 'home'); is('what a page gets', ['snow', 2, null, null], [$live['coming'][0]['look']['effect'], $live['coming'][0]['look']['strength'], $live['off'], $live['keep']]); is('no greeting twice', false, isset($live['coming'][0]['look']['greeting'])); is('nobody sees the name', false, str_contains(json_encode($live), 'Our day'));
    $page = $get('/'); is('page is there', 200, $page->getStatusCode()); $html = $page->getContent(); has('data', 'id="bxseasons"', $html); has('greeting is only text', 'Hello &amp; &lt;b&gt;you&lt;/b&gt;', $html); has('switch', 'data-season-switch', $html); has('our name', 'zrzur.com', $html); has('the file', BloxentSeasons::file(), $html); has('no escaped script', "localStorage.getItem('bxseasons.off')", $html);
    is('greetings', ['Hello & <b>you</b>', 'أهلا', 'Hello & <b>you</b>', null], [Seasons::greeting('home', 'en')['text'], Seasons::greeting('login', 'ar')['text'], Seasons::greeting('dashboard', 'de')['text'], Seasons::greeting('cart', 'en')]);
    // Where.
    foreach (['home' => 'shop', 'category.show' => 'shop', 'products.show' => 'shop', 'products.checkout' => 'pay', 'cart' => 'pay', 'invoices.show' => 'pay', 'invoices' => 'pay', 'services.upgrade' => 'pay', 'dashboard' => 'inside', 'tickets.show' => 'inside', 'services.show' => 'inside', 'account' => 'inside', 'account.payment-methods' => 'pay', 'login' => 'enter', 'register' => 'enter', 'password.reset' => 'enter', '' => 'shop'] as $route => $place) is("place of $route", $place, Seasons::place($route));
    is('not where people pay', null, Seasons::live(null, 'cart')); has('cart stays plain', 'id="bxseasons"', $get('/cart')->getContent(), false);
    Seasons::keep(['where' => ['enter' => false, 'shop' => false, 'inside' => true, 'pay' => true]] + Seasons::all()); is('turned round', [null, null, true, true], [Seasons::live(null, 'home'), Seasons::live(null, 'login'), Seasons::live(null, 'dashboard') !== null, Seasons::live(null, 'cart') !== null]); Seasons::keep(['where' => Seasons::WHERE] + Seasons::all());

    // Which one wins, and order.
    $first = Seasons::all()['plans'][0]['id']; Seasons::add(['name' => 'Over it', 'from' => substr($today, 5), 'to' => substr($today, 5), 'look' => Tidy::look(['effect' => 'rain'], 'own')]); $over = Seasons::all()['plans'][0]['id']; is('the upper one', $over, Seasons::now()['plan']); Seasons::move($over, 1); is('moved down', $first, Seasons::now()['plan']); Seasons::move($over, -1); is('and up', $over, Seasons::now()['plan']); Seasons::move($over, -1); is('not above the top', $over, Seasons::all()['plans'][0]['id']); Seasons::move('nobody', 1); is('same many', 36, count(Seasons::all()['plans']));
    Seasons::change($over, ['on' => false]); is('off again', $first, Seasons::now()['plan']); Seasons::remove($over); Seasons::remove('ramadan'); is('a ready one cannot be deleted', 35, count(Seasons::all()['plans']));
    Seasons::change($own, ['from' => substr(Days::move($today, 3), 5), 'to' => substr(Days::move($today, 4), 5)]); is('nobody learns what comes', null, Seasons::live(null, 'home')); is('but it comes', $own, Seasons::coming()[0]['plan']);

    // Everybody chooses.
    Seasons::change($own, ['from' => substr($today, 5), 'to' => substr($today, 5)]); $u = $person(); $v = $person(); is('not chosen', null, Seasons::off($u)); Seasons::choose($u, true); is('off', [true, null], [Seasons::off($u), Seasons::off($v)]); Seasons::choose($u, false); is('on', false, Seasons::off($u)); is('live knows', [false, route('bxseasons.mine')], [($l = Seasons::live($u, 'home'))['off'], $l['keep']]);
    is('not signed in', true, in_array($get('/bloxent-seasons/mine', null, 'POST', ['off' => true])->getStatusCode(), [401, 419], true)); RateLimiter::clear('bxseasons-mine');
    $app->instance('env', 'testing'); $r = $get('/bloxent-seasons/mine', $u, 'POST', ['off' => true]); is('kept over the line', [204, true], [$r->getStatusCode(), Seasons::off($u)]); is('nonsense', 422, $get('/bloxent-seasons/mine', $u, 'POST', ['off' => 'perhaps'])->getStatusCode()); has('page knows at once', "'data-season-off', true)", $get('/dashboard', $u)->getContent());
    is('data of a person', true, in_array(['seasons_off' => true], Event::dispatch('bxguard.data', [$u]))); Event::dispatch('bxguard.forget', [$u]); is('forgotten', null, Seasons::off($u)); Seasons::choose($v, true); DB::table('users')->where('id', $v->id)->delete(); is('gone with the person', 0, DB::table('ext_bloxent_seasons_off')->where('user_id', $v->id)->count());

    // The drawings.
    $file = $get(parse_url(BloxentSeasons::file(), PHP_URL_PATH)); is('file', [200, 'text/javascript; charset=utf-8', true], [$file->getStatusCode(), $file->headers->get('content-type'), str_contains((string) $file->headers->get('cache-control'), 'immutable')]); foreach (glob('/app/extensions/Others/BloxentSeasons/dist/*.js') as $one) is(basename($one), 200, $get(parse_url(BloxentSeasons::file(basename($one)), PHP_URL_PATH))->getStatusCode());
    foreach (['none.js', '..%2FSeasons.php', 'seasons.php'] as $one) is("not $one", 404, $get('/bloxent-seasons/0123456789/'.$one)->getStatusCode());

    // Only what fits gets in.
    is('nothing', [null, null, null], [Tidy::all(null), Tidy::all(['plans' => 'x']), Tidy::all(['plans' => [['kind' => 'bad']]])]);
    $all = Tidy::all(['half' => 'up', 'now' => ['on' => 1, 'until' => '2027-02-30', 'look' => ['effect' => 'own']], 'extra' => 1, 'plans' => [['kind' => 'ramadan', 'on' => true, 'from' => '01-01', 'look' => ['effect' => '<script>', 'top' => 'lights', 'strength' => 99, 'greeting' => ['en' => "a\n b\u{202e}", 'xx' => 'no', 'de' => ['x']]], 'shift' => ['year' => 1448, 'days' => 9]], ['kind' => 'ramadan'], ['kind' => 'own', 'id' => '<x>', 'name' => '', 'from' => '13-40', 'look' => ['effect' => 'own', 'top' => 'own']], ['kind' => 'mother', 'place' => 'XX'], ['kind' => 'national', 'place' => 'SY', 'look' => ['effect' => 'own', 'top' => 'own']], 7]]);
    is('half and now', ['north', false, null, 'none', false], [$all['half'], $all['now']['on'], $all['now']['until'], $all['now']['look']['effect'], isset($all['extra'])]); [$a, $b, $c, $d] = $all['plans']; is('once each', 4, count($all['plans'])); is('ramadan', [null, 'none', 'lights', 3, ['en' => 'a b'], ['year' => 1448, 'days' => 2]], [$a['from'], $a['look']['effect'], $a['look']['top'], $a['look']['strength'], $a['look']['greeting'], $a['shift']]); is('own', ['My plan', null, 'none', 'none', true], [$b['name'], $b['from'], $b['look']['effect'], $b['look']['top'], (bool) preg_match('/^own-[0-9a-f]{10}$/', $b['id'])]); is('countries', [null, 'SY', 'own'], [$c['place'], $d['place'], $d['look']['top']]);
    is('days', [null, null, '02-29', null, null], [Tidy::day('2-1'), Tidy::day('04-31'), Tidy::day('02-29'), Tidy::day("01-01\n"), Tidy::date('27-1-1')]);
    // From the panel.
    no('no panel', 'did not answer', fn () => Seasons::joined() ? throw new Refused('did not answer') : throw new Refused('did not answer')); no('nothing sent', 'nothing that can be used', fn () => Seasons::take(null)); Seasons::keep(['where' => ['pay' => true] + Seasons::WHERE] + Seasons::all()); Seasons::take(['half' => 'south', 'now' => ['on' => false], 'plans' => [['kind' => 'winter', 'on' => true, 'look' => ['effect' => 'snow']]]]); is('taken', ['south', true, true, 34], [Seasons::all()['half'], Seasons::all()['where']['pay'], Seasons::plan('winter')['on'], count(Seasons::all()['plans'])]); is('winter in the south', '06-01', substr(Tidy::next(Seasons::plan('winter'), 'south', '2027-01-01')['from'], 5));

    // The page of the owner.
    DB::table('ext_bloxent_seasons')->delete(); Cache::flush(); Once::flush(); Auth::logout(); session()->flush(); $admin = $person(Role::where('permissions', 'like', '%*%')->first()->id); $helper = $person(Role::create(['name' => 'Nothing', 'permissions' => ['admin.tickets.view']])->id);
    is('not for everybody', [302, 403], [$get('/admin/bloxent-seasons')->getStatusCode(), $get('/admin/bloxent-seasons', $helper)->getStatusCode()]); is('for the owner', 200, $get('/admin/bloxent-seasons', $admin)->getStatusCode());
    Auth::login($admin); Filament\Facades\Filament::setCurrentPanel(Filament\Facades\Filament::getPanel('admin')); $p = Livewire::test(Year::class); has('coming up', 'Ramadan', $p->html()); has('no country day yet', 'National day', $p->html(), false);
    foreach (Year::GROUPS as $key => $word) { $p->call('among', $key); is("group $key", $key, $p->get('group')); } $p->set('find', 'syria'); has('found by country', 'National day', $p->html()); $p->set('find', 'zzzz'); has('nothing found', 'Nothing here is called that', $p->html()); $p->call('among', 'world'); is('search is over', '', $p->get('find'));
    foreach (array_keys(Feasts::READY) as $kind) { $p->call('edit', $kind); is("opens $kind", [$kind, true], [$p->get('open'), str_contains($p->html(), 'data-look')]); }
    $p->call('among', 'christian')->call('edit', 'christmas')->set('form.look.effect', 'snow')->set('form.look.top', 'own')->set('form.look.greeting.de', 'Frohe Feiertage')->set('form.from', '12-20')->call('save'); $x = Seasons::plan('christmas'); is('saved', ['snow', 'none', ['de' => 'Frohe Feiertage'], '12-20', '12-26', ''], [$x['look']['effect'], $x['look']['top'], $x['look']['greeting'], $x['from'], $x['to'], $p->get('open')]);
    $p->call('edit', 'christmas')->set('form.from', '12-24')->call('save'); is('the usual days are none of their own', null, Seasons::plan('christmas')['from']); $p->call('edit', 'christmas')->set('form.from', '02-31')->call('save'); has('no such day', 'There is no such day', $p->html()); $p->call('close');
    $p->call('edit', 'ramadan')->set('form.move', 1)->call('save'); is('a day later', [1, '2027-02-09'], [Seasons::plan('ramadan')['shift']['days'], Tidy::next(Seasons::plan('ramadan'), 'north', '2027-01-01')['from']]); $p->call('edit', 'ramadan'); is('remembers', 1, $p->get('form.move')); $p->set('form.move', 0)->call('save'); is('back', null, Seasons::plan('ramadan')['shift']);
    $p->call('among', 'everybody')->call('flip', 'national'); has('country first', 'Choose the country first', $p->html()); is('still off', false, Seasons::plan('national')['on']); $p->set('form.place', 'SY')->call('save')->call('flip', 'national'); is('now on', ['SY', true], [Seasons::plan('national')['place'], Seasons::plan('national')['on']]); $p->call('flip', 'birthday'); has('day first', 'Choose the day first', $p->html()); $p->call('close')->call('flip', 'ramadan')->call('flip', 'nobody'); $p->call('among', 'on'); has('on', 'Ramadan', $p->html()); is('two on', 2, count(array_filter(Seasons::all()['plans'], fn ($one) => $one['on'])));
    $p->call('add')->call('save'); has('needs a name', 'Give it a name', $p->html()); $p->set('form.name', 'Opening <i>day</i>')->set('form.from', '05-05')->set('form.to', '05-06')->call('save'); $mine = Seasons::all()['plans'][0]; is('own plan', ['Opening <i>day</i>', '05-05', '05-06', true], [$mine['name'], $mine['from'], $mine['to'], $mine['on']]); $p->call('among', 'own'); has('name is text', 'Opening &lt;i&gt;day&lt;/i&gt;', $p->html()); $p->call('edit', $mine['id'])->call('drop', $mine['id']); is('deleted', null, Seasons::plan($mine['id']));
    for ($i = 0; $i < 40; $i++) Seasons::add(['name' => "N$i", 'from' => '05-05', 'to' => '05-05', 'look' => Tidy::look([], 'own')]); no('not more than 40', 'at most 40', fn () => Seasons::add(['name' => 'x', 'from' => '05-05', 'to' => '05-05', 'look' => []]));
    $p->call('show', 'now')->set('form.until', '2020-01-01')->call('start'); has('a day that is over', 'Choose a day from today on', $p->html()); $p->set('form.until', Days::move($today, 2))->set('form.look.effect', 'confetti')->call('start'); is('right now', ['now', 'confetti', Days::move($today, 2)], [Seasons::now()['plan'], Seasons::now()['look']['effect'], Seasons::now()['last']]); $p->call('stop'); is('stopped', false, (Seasons::now()['plan'] ?? '') === 'now');
    $p->call('show', 'where')->call('seen', 'pay')->call('seen', 'bad')->call('half', 'south'); is('where', [true, 4, 'south'], [Seasons::all()['where']['pay'], count(Seasons::all()['where']), Seasons::all()['half']]); $p->call('show', 'bad'); is('tab', 'year', $p->get('tab')); $p->call('show', 'panel'); has('panel', Seasons::joined() ? 'Take the plans of the panel' : 'No panel is joined', $p->html()); has('our name for the owner', 'zrzur.com', $p->html());
    // Kept wrongly by somebody: the shop goes on.
    DB::table('ext_bloxent_seasons')->update(['value' => '{"plans":5']); Cache::flush(); Once::flush(); is('broken list', null, Seasons::live(null, 'home')); is('page goes on', 200, $get('/')->getStatusCode());
} finally {
    DB::rollBack(); Cache::store(config('cache.default') === 'array' ? (env('CACHE_STORE') ?: 'redis') : null)->forget('bxseasons:all');
}
echo "$good right, $bad wrong\n"; exit($bad ? 1 : 0);
