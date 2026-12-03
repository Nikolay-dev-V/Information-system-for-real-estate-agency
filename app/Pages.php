<?php
declare(strict_types=1);

function action_url(string $action): string
{
    return base_url() . '/index.php?action=' . rawurlencode($action);
}
function form_open(string $action, string $class = ''): void
{
    $enctype = in_array($action, ['property_photo', 'document_upload'], true) ? ' enctype="multipart/form-data"' : '';
    echo '<form method="post" action="' . esc(action_url($action)) . '" class="' . esc($class) . '"' . $enctype . '>' . csrf_field();
}
function field(string $name, string $label, mixed $value = '', string $type = 'text', bool $required = false, string $other = ''): void
{
    echo '<label class="field"><span>' . esc($label) . ($required ? ' <em>*</em>' : '') . '</span><input name="' . esc($name) . '" type="' . esc($type) . '" value="' . esc($value) . '" ' . ($required ? 'required ' : '') . $other . '></label>';
}
function chooser(string $name, string $label, array $opts, mixed $selected = null, bool $required = false): void
{
    echo '<label class="field"><span>' . esc($label) . ($required ? ' <em>*</em>' : '') . '</span><select name="' . esc($name) . '" ' . ($required ? 'required' : '') . '>' . select_options($opts, $selected) . '</select></label>';
}
function textarea_field(string $name, string $label, mixed $value = ''): void
{
    echo '<label class="field full"><span>' . esc($label) . '</span><textarea name="' . esc($name) . '" rows="3">' . esc($value) . '</textarea></label>';
}
function brokers_options(bool $includeManagers = true): array
{
    // The administrator can assign listings to any active staff member, including themself.
    $sql = "SELECT id,name FROM users WHERE active=1 AND role IN ('admin','broker') ORDER BY name";
    return array_column(all_rows($sql), 'name', 'id');
}
function prop_options(): array
{
    $args = [];
    $w = own_where('p', $args);
    return array_column(all_rows("SELECT p.id,CONCAT(p.ref_code,' · ',p.title) label FROM properties p WHERE p.status IN ('active','reserved')" . $w . ' ORDER BY p.title', $args), 'label', 'id');
}
function client_options(): array
{
    $args = [];
    $w = own_where('c', $args);
    return array_column(all_rows('SELECT c.id,c.name FROM clients c WHERE 1=1' . $w . ' ORDER BY c.name', $args), 'name', 'id');
}
function label_from(array $options, string|int|null $key): string
{
    return $options[(string) $key] ?? (string) ($key ?? '—');
}
function amount(mixed $v): string
{
    return Rules::money((float) $v);
}
function pill(string $status, array $options): string
{
    $green = ['active', 'completed', 'sold', 'rented'];
    $yellow = ['planned', 'reserved', 'pending', 'interested'];
    $cl = in_array($status, $green, true) ? 'green' : (in_array($status, $yellow, true) ? 'amber' : 'gray');
    return '<span class="pill ' . $cl . '">' . esc(label_from($options, $status)) . '</span>';
}
function empty_row(int $cols, string $text = 'Няма намерени записи.'): void
{
    echo '<tr><td colspan="' . $cols . '" class="empty-row">' . esc($text) . '</td></tr>';
}
function caption(string $title, string $sub = ''): void
{
    echo '<div class="page-head"><div><h1>' . esc($title) . '</h1>' . ($sub ? '<p>' . esc($sub) . '</p>' : '') . '</div></div>';
}
function layout_start(string $title, string $active = ''): void
{
    $user = current_user();
    $flash = take_flash();
    ?><!doctype html>
    <html lang="bg">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= esc($title) ?> | Имоти Томов</title>
        <meta name="robots" content="noindex,nofollow">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="<?= esc(base_url()) ?>/assets/css/style.css">
        <script defer src="<?= esc(base_url()) ?>/assets/js/app.js"></script>
    </head>

    <body class="<?= $user ? 'signed-in' : 'guest' ?>">
        <?php if ($user): ?>
            <div class="app-shell">
                <aside class="sidebar" id="sidebar">
                    <div class="brand">
                        <div class="brand-mark">⌂</div>
                        <div>Имоти <span>Томов</span><small>Система за недвижими имоти</small></div>
                    </div>
                    <nav aria-label="Главна навигация">
                        <?php $nav = ['dashboard' => ['▦', 'Табло'], 'properties' => ['⌂', 'Имоти'], 'clients' => ['♙', 'Клиенти'], 'viewings' => ['▤', 'Огледи'], 'deals' => ['◈', 'Сделки'], 'matching' => ['◎', 'Съвпадащи'], 'documents' => ['▧', 'Документи']];
                        if (is_manager()) {
                            $nav['finance'] = ['€', 'Финанси'];
                            $nav['reports'] = ['▥', 'Справки'];
                            $nav['employees'] = ['♧', 'Служители'];
                        }
                        foreach ($nav as $key => $item): ?><a class="nav-item <?= $active === $key ? 'on' : '' ?>"
                                href="<?= esc(route($key)) ?>"><span
                                    class="nav-icon"><?= esc($item[0]) ?></span><?= esc($item[1]) ?></a><?php endforeach; ?>
                    </nav>
                    <div class="side-bottom"><a class="nav-item" href="<?= esc(route('catalog')) ?>" target="_blank"
                            rel="noopener">◉ Публичен сайт</a>
                        <div class="side-note">Вариант 13 <small>Курсов проект · Информационни системи</small></div>
                    </div>
                </aside>
                <div class="main-area">
                    <header class="topbar"><button type="button" class="menu-toggle" aria-label="Отвори менюто"
                            id="menu-toggle">☰</button>
                        <div class="crumb">Агенция за недвижими имоти <span>/</span> <?= esc($title) ?></div>
                        <div class="user-wrap">
                            <div class="avatar"><?= esc(mb_first($user['name'])) ?></div>
                            <div class="user-label">
                                <b><?= esc($user['name']) ?></b><small><?= esc(label_from(['admin' => 'Администратор', 'broker' => 'Брокер'], $user['role'])) ?></small>
                            </div><?php form_open('logout', 'logout-form'); ?><button type="submit" title="Изход от профила">↪
                                Изход</button></form>
                        </div>
                    </header>
                    <main class="container">
                    <?php else: ?>
                        <main class="login-main"><?php endif; ?>
                        <?php if ($flash): ?>
                            <div role="alert" class="notice <?= esc($flash['kind']) ?>"><?= esc($flash['message']) ?><button
                                    type="button" class="notice-close" aria-label="Затвори">×</button></div><?php endif; ?>
                        <?php
}
function layout_end(): void
{
    echo current_user() ? '</main><footer class="footer">© ' . date('Y') . ' Имоти Томов · Университетски проект · Вариант 13</footer></div></div>' : '</main>';
    echo '</body></html>';
}
function mb_first(string $value): string
{
    return function_exists('mb_substr') ? mb_strtoupper(mb_substr($value, 0, 1, 'UTF-8'), 'UTF-8') : '●';
}
function page_login(): void
{
    if (current_user())
        go();
    ?>
                        <div class="login-card">
                            <div class="login-logo"><span>⌂</span> Имоти Томов</div>
                            <p class="login-eyebrow">СИСТЕМА ЗА НЕДВИЖИМИ ИМОТИ</p>
                            <h1>Добре дошли</h1>
                            <p class="lead">Управлявайте имоти, клиенти, огледи и сделки на едно място.</p>
                            <?php form_open('login', 'login-form'); ?>
                            <?php field('email', 'Имейл', '', 'email', true, 'autocomplete="username"');
                            field('password', 'Парола', '', 'password', true, 'autocomplete="current-password"'); ?><button
                                class="button primary wide">Вход в системата →</button></form>
                            <p class="login-foot">Нямате клиентски профил? <a
                                    href="<?= esc(route('register')) ?>">Регистрирайте се</a> · <a
                                    href="<?= esc(route('catalog')) ?>">Към обявите</a></p>
                        </div>
                        <p class="login-caption">Имоти Томов · Курсов проект по Информационни системи</p><?php
}
function page_dashboard(): void
{
    $u = must_login();
    $args = [];
    $ow = own_where('p', $args);
    $active = (int) value_of("SELECT COUNT(*) FROM properties p WHERE p.status='active'" . $ow, $args);
    $args2 = [];
    $w2 = own_where('v', $args2);
    $upcoming = (int) value_of("SELECT COUNT(*) FROM viewings v WHERE v.status='planned' AND v.starts_at>=NOW()" . $w2, $args2);
    $args3 = [];
    $w3 = own_where('d', $args3);
    $closed = (int) value_of("SELECT COUNT(*) FROM deals d WHERE d.status='completed'" . $w3, $args3);
    $ar = [];
    $owc = own_where('c', $ar);
    $clients = (int) value_of('SELECT COUNT(*) FROM clients c WHERE 1=1' . $owc, $ar);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">ОБЩ ПРЕГЛЕД</div>
                                <h1>Здравейте, <?= esc($u['name']) ?> 👋</h1>
                                <p>Ето какво се случва в агенцията днес.</p>
                            </div><a class="button primary" href="<?= esc(route('property_form')) ?>">＋ Добави имот</a>
                        </div>
                        <section class="metrics">
                            <?php foreach ([['▱', 'Активни имоти', $active, 'blue'], ['▦', 'Предстоящи огледи', $upcoming, 'violet'], ['◈', 'Приключени сделки', $closed, 'green'], ['♙', 'Клиенти', $clients, 'amber']] as $x): ?>
                                <article class="metric-card">
                                    <div class="metric-icon <?= esc($x[3]) ?>"><?= esc($x[0]) ?></div>
                                    <span><?= esc($x[1]) ?></span><strong><?= esc((string) $x[2]) ?></strong>
                                </article><?php endforeach; ?>
                        </section>
                        <div class="dashboard-grid">
                            <section class="panel">
                                <div class="panel-head">
                                    <h2>Последни оферти</h2><a href="<?= esc(route('properties')) ?>">Виж всички →</a>
                                </div>
                                <div class="table-scroll">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Оферта</th>
                                                <th>Град / село</th>
                                                <th>Цена</th>
                                                <th>Статус</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $args = [];
                                            $own = own_where('p', $args);
                                            $items = all_rows("SELECT p.* FROM properties p WHERE 1=1" . $own . ' ORDER BY p.created_at DESC LIMIT 7', $args);
                                            foreach ($items as $r): ?>
                                                <tr>
                                                    <td><a class="strong-link"
                                                            href="<?= esc(route('property', ['id' => $r['id']])) ?>"><?= esc($r['title']) ?></a><small
                                                            class="block muted"><?= esc($r['ref_code']) ?></small></td>
                                                    <td><?= esc($r['city']) ?></td>
                                                    <td><?= amount($r['price']) ?></td>
                                                    <td><?= pill($r['status'], PROPERTY_STATUSES) ?></td>
                                                </tr>
                                            <?php endforeach;
                                            if (!$items)
                                                empty_row(4, 'Добавете първата оферта, за да започнете.'); ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                            <section class="panel">
                                <div class="panel-head">
                                    <h2>Предстоящи огледи</h2><a href="<?= esc(route('viewings')) ?>">Календар →</a>
                                </div>
                                <div class="appointments">
                                    <?php $args = [];
                                    $own = own_where('v', $args);
                                    $items = all_rows("SELECT v.*,p.title property_title,c.name client_name FROM viewings v JOIN properties p ON p.id=v.property_id JOIN clients c ON c.id=v.client_id WHERE v.status='planned' AND v.starts_at>=NOW()" . $own . ' ORDER BY v.starts_at LIMIT 5', $args);
                                    foreach ($items as $r): ?>
                                        <div class="appointment">
                                            <div class="date-box">
                                                <b><?= esc(date('d', strtotime($r['starts_at']))) ?></b><small><?= esc(date('m', strtotime($r['starts_at']))) ?></small>
                                            </div>
                                            <div><b><?= esc($r['property_title']) ?></b><small><?= esc(date('H:i', strtotime($r['starts_at']))) ?>
                                                    ч. · <?= esc($r['client_name']) ?></small></div>
                                        </div><?php endforeach;
                                    if (!$items): ?>
                                        <p class="empty-text">Няма предстоящи огледи.</p><?php endif; ?>
                                </div>
                            </section>
                        </div><?php
}
function page_properties(): void
{
    must_login();
    $w = " WHERE 1=1";
    $args = [];
    $w .= own_where('p', $args);
    $filters = [['q', '(p.title LIKE ? OR p.ref_code LIKE ?)'], ['city', 'p.city LIKE ?'], ['type', 'p.type=?'], ['deal_type', 'p.deal_type=?'], ['status', 'p.status=?']];
    foreach ($filters as [$key, $expr]) {
        $v = trim((string) ($_GET[$key] ?? ''));
        if ($v === '')
            continue;
        if ($key === 'q') {
            $w .= ' AND ' . $expr;
            $args[] = '%' . $v . '%';
            $args[] = '%' . $v . '%';
        } else {
            $w .= ' AND ' . $expr;
            $args[] = in_array($key, ['city'], true) ? '%' . $v . '%' : $v;
        }
    }
    foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $op) {
        if (isset($_GET[$key]) && is_numeric($_GET[$key]) && (float) $_GET[$key] >= 0) {
            $w .= ' AND p.price' . $op . '?';
            $args[] = (float) $_GET[$key];
        }
    }
    $rows = all_rows('SELECT p.*,u.name broker_name FROM properties p JOIN users u ON u.id=p.broker_id' . $w . ' ORDER BY p.created_at DESC LIMIT 250', $args);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">КАТАЛОГ</div>
                                <h1>Недвижими имоти</h1>
                                <p>Управление на активни и приключени оферти.</p>
                            </div><a class="button primary" href="<?= esc(route('property_form')) ?>">＋ Нов имот</a>
                        </div>
                        <section class="panel filters">
                            <form method="get" class="filters-grid"><input type="hidden" name="page"
                                    value="properties"><?php field('q', 'Търсене', $_GET['q'] ?? '', 'search', false, 'placeholder="Заглавие или код"');
                                    field('city', 'Град / село', $_GET['city'] ?? '', 'text', false, 'placeholder="Напр. Стара Загора"');
                                    chooser('type', 'Тип имот', ['' => 'Всички типове'] + PROPERTY_TYPES, $_GET['type'] ?? '');
                                    chooser('deal_type', 'Вид оферта', ['' => 'Всички'] + DEAL_TYPES, $_GET['deal_type'] ?? '');
                                    chooser('status', 'Статус', ['' => 'Всички'] + PROPERTY_STATUSES, $_GET['status'] ?? '');
                                    field('min_price', 'Цена от', $_GET['min_price'] ?? '', 'number', false, 'min="0" step="0.01"');
                                    field('max_price', 'Цена до', $_GET['max_price'] ?? '', 'number', false, 'min="0" step="0.01"'); ?>
                                <div class="filter-actions"><button class="button primary">Филтрирай</button><a
                                        class="button ghost" href="<?= esc(route('properties')) ?>">Изчисти</a></div>
                            </form>
                        </section>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>Списък с имоти</h2><span class="count"><?= count($rows) ?> резултата</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Код</th>
                                            <th>Имот</th>
                                            <th>Локация</th>
                                            <th>Тип</th>
                                            <th>Площ</th>
                                            <th>Цена</th>
                                            <th>Статус</th>
                                            <th>Брокер</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($rows as $p): ?>
                                            <tr>
                                                <td><span class="code"><?= esc($p['ref_code']) ?></span></td>
                                                <td><a class="strong-link"
                                                        href="<?= esc(route('property', ['id' => $p['id']])) ?>"><?= esc($p['title']) ?></a>
                                                </td>
                                                <td><?= esc($p['city']) ?><small
                                                        class="block muted"><?= esc($p['neighborhood']) ?></small></td>
                                                <td><?= esc(label_from(PROPERTY_TYPES, $p['type'])) ?><small
                                                        class="block muted"><?= esc(label_from(DEAL_TYPES, $p['deal_type'])) ?></small>
                                                </td>
                                                <td><?= esc($p['area']) ?> м²</td>
                                                <td class="bold"><?= amount($p['price']) ?></td>
                                                <td><?= pill($p['status'], PROPERTY_STATUSES) ?></td>
                                                <td><?= esc($p['broker_name']) ?></td>
                                            </tr><?php endforeach;
                                    if (!$rows)
                                        empty_row(8); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_property_form(): void
{
    must_login();
    $id = (int) ($_GET['id'] ?? 0);
    $p = $id ? property_record($id) : null;
    if ($p && in_array($p['status'], ['sold', 'rented'], true) && !is_admin())
        fail(409, 'Приключен имот може да се редактира само от администратор.');
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">ИМОТИ</div>
                                <h1><?= $p ? 'Редактиране на имот' : 'Добавяне на имот' ?></h1>
                                <p>Полетата, отбелязани със *, са задължителни.</p>
                            </div><a class="button ghost" href="<?= esc(route('properties')) ?>">← Назад</a>
                        </div>
                        <section class="panel form-panel">
                            <?php form_open('property_save'); ?><input type="hidden" name="id" value="<?= esc($id) ?>">
                            <h2 class="section-title">Основна информация</h2>
                            <div class="form-grid">
                                <?php field('ref_code', 'Код на оферта', $p['ref_code'] ?? '', 'text', true, 'maxlength="32" placeholder="SZ-0101"');
                                field('title', 'Заглавие', $p['title'] ?? '', 'text', true, 'maxlength="190"');
                                chooser('deal_type', 'Вид оферта', DEAL_TYPES, $p['deal_type'] ?? 'sale', true);
                                chooser('type', 'Тип имот', PROPERTY_TYPES, $p['type'] ?? 'apartment', true);
                                field('city', 'Град / село', $p['city'] ?? '', 'text', true);
                                field('neighborhood', 'Квартал', $p['neighborhood'] ?? '');
                                field('address', 'Адрес', $p['address'] ?? '', 'text', true);
                                field('area', 'Квадратура (м²)', $p['area'] ?? '', 'number', true, 'min="0.01" step="0.01"');
                                field('rooms', 'Брой стаи', $p['rooms'] ?? '', 'number', false, 'min="0" max="255"');
                                field('bedrooms', 'Спални', $p['bedrooms'] ?? '', 'number', false, 'min="0" max="255"');
                                field('floor_no', 'Етаж', $p['floor_no'] ?? '', 'number', false, 'min="-5" max="250"');
                                field('price', 'Цена (€)', $p['price'] ?? '', 'number', true, 'min="0.01" step="0.01"');
                                textarea_field('description', 'Описание', $p['description'] ?? ''); ?>
                            </div>
                            <h2 class="section-title">Контакти и брокер</h2>
                            <div class="form-grid">
                                <?php field('owner_name', 'Собственик / лице за контакт', $p['owner_name'] ?? '', 'text', true);
                                field('owner_phone', 'Телефон на собственик', $p['owner_phone'] ?? '', 'tel', true);
                                if (is_manager())
                                    chooser('broker_id', 'Отговорен брокер', brokers_options(), $p['broker_id'] ?? must_login()['id'], true); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">Запази имота</button><a
                                    class="button ghost" href="<?= esc(route('properties')) ?>">Отказ</a></div>
                            </form>
                        </section><?php
}
function page_property(): void
{
    $p = property_record((int) ($_GET['id'] ?? 0));
    $broker = one_row('SELECT name,email,phone FROM users WHERE id=?', [$p['broker_id']]);
    $photos = all_rows('SELECT id FROM property_photos WHERE property_id=? ORDER BY id DESC', [$p['id']]);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow"><?= esc($p['ref_code']) ?> ·
                                    <?= esc(label_from(DEAL_TYPES, $p['deal_type'])) ?>
                                </div>
                                <h1><?= esc($p['title']) ?></h1>
                                <p>⌖ <?= esc($p['city']) ?>, <?= esc($p['neighborhood']) ?> · <?= esc($p['address']) ?></p>
                            </div><a class="button ghost" href="<?= esc(route('properties')) ?>">← Към имотите</a>
                        </div>
                        <div class="property-grid">
                            <div>
                                <section class="panel property-main">
                                    <div class="property-banner">
                                        <span>⌂</span><strong><?= esc(label_from(PROPERTY_TYPES, $p['type'])) ?></strong>
                                    </div>
                                    <?php if ($photos): ?>
                                        <div class="photo-grid"><?php foreach ($photos as $photo): ?>
                                                <div><img loading="lazy" alt="Снимка на имот"
                                                        src="<?= esc(route('photo', ['id' => $photo['id']])) ?>"><?php form_open('photo_delete', 'inline-form'); ?><input
                                                        type="hidden" name="id" value="<?= esc($photo['id']) ?>"><button
                                                        class="tiny-button" data-confirm="Изтриване на снимката?">×
                                                        Премахни</button></form>
                                                </div><?php endforeach; ?>
                                        </div><?php endif; ?>
                                    <div class="property-body">
                                        <div class="between">
                                            <div class="price-big"><?= amount($p['price']) ?></div>
                                            <?= pill($p['status'], PROPERTY_STATUSES) ?>
                                        </div>
                                        <div class="detail-tags"><span>▣ <?= esc($p['area']) ?> м²</span><span>▤
                                                <?= esc($p['rooms'] ?? '—') ?> стаи</span><span>▥
                                                <?= esc($p['bedrooms'] ?? '—') ?>
                                                спални</span><span>↑ Етаж <?= esc($p['floor_no'] ?? '—') ?></span></div>
                                        <h2>Описание</h2>
                                        <p class="paragraph">
                                            <?= nl2br(esc($p['description'] ?: 'Няма добавено описание.')) ?>
                                        </p>
                                    </div>
                                </section>
                                <section class="panel">
                                    <div class="panel-head">
                                        <h2>Снимки</h2>
                                    </div>
                                    <div class="panel-body"><?php form_open('property_photo', 'upload-row'); ?><input
                                            type="hidden" name="property_id" value="<?= esc($p['id']) ?>"><input
                                            type="file" id="property-photos" name="photos[]"
                                            accept="image/jpeg,image/png,image/webp" multiple required><button
                                            class="button outline" id="upload-photos-button">Качи снимка</button></form>
                                        <small class="muted" id="photos-selection-info">
                                            Избери до 10 снимки наведнъж · JPG, PNG, WEBP · до 5 MB на снимка
                                        </small></div>
                                </section>
                            </div>
                            <div>
                                <section class="panel side-card">
                                    <h2>Информация за офертата</h2>
                                    <dl class="facts">
                                        <div>
                                            <dt>Брокер</dt>
                                            <dd><?= esc($broker['name']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Контакт брокер</dt>
                                            <dd><?= esc($broker['phone'] ?: $broker['email']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Собственик</dt>
                                            <dd><?= esc($p['owner_name']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Телефон</dt>
                                            <dd><?= esc($p['owner_phone']) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Публикуван</dt>
                                            <dd><?= esc(date('d.m.Y', strtotime($p['created_at']))) ?></dd>
                                        </div>
                                    </dl>
                                    <?php if (!in_array($p['status'], ['sold', 'rented'], true) || is_admin()): ?><a
                                            class="button primary wide"
                                            href="<?= esc(route('property_form', ['id' => $p['id']])) ?>">Редактирай
                                            имота</a><?php if (!in_array($p['status'], ['sold', 'rented'], true)): ?><?php form_open('property_status', 'status-form'); ?><input
                                                type="hidden" name="id"
                                                value="<?= esc($p['id']) ?>"><?php chooser('status', 'Промени статус', ['active' => 'Активен', 'reserved' => 'Резервиран', 'archived' => 'Архивиран'], $p['status']); ?><button
                                                class="button ghost wide">Промени</button></form>
                                        <?php endif; ?>     <?php endif; ?>
                                    <?php if (in_array($p['status'], ['active', 'reserved', 'archived'], true) || is_admin()): ?>
                                        <?php form_open('property_delete', 'status-form'); ?><input type="hidden" name="id"
                                            value="<?= esc($p['id']) ?>"><button class="button ghost wide"
                                            data-confirm="Сигурни ли сте? Имотът ще бъде изтрит. Ако има сделки, огледи или документи, използвайте Архивиране.">Изтрий
                                            окончателно</button></form><?php endif; ?>
                                </section>
                            </div>
                        </div><?php
}
function page_clients(): void
{
    must_login();
    $args = [];
    $where = own_where('c', $args);
    $q = trim((string) ($_GET['q'] ?? ''));
    if ($q !== '') {
        $where .= ' AND (c.name LIKE ? OR c.phone LIKE ?)';
        $args[] = '%' . $q . '%';
        $args[] = '%' . $q . '%';
    }
    $rows = all_rows('SELECT c.*,u.name broker_name FROM clients c JOIN users u ON u.id=c.broker_id WHERE 1=1' . $where . ' ORDER BY c.created_at DESC LIMIT 300', $args);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">CRM</div>
                                <h1>Клиенти</h1>
                                <p>Клиентска база и история на интересите.</p>
                            </div><a class="button primary" href="<?= esc(route('client_form')) ?>">＋ Нов клиент</a>
                        </div>
                        <section class="panel">
                            <div class="panel-head">
                                <form method="get" class="inline-search"><input type="hidden" name="page"
                                        value="clients"><input name="q" type="search" value="<?= esc($q) ?>"
                                        placeholder="Търсене по име или телефон"><button
                                        class="button primary">Търси</button></form><span class="count"><?= count($rows) ?>
                                    клиенти</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Име</th>
                                            <th>Телефон</th>
                                            <th>Имейл</th>
                                            <th>Роля</th>
                                            <th>Брокер</th>
                                            <th>Дата</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($rows as $c): ?>
                                            <tr>
                                                <td><a class="strong-link"
                                                        href="<?= esc(route('client', ['id' => $c['id']])) ?>"><?= esc($c['name']) ?></a>
                                                </td>
                                                <td><?= esc($c['phone']) ?></td>
                                                <td><?= esc($c['email'] ?? '—') ?></td>
                                                <td><?= esc(label_from(CLIENT_TYPES, $c['type'])) ?></td>
                                                <td><?= esc($c['broker_name']) ?></td>
                                                <td><?= esc(date('d.m.Y', strtotime($c['created_at']))) ?></td>
                                            </tr><?php endforeach;
                                    if (!$rows)
                                        empty_row(6); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_client_form(): void
{
    must_login();
    $id = (int) ($_GET['id'] ?? 0);
    $c = $id ? client_record($id) : null;
    ?>
                        <div class="page-head split">
                            <div>
                                <h1><?= $c ? 'Редактиране на клиент' : 'Нов клиент' ?></h1>
                                <p>Контакти и информация за търсенето.</p>
                            </div><a class="button ghost" href="<?= esc(route('clients')) ?>">← Клиенти</a>
                        </div>
                        <section class="panel form-panel"><?php form_open('client_save'); ?><input type="hidden" name="id"
                                value="<?= esc($id) ?>">
                            <div class="form-grid">
                                <?php field('name', 'Име и фамилия', $c['name'] ?? '', 'text', true);
                                field('phone', 'Телефон', $c['phone'] ?? '', 'tel', true);
                                field('email', 'Имейл', $c['email'] ?? '', 'email');
                                chooser('type', 'Тип клиент', CLIENT_TYPES, $c['type'] ?? 'buyer', true);
                                if (is_manager())
                                    chooser('broker_id', 'Отговорен брокер', brokers_options(), $c['broker_id'] ?? must_login()['id'], true);
                                textarea_field('notes', 'Бележки', $c['notes'] ?? ''); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">Запази клиента</button></div>
                            </form>
                        </section><?php
}
function page_client(): void
{
    $c = client_record((int) ($_GET['id'] ?? 0));
    $requirements = all_rows('SELECT * FROM requirements WHERE client_id=? ORDER BY created_at DESC', [$c['id']]);
    $interests = all_rows('SELECT i.*,p.title,p.ref_code,p.price FROM interests i JOIN properties p ON p.id=i.property_id WHERE i.client_id=? ORDER BY i.created_at DESC', [$c['id']]);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">КЛИЕНТ №<?= esc($c['id']) ?></div>
                                <h1><?= esc($c['name']) ?></h1>
                                <p><?= esc(label_from(CLIENT_TYPES, $c['type'])) ?> · <?= esc($c['phone']) ?> ·
                                    <?= esc($c['email']) ?>
                                </p>
                            </div>
                            <div class="head-actions"><a class="button outline"
                                    href="<?= esc(route('client_form', ['id' => $c['id']])) ?>">✎
                                    Редактирай</a><?php form_open('client_delete', 'inline-form'); ?><input type="hidden"
                                    name="id" value="<?= esc($c['id']) ?>"><button class="button ghost"
                                    data-confirm="Изтриване на клиента (само ако няма огледи или сделки)?">Изтрий</button>
                                </form>
                            </div>
                        </div>
                        <div class="two-columns">
                            <div>
                                <section class="panel">
                                    <div class="panel-head">
                                        <h2>Критерии за търсене</h2><a
                                            href="<?= esc(route('requirement_form', ['client_id' => $c['id']])) ?>">＋ Добави
                                            критерии</a>
                                    </div>
                                    <div class="panel-body">
                                        <?php if (!$requirements): ?>
                                            <p class="empty-text">Клиентът все още няма въведени критерии.</p>
                                        <?php endif;
                                        foreach ($requirements as $r): ?>
                                            <div class="req-item">
                                                <div><b><?= esc(label_from(DEAL_TYPES, $r['deal_type'])) ?> ·
                                                        <?= esc($r['type'] ? label_from(PROPERTY_TYPES, $r['type']) : 'Всеки тип') ?></b><small><?= esc(($r['city'] ?: 'Всички градове') . ' / ' . ($r['neighborhood'] ?: 'Всички квартали')) ?>
                                                        · До
                                                        <?= esc($r['max_price'] !== null ? amount($r['max_price']) : 'без лимит') ?></small>
                                                </div>
                                                <div class="req-actions"><a
                                                        href="<?= esc(route('requirement_form', ['id' => $r['id'], 'client_id' => $c['id']])) ?>">Редакция</a><?php form_open('requirement_delete'); ?><input
                                                        type="hidden" name="id" value="<?= esc($r['id']) ?>"><button
                                                        class="link-danger"
                                                        data-confirm="Изтриване на критериите?">Изтрий</button></form>
                                                </div>
                                            </div><?php endforeach; ?>
                                    </div>
                                </section>
                                <section class="panel">
                                    <div class="panel-head">
                                        <h2>Предложени имоти и интереси</h2>
                                    </div>
                                    <div class="table-scroll">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Имот</th>
                                                    <th>Цена</th>
                                                    <th>Статус</th>
                                                </tr>
                                            </thead>
                                            <tbody><?php foreach ($interests as $r): ?>
                                                    <tr>
                                                        <td><a class="strong-link"
                                                                href="<?= esc(route('property', ['id' => $r['property_id']])) ?>"><?= esc($r['title']) ?></a><small
                                                                class="block muted"><?= esc($r['ref_code']) ?></small></td>
                                                        <td><?= amount($r['price']) ?></td>
                                                        <td><?= esc(label_from(['suggested' => 'Предложен', 'interested' => 'Заинтересован', 'viewed' => 'Показан', 'declined' => 'Отказан'], $r['status'])) ?>
                                                        </td>
                                                    </tr><?php endforeach;
                                            if (!$interests)
                                                empty_row(3); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </section>
                            </div>
                            <div>
                                <section class="panel side-card">
                                    <h2>Регистрирай интерес</h2><?php form_open('interest_save', 'stack-form'); ?><input
                                        type="hidden" name="client_id" value="<?= esc($c['id']) ?>"><?php chooser('property_id', 'Имот', prop_options(), null, true);
                                          chooser('status', 'Статус', ['suggested' => 'Предложен', 'interested' => 'Заинтересован', 'viewed' => 'Показан', 'declined' => 'Отказан'], 'suggested');
                                          textarea_field('notes', 'Бележки'); ?><button
                                        class="button primary wide">Запази</button></form>
                                    <hr><a class="button outline wide"
                                        href="<?= esc(route('matching', ['client_id' => $c['id']])) ?>">◎ Намери подходящи
                                        имоти</a>
                                </section>
                                <section class="panel side-card">
                                    <h2>Бележки</h2>
                                    <p class="paragraph"><?= nl2br(esc($c['notes'] ?: 'Няма въведени бележки.')) ?></p>
                                </section>
                            </div>
                        </div><?php
}
function page_requirement_form(): void
{
    $cid = (int) ($_GET['client_id'] ?? 0);
    $c = client_record($cid);
    $id = (int) ($_GET['id'] ?? 0);
    $r = $id ? one_row('SELECT * FROM requirements WHERE id=? AND client_id=?', [$id, $cid]) : null;
    if ($id && !$r)
        fail(404, 'Не са намерени критерии.');
    ?>
                        <div class="page-head split">
                            <div>
                                <h1><?= $id ? 'Редакция на критерии' : 'Нови критерии за търсене' ?></h1>
                                <p>Клиент: <?= esc($c['name']) ?></p>
                            </div><a class="button ghost" href="<?= esc(route('client', ['id' => $cid])) ?>">← Към
                                клиента</a>
                        </div>
                        <section class="panel form-panel"><?php form_open('requirement_save'); ?><input type="hidden"
                                name="client_id" value="<?= esc($cid) ?>"><input type="hidden" name="id"
                                value="<?= esc($id) ?>">
                            <div class="form-grid">
                                <?php chooser('deal_type', 'Търси', DEAL_TYPES, $r['deal_type'] ?? 'sale', true);
                                chooser('type', 'Тип имот', ['' => 'Без значение'] + PROPERTY_TYPES, $r['type'] ?? '');
                                field('city', 'Град / село', $r['city'] ?? '');
                                field('neighborhood', 'Квартал', $r['neighborhood'] ?? '');
                                field('min_price', 'Минимална цена (€)', $r['min_price'] ?? '', 'number', false, 'step="0.01" min="0"');
                                field('max_price', 'Максимална цена (€)', $r['max_price'] ?? '', 'number', false, 'step="0.01" min="0"');
                                field('min_area', 'Минимална площ (м²)', $r['min_area'] ?? '', 'number', false, 'step="0.01" min="0"');
                                field('min_rooms', 'Минимален брой стаи', $r['min_rooms'] ?? '', 'number', false, 'min="0"');
                                textarea_field('notes', 'Допълнителни изисквания', $r['notes'] ?? ''); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">Запази критериите</button></div>
                            </form>
                        </section><?php
}
function page_viewings(): void
{
    must_login();
    $args = [];
    $where = own_where('v', $args);
    $rows = all_rows('SELECT v.*,p.title property_title,p.ref_code,c.name client_name,u.name broker_name FROM viewings v JOIN properties p ON p.id=v.property_id JOIN clients c ON c.id=v.client_id JOIN users u ON u.id=v.broker_id WHERE 1=1' . $where . ' ORDER BY v.starts_at DESC LIMIT 300', $args);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">ГРАФИК</div>
                                <h1>Огледи</h1>
                                <p>Планирани, проведени и отменени огледи.</p>
                            </div>
                        </div>
                        <section class="panel form-panel">
                            <h2 class="section-title">Насрочи нов оглед</h2><?php form_open('viewing_save'); ?>
                            <div class="form-grid">
                                <?php chooser('property_id', 'Имот', prop_options(), null, true);
                                chooser('client_id', 'Клиент', client_options(), null, true);
                                field('starts_at', 'Дата и час', '', 'datetime-local', true);
                                chooser('duration_min', 'Продължителност', ['30' => '30 мин.', '45' => '45 мин.', '60' => '60 мин.', '90' => '90 мин.', '120' => '120 мин.'], '60', true);
                                textarea_field('note', 'Бележки / уговорка със собственик'); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">＋ Планирай оглед</button></div>
                            </form>
                            <div class="hint">Системата проверява дали брокерът има друг насрочен оглед през същия времеви
                                интервал.</div>
                        </section>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>График на огледите</h2><span class="count"><?= count($rows) ?> записа</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Дата / час</th>
                                            <th>Имот</th>
                                            <th>Клиент</th>
                                            <th>Брокер</th>
                                            <th>Продълж.</th>
                                            <th>Статус</th>
                                            <th>Действие</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($rows as $v): ?>
                                            <tr>
                                                <td class="bold"><?= esc(date('d.m.Y', strtotime($v['starts_at']))) ?><small
                                                        class="block muted"><?= esc(date('H:i', strtotime($v['starts_at']))) ?>
                                                        ч.</small></td>
                                                <td><?= esc($v['property_title']) ?><small
                                                        class="block muted"><?= esc($v['ref_code']) ?></small></td>
                                                <td><?= esc($v['client_name']) ?></td>
                                                <td><?= esc($v['broker_name']) ?></td>
                                                <td><?= esc($v['duration_min']) ?> мин.</td>
                                                <td><?= pill($v['status'], VIEWING_STATUSES) ?></td>
                                                <td><a class="tiny-button"
                                                        href="<?= esc(route('viewing_print', ['id' => $v['id']])) ?>"
                                                        target="_blank" rel="noopener">Протокол</a>
                                                    <?php if ($v['status'] === 'planned'): ?>
                                                        <?php form_open('viewing_status', 'inline-form'); ?><input type="hidden"
                                                            name="id" value="<?= esc($v['id']) ?>"><select name="status">
                                                            <option value="completed">Проведен</option>
                                                            <option value="cancelled">Отменен</option>
                                                            <option value="no_show">Не се е състоял</option>
                                                        </select><button class="tiny-button">✓</button></form>
                                                    <?php else: ?>—<?php endif; ?>
                                                </td>
                                            </tr><?php endforeach;
                                    if (!$rows)
                                        empty_row(7); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_deals(): void
{
    must_login();
    $args = [];
    $where = own_where('d', $args);
    $rows = all_rows('SELECT d.*,p.title property_title,p.ref_code,c.name client_name,u.name broker_name FROM deals d JOIN properties p ON p.id=d.property_id JOIN clients c ON c.id=d.client_id JOIN users u ON u.id=d.broker_id WHERE 1=1' . $where . ' ORDER BY d.deal_date DESC, d.id DESC LIMIT 300', $args);
    ?>
                        <div class="page-head">
                            <div class="eyebrow">ТРАНЗАКЦИИ</div>
                            <h1>Сделки</h1>
                            <p>Продажби, наеми и комисионни.</p>
                        </div>
                        <section class="panel form-panel">
                            <h2 class="section-title">Нова сделка</h2><?php form_open('deal_save'); ?>
                            <div class="form-grid">
                                <?php chooser('property_id', 'Имот', prop_options(), null, true);
                                chooser('client_id', 'Клиент', client_options(), null, true);
                                field('amount', 'Стойност на сделката (€)', '', 'number', true, 'min="0.01" step="0.01"');
                                field('commission_percent', 'Комисионна (%)', '3', 'number', true, 'min="0" max="100" step="0.01"');
                                field('deal_date', 'Дата', date('Y-m-d'), 'date', true);
                                chooser('status', 'Етап', ['pending' => 'В процес', 'completed' => 'Приключена'], 'completed', true);
                                textarea_field('note', 'Бележки'); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">Регистрирай сделката</button></div>
                            </form>
                            <div class="hint">При приключена сделка имотът автоматично се отбелязва като продаден или
                                отдаден и повече не е активна оферта.</div>
                        </section>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>История на сделките</h2><span class="count"><?= count($rows) ?> записа</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Дата</th>
                                            <th>Имот</th>
                                            <th>Клиент</th>
                                            <th>Вид</th>
                                            <th>Стойност</th>
                                            <th>Комисионна</th>
                                            <th>Статус</th>
                                            <th>Действие</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($rows as $d): ?>
                                            <tr>
                                                <td><?= esc(date('d.m.Y', strtotime($d['deal_date']))) ?></td>
                                                <td><?= esc($d['property_title']) ?><small
                                                        class="block muted"><?= esc($d['ref_code']) ?></small></td>
                                                <td><?= esc($d['client_name']) ?></td>
                                                <td><?= esc(label_from(DEAL_TYPES, $d['type'])) ?></td>
                                                <td class="bold"><?= amount($d['amount']) ?></td>
                                                <td><?= amount($d['commission_amount']) ?><small
                                                        class="block muted"><?= esc($d['commission_percent']) ?>%</small></td>
                                                <td><?= pill($d['status'], DEAL_STATUSES) ?></td>
                                                <td><?php if ($d['status'] === 'pending'): ?><?php form_open('deal_status', 'inline-form'); ?><input
                                                            type="hidden" name="id" value="<?= esc($d['id']) ?>"><select
                                                            name="status">
                                                            <option value="completed">Приключи</option>
                                                            <option value="cancelled">Откажи</option>
                                                        </select><button class="tiny-button"
                                                            data-confirm="Потвърждавате ли промяната?">✓</button></form>
                                                    <?php else: ?>—<?php endif; ?></td>
                                            </tr><?php endforeach;
                                    if (!$rows)
                                        empty_row(8); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function matching_sql(array $r): array
{
    $sql = "SELECT p.* FROM properties p WHERE p.status='active' AND p.deal_type=?";
    $args = [$r['deal_type']];
    foreach (['type' => 'p.type', 'city' => 'p.city', 'neighborhood' => 'p.neighborhood'] as $key => $col) {
        if ($r[$key] !== null && $r[$key] !== '') {
            $sql .= " AND $col " . ($key === 'type' ? '= ?' : 'LIKE ?');
            $args[] = $key === 'type' ? $r[$key] : '%' . $r[$key] . '%';
        }
    }
    foreach (['min_price' => ['p.price', '>='], 'max_price' => ['p.price', '<='], 'min_area' => ['p.area', '>='], 'min_rooms' => ['p.rooms', '>=']] as $key => [$col, $op]) {
        if ($r[$key] !== null) {
            $sql .= " AND $col $op ?";
            $args[] = $r[$key];
        }
    }
    if (!is_manager()) {
        $sql .= ' AND p.broker_id=?';
        $args[] = current_user()['id'];
    }
    $sql .= ' ORDER BY p.price ASC LIMIT 80';
    return [$sql, $args];
}
function page_matching(): void
{
    must_login();
    $clients = client_options();
    $cid = (int) ($_GET['client_id'] ?? 0);
    $c = $cid ? client_record($cid) : null;
    ?>
                        <div class="page-head">
                            <div class="eyebrow">ИНТЕЛИГЕНТНО ТЪРСЕНЕ</div>
                            <h1>Подходящи имоти</h1>
                            <p>Автоматично съпоставяне на изискванията на клиента с активните оферти.</p>
                        </div>
                        <section class="panel filters">
                            <form method="get" class="inline-search"><input type="hidden" name="page"
                                    value="matching"><label class="field grow"><span>Избери клиент</span><select
                                        name="client_id"
                                        required><?= select_options(['' => '— Изберете клиент —'] + $clients, $cid ?: '') ?></select></label><button
                                    class="button primary">Покажи съвпадения</button></form>
                        </section>
                        <?php if ($c):
                            $reqs = all_rows('SELECT * FROM requirements WHERE client_id=?', [$cid]);
                            if (!$reqs): ?>
                                <section class="panel panel-body">
                                    <p class="empty-text">За този клиент все още няма критерии за търсене. <a
                                            href="<?= esc(route('requirement_form', ['client_id' => $cid])) ?>">Добавете
                                            критерии</a>.
                                    </p>
                                </section><?php endif;
                            foreach ($reqs as $r):
                                [$sql, $args] = matching_sql($r);
                                $rows = all_rows($sql, $args); ?>
                                <section class="panel">
                                    <div class="panel-head">
                                        <div>
                                            <h2><?= esc(label_from(DEAL_TYPES, $r['deal_type'])) ?> ·
                                                <?= esc($r['type'] ? label_from(PROPERTY_TYPES, $r['type']) : 'Всички типове') ?>
                                            </h2>
                                            <small class="muted"><?= esc($r['city'] ?: 'Всеки град') ?> ·
                                                <?= esc($r['neighborhood'] ?: 'Всеки квартал') ?> · До
                                                <?= esc($r['max_price'] === null ? 'без лимит' : amount($r['max_price'])) ?></small>
                                        </div><span class="count"><?= count($rows) ?> съвпадения</span>
                                    </div>
                                    <div class="table-scroll">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>Имот</th>
                                                    <th>Местоположение</th>
                                                    <th>Площ</th>
                                                    <th>Цена</th>
                                                    <th>Отбележи интерес</th>
                                                </tr>
                                            </thead>
                                            <tbody><?php foreach ($rows as $p): ?>
                                                    <tr>
                                                        <td><a class="strong-link"
                                                                href="<?= esc(route('property', ['id' => $p['id']])) ?>"><?= esc($p['title']) ?></a><small
                                                                class="block muted"><?= esc($p['ref_code']) ?></small></td>
                                                        <td><?= esc($p['city'] . ' · ' . $p['neighborhood']) ?></td>
                                                        <td><?= esc($p['area']) ?> м²</td>
                                                        <td class="bold"><?= amount($p['price']) ?></td>
                                                        <td><?php form_open('interest_save', 'inline-form'); ?><input type="hidden"
                                                                name="client_id" value="<?= esc($cid) ?>"><input type="hidden"
                                                                name="property_id" value="<?= esc($p['id']) ?>"><input type="hidden"
                                                                name="status" value="suggested"><button class="tiny-button">+
                                                                Предложи</button></form>
                                                        </td>
                                                    </tr>
                                                <?php endforeach;
                                            if (!$rows)
                                                empty_row(5, 'Няма оферти, отговарящи на тези изисквания.'); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </section><?php endforeach; endif;
}
function page_finance(): void
{
    only_roles('admin');
    $comm = (float) value_of("SELECT COALESCE(SUM(commission_amount),0) FROM deals WHERE status='completed'");
    $cost = (float) value_of('SELECT COALESCE(SUM(amount),0) FROM expenses');
    $expenses = all_rows('SELECT e.*,u.name creator FROM expenses e JOIN users u ON u.id=e.creator_id ORDER BY e.expense_date DESC,e.id DESC LIMIT 200');
    ?>
                        <div class="page-head">
                            <div class="eyebrow">ФИНАНСОВ МОДУЛ</div>
                            <h1>Финанси</h1>
                            <p>Комисионни, разходи и резултат за агенцията.</p>
                        </div>
                        <section class="metrics metrics-three">
                            <?php foreach ([['€', 'Приходи от комисионни', amount($comm), 'green'], ['−', 'Разходи', amount($cost), 'amber'], ['=', 'Финансов резултат', amount($comm - $cost), 'blue']] as $x): ?>
                                <article class="metric-card">
                                    <div class="metric-icon <?= esc($x[3]) ?>"><?= esc($x[0]) ?></div>
                                    <span><?= esc($x[1]) ?></span><strong><?= esc($x[2]) ?></strong>
                                </article><?php endforeach; ?>
                        </section>
                        <section class="panel form-panel">
                            <h2 class="section-title">Добавяне на разход</h2><?php form_open('expense_save'); ?>
                            <div class="form-grid">
                                <?php field('title', 'Описание', '', 'text', true);
                                chooser('category', 'Категория', ['advertising' => 'Реклама', 'office' => 'Офис', 'transport' => 'Транспорт', 'maintenance' => 'Поддръжка', 'other' => 'Други'], 'advertising');
                                field('amount', 'Сума (€)', '', 'number', true, 'min="0.01" step="0.01"');
                                field('expense_date', 'Дата', date('Y-m-d'), 'date', true); ?>
                            </div>
                            <div class="form-actions"><button class="button primary">Добави разход</button></div>
                            </form>
                        </section>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>Регистрирани разходи</h2>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Дата</th>
                                            <th>Описание</th>
                                            <th>Категория</th>
                                            <th>Сума</th>
                                            <th>Въведен от</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($expenses as $e): ?>
                                            <tr>
                                                <td><?= esc(date('d.m.Y', strtotime($e['expense_date']))) ?></td>
                                                <td class="bold"><?= esc($e['title']) ?></td>
                                                <td><?= esc(label_from(['advertising' => 'Реклама', 'office' => 'Офис', 'transport' => 'Транспорт', 'maintenance' => 'Поддръжка', 'other' => 'Други'], $e['category'])) ?>
                                                </td>
                                                <td><?= amount($e['amount']) ?></td>
                                                <td><?= esc($e['creator']) ?></td>
                                                <td><?php form_open('expense_delete', 'inline-form'); ?><input type="hidden"
                                                        name="id" value="<?= esc($e['id']) ?>"><button class="tiny-button"
                                                        data-confirm="Изтриване на разхода?">Изтрий</button></form>
                                                </td>
                                            </tr><?php endforeach;
                                    if (!$expenses)
                                        empty_row(6); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_employees(): void
{
    only_roles('admin');
    $staff = all_rows('SELECT u.*, (SELECT COUNT(*) FROM properties p WHERE p.broker_id=u.id AND p.status IN (\'active\',\'reserved\')) active_listings FROM users u ORDER BY u.active DESC,u.name');
    ?>
                        <div class="page-head">
                            <div class="eyebrow">ЕКИП</div>
                            <h1>Служители</h1>
                            <p>Потребителски профили, роли и достъп.</p>
                        </div>
                        <?php if (current_user()['role'] === 'admin'): ?>
                            <section class="panel form-panel">
                                <h2 class="section-title">Добавяне на служител</h2><?php form_open('employee_save'); ?>
                                <div class="form-grid">
                                    <?php field('name', 'Име и фамилия', '', 'text', true);
                                    field('email', 'Имейл', '', 'email', true);
                                    field('phone', 'Телефон', '', 'tel');
                                    field('password', 'Начална парола (5+ символа)', '', 'password', true, 'minlength="5"');
                                    chooser('role','Роля',['broker' => 'Брокер','client' => 'Клиент'],'broker',true); ?>
                                </div>
                                <div class="form-actions"><button class="button primary">＋ Създай профил</button></div>
                                </form>
                            </section><?php endif; ?>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>Екип на агенцията</h2><span class="count"><?= count($staff) ?> профила</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Служител</th>
                                            <th>Контакт</th>
                                            <th>Роля</th>
                                            <th>Активни имоти</th>
                                            <th>Статус</th>
                                            <th>Действие</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($staff as $s): ?>
                                            <tr>
                                                <td class="bold"><?= esc($s['name']) ?></td>
                                                <td><?= esc($s['email']) ?><small
                                                        class="block muted"><?= esc($s['phone']) ?></small></td>
                                                <td><?= esc(label_from(['admin' => 'Администратор', 'broker' => 'Брокер', 'client' => 'Клиент'], $s['role'])) ?>
                                                </td>
                                                <td><?= esc($s['active_listings']) ?></td>
                                                <td><?= pill($s['active'] ? 'active' : 'archived', ['active' => 'Активен', 'archived' => 'Деактивиран']) ?>
                                                </td>
                                                <td><?php if (current_user()['role'] === 'admin' && (int) $s['id'] !== (int) current_user()['id']): ?><?php form_open('employee_status', 'inline-form'); ?><input
                                                            type="hidden" name="id" value="<?= esc($s['id']) ?>"><button
                                                            class="tiny-button"
                                                            data-confirm="Промяна на достъпа на служителя?"><?= $s['active'] ? 'Деактивирай' : 'Активирай' ?></button>
                                                        </form><?php else: ?>—<?php endif; ?></td>
                                            </tr><?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_documents(): void
{
    must_login();
    $args = [];
    $where = '';
    if (!is_manager()) {
        $where = ' WHERE p.broker_id=? OR d.broker_id=?';
        $args = [current_user()['id'], current_user()['id']];
    }
    $docs = all_rows('SELECT f.*,p.title property_title,d.id deal_link,u.name creator_name FROM documents f LEFT JOIN properties p ON p.id=f.property_id LEFT JOIN deals d ON d.id=f.deal_id JOIN users u ON u.id=f.creator_id' . $where . ' ORDER BY f.created_at DESC LIMIT 200', $args);
    $args = [];
    $own = own_where('d', $args);
    $deals = array_column(all_rows("SELECT d.id,CONCAT('Сделка №',d.id) label FROM deals d WHERE 1=1" . $own . ' ORDER BY d.id DESC LIMIT 150', $args), 'label', 'id');
    ?>
                        <div class="page-head">
                            <div class="eyebrow">АРХИВ</div>
                            <h1>Документи</h1>
                            <p>Договори, протоколи от огледи и други файлове.</p>
                        </div>
                        <section class="panel form-panel">
                            <h2 class="section-title">Качване на документ</h2><?php form_open('document_upload'); ?>
                            <div class="form-grid">
                                <?php field('title', 'Наименование', '', 'text', true);
                                chooser('property_id', 'Към имот', ['' => 'Не е избран'] + prop_options());
                                chooser('deal_id', 'Към сделка', ['' => 'Не е избрана'] + $deals); ?><label
                                    class="field"><span>Файл (PDF, JPG, PNG) *</span><input type="file" name="document"
                                        accept=".pdf,.jpg,.jpeg,.png" required></label>
                            </div>
                            <div class="form-actions"><button class="button primary">⇧ Качи документа</button></div>
                            </form>
                            <p class="hint">Максимум 5 MB. Файловете се съхраняват извън публичната папка и са достъпни само
                                през защитен маршрут.</p>
                        </section>
                        <section class="panel">
                            <div class="panel-head">
                                <h2>Архив от документи</h2><span class="count"><?= count($docs) ?> записа</span>
                            </div>
                            <div class="table-scroll">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Документ</th>
                                            <th>Свързан имот</th>
                                            <th>Добавен от</th>
                                            <th>Размер</th>
                                            <th>Дата</th>
                                            <th>Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody><?php foreach ($docs as $d): ?>
                                            <tr>
                                                <td class="bold"><?= esc($d['title']) ?><small
                                                        class="block muted"><?= esc($d['original_filename']) ?></small></td>
                                                <td><?= esc($d['property_title'] ?? ($d['deal_link'] ? 'Сделка №' . $d['deal_link'] : '—')) ?>
                                                </td>
                                                <td><?= esc($d['creator_name']) ?></td>
                                                <td><?= esc(number_format($d['byte_size'] / 1024, 1)) ?> KB</td>
                                                <td><?= esc(date('d.m.Y', strtotime($d['created_at']))) ?></td>
                                                <td>
                                                    <div class="head-actions"><a class="tiny-button"
                                                            href="<?= esc(route('download', ['id' => $d['id']])) ?>">↓
                                                            Изтегли</a><?php if (is_manager() || (int) $d['creator_id'] === (int) current_user()['id']): ?><?php form_open('document_delete', 'inline-form'); ?><input
                                                                type="hidden" name="id" value="<?= esc($d['id']) ?>"><button
                                                                class="tiny-button"
                                                                data-confirm="Изтриване на документа?">Изтрий</button></form>
                                                        <?php endif; ?></div>
                                                </td>
                                            </tr><?php endforeach;
                                    if (!$docs)
                                        empty_row(6); ?>
                                    </tbody>
                                </table>
                            </div>
                        </section><?php
}
function page_reports(): void
{
    only_roles('admin');
    $active = (int) value_of("SELECT COUNT(*) FROM properties WHERE status='active'");
    $closed = (int) value_of("SELECT COUNT(*) FROM properties WHERE status IN ('sold','rented')");
    $deals = (int) value_of("SELECT COUNT(*) FROM deals WHERE status='completed'");
    $monthly = all_rows("SELECT DATE_FORMAT(deal_date,'%Y-%m') month,COUNT(*) total,COALESCE(SUM(commission_amount),0) commission FROM deals WHERE status='completed' GROUP BY DATE_FORMAT(deal_date,'%Y-%m') ORDER BY month DESC LIMIT 12");
    $bytype = all_rows("SELECT type,COUNT(*) count FROM properties WHERE status='active' GROUP BY type ORDER BY count DESC");
    $max = 1;
    foreach ($bytype as $x)
        $max = max($max, (int) $x['count']);
    ?>
                        <div class="page-head split">
                            <div>
                                <div class="eyebrow">АНАЛИЗ И ОТЧЕТНОСТ</div>
                                <h1>Справки и статистики</h1>
                                <p>Активни оферти, успешни сделки и резултати по месеци.</p>
                            </div>
                            <div class="head-actions"><a class="button outline"
                                    href="<?= esc(route('export', ['kind' => 'properties'])) ?>">↓ Активни оферти CSV</a><a
                                    class="button outline" href="<?= esc(route('export', ['kind' => 'deals'])) ?>">↓ Успешни
                                    сделки CSV</a></div>
                        </div>
                        <section class="metrics metrics-three">
                            <?php foreach ([['⌂', 'Активни оферти', $active, 'blue'], ['◎', 'Приключени оферти', $closed, 'amber'], ['◈', 'Успешни сделки', $deals, 'green']] as $x): ?>
                                <article class="metric-card">
                                    <div class="metric-icon <?= esc($x[3]) ?>"><?= esc($x[0]) ?></div>
                                    <span><?= esc($x[1]) ?></span><strong><?= esc((string) $x[2]) ?></strong>
                                </article><?php endforeach; ?>
                        </section>
                        <div class="dashboard-grid">
                            <section class="panel">
                                <div class="panel-head">
                                    <h2>Успешни сделки по месеци</h2>
                                </div>
                                <div class="table-scroll">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Месец</th>
                                                <th>Брой</th>
                                                <th>Комисионни</th>
                                            </tr>
                                        </thead>
                                        <tbody><?php foreach ($monthly as $r): ?>
                                                <tr>
                                                    <td><?= esc($r['month']) ?></td>
                                                    <td class="bold"><?= esc($r['total']) ?></td>
                                                    <td><?= amount($r['commission']) ?></td>
                                                </tr><?php endforeach;
                                        if (!$monthly)
                                            empty_row(3); ?>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                            <section class="panel">
                                <div class="panel-head">
                                    <h2>Активни имоти по вид</h2>
                                </div>
                                <div class="panel-body bars"><?php foreach ($bytype as $r): ?>
                                        <div class="bar-item">
                                            <div>
                                                <span><?= esc(label_from(PROPERTY_TYPES, $r['type'])) ?></span><b><?= esc($r['count']) ?></b>
                                            </div>
                                            <div class="bar-track">
                                                <div class="bar-fill"
                                                    style="width:<?= esc((int) round($r['count'] / $max * 100)) ?>%">
                                                </div>
                                            </div>
                                        </div><?php endforeach;
                                if (!$bytype): ?>
                                        <p class="empty-text">Няма активни имоти.</p><?php endif; ?>
                                </div>
                            </section>
                        </div><?php
}
function csv_export(string $kind): never
{
    only_roles('admin');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="imoti_tomov_' . ($kind === 'deals' ? 'deals' : 'properties') . '.csv"');
    $f = fopen('php://output', 'wb');
    fwrite($f, "\xEF\xBB\xBF");
    if ($kind === 'deals') {
        $rows = all_rows("SELECT d.deal_date,p.ref_code,p.title,c.name,d.type,d.amount,d.commission_amount FROM deals d JOIN properties p ON p.id=d.property_id JOIN clients c ON c.id=d.client_id WHERE d.status='completed' ORDER BY d.deal_date DESC");
        $headers = ['Дата', 'Код', 'Имот', 'Клиент', 'Вид', 'Цена (€)', 'Комисионна (€)'];
    } else {
        $rows = all_rows("SELECT ref_code,title,city,neighborhood,type,deal_type,area,price,status FROM properties WHERE status='active' ORDER BY id DESC");
        $headers = ['Код', 'Имот', 'Град / село',  'Квартал', 'Тип', 'Оферта', 'Площ', 'Цена (€)', 'Статус'];
    }
    fputcsv($f, $headers, ';');
    foreach ($rows as $row) {
        $safe = array_map(function ($v) {
            $s = (string) ($v ?? '');
            return preg_match('/^[\s]*[=+@\-]/u', $s) ? "'" . $s : $s;
        }, array_values($row));
        fputcsv($f, $safe, ';');
    }
    fclose($f);
    exit;
}
function send_file(string $kind, int $id): never
{
    if ($kind === 'photo') {
        $row = one_row('SELECT ph.*,p.broker_id,p.status FROM property_photos ph JOIN properties p ON p.id=ph.property_id WHERE ph.id=?', [$id]);
        if (!$row)
            fail(404, 'Снимката не е намерена.');
        if ($row['status'] !== 'active') {
            if (!current_user() || !is_staff() || (!is_admin() && (int) $row['broker_id'] !== (int) current_user()['id']))
                fail(404, 'Снимката не е налична.');
        }
        $stored = $row['stored_filename'];
        $mime = $row['mime_type'];
        $name = 'property-photo-' . $id;
    } else {
        only_roles('admin', 'broker');
        $row = one_row('SELECT f.*,p.broker_id property_broker,d.broker_id deal_broker FROM documents f LEFT JOIN properties p ON p.id=f.property_id LEFT JOIN deals d ON d.id=f.deal_id WHERE f.id=?', [$id]);
        if (!$row)
            fail(404, 'Документът не е намерен.');
        if (!is_manager() && (int) ($row['property_broker'] ?? 0) !== (int) current_user()['id'] && (int) ($row['deal_broker'] ?? 0) !== (int) current_user()['id'])
            fail(403, 'Нямате достъп до файла.');
        $stored = $row['stored_filename'];
        $mime = $row['mime_type'];
        $name = $row['original_filename'];
    }
    $path = upload_dir() . '/' . basename($stored);
    if (!is_file($path))
        fail(404, 'Файлът липсва.');
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: ' . ($kind === 'photo' ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . '"');
    readfile($path);
    exit;
}
function page_viewing_print(): never
{
    $v = check_access(one_row('SELECT v.*,p.title property_title,p.ref_code,p.city,p.address,p.owner_name,p.owner_phone,c.name client_name,c.phone client_phone,u.name broker_name FROM viewings v JOIN properties p ON p.id=v.property_id JOIN clients c ON c.id=v.client_id JOIN users u ON u.id=v.broker_id WHERE v.id=?', [(int) ($_GET['id'] ?? 0)]));
    header('Content-Type: text/html; charset=UTF-8');
    ?>
                        <!doctype html>
                        <html lang="bg">

                        <head>
                            <meta charset="utf-8">
                            <title>Протокол за оглед №<?= esc($v['id']) ?></title>
                            <style>
                                body {
                                    font-family: Arial, Helvetica, sans-serif;
                                    color: #253c52;
                                    max-width: 850px;
                                    margin: 46px auto;
                                    line-height: 1.7
                                }

                                header {
                                    display: flex;
                                    justify-content: space-between;
                                    border-bottom: 3px solid #1b4b74;
                                    padding-bottom: 18px;
                                    margin-bottom: 35px
                                }

                                header b {
                                    font-size: 26px
                                }

                                h1 {
                                    font-size: 24px;
                                    text-align: center;
                                    margin-bottom: 30px
                                }

                                dl div {
                                    display: flex;
                                    padding: 11px 0;
                                    border-bottom: 1px solid #dae0e9
                                }

                                dt {
                                    width: 190px;
                                    color: #6b7c90
                                }

                                dd {
                                    font-weight: bold;
                                    margin: 0;
                                    flex: 1
                                }

                                .signatures {
                                    display: grid;
                                    grid-template-columns: repeat(3, 1fr);
                                    gap: 32px;
                                    margin-top: 90px
                                }

                                .signatures div {
                                    border-top: 1px solid #506579;
                                    padding-top: 7px;
                                    text-align: center;
                                    font-size: 13px
                                }

                                .note {
                                    margin-top: 40px;
                                    color: #607185;
                                    font-size: 12px
                                }

                                .print-button {
                                    position: fixed;
                                    right: 24px;
                                    top: 20px;
                                    border: 0;
                                    background: #2867cf;
                                    color: white;
                                    padding: 12px 20px;
                                    border-radius: 8px;
                                    cursor: pointer
                                }

                                @media print {
                                    .print-button {
                                        display: none
                                    }

                                    body {
                                        margin: 25px auto
                                    }
                                }
                            </style>
                        </head>

                        <body><button class="print-button" onclick="window.print()">Печат / Запази като PDF</button>
                            <header><b>⌂ Имоти Томов</b><small>Информационна система · Вариант 13</small></header>
                            <h1>ПРОТОКОЛ ЗА ОГЛЕД НА НЕДВИЖИМ ИМОТ</h1>
                            <dl>
                                <div>
                                    <dt>Номер на оглед</dt>
                                    <dd>№<?= esc($v['id']) ?></dd>
                                </div>
                                <div>
                                    <dt>Дата и час</dt>
                                    <dd><?= esc(date('d.m.Y, H:i', strtotime($v['starts_at']))) ?> ч.</dd>
                                </div>
                                <div>
                                    <dt>Имот</dt>
                                    <dd><?= esc($v['ref_code'] . ' – ' . $v['property_title']) ?></dd>
                                </div>
                                <div>
                                    <dt>Адрес</dt>
                                    <dd><?= esc($v['city'] . ', ' . $v['address']) ?></dd>
                                </div>
                                <div>
                                    <dt>Брокер</dt>
                                    <dd><?= esc($v['broker_name']) ?></dd>
                                </div>
                                <div>
                                    <dt>Клиент</dt>
                                    <dd><?= esc($v['client_name'] . ' · ' . $v['client_phone']) ?></dd>
                                </div>
                                <div>
                                    <dt>Собственик / контакт</dt>
                                    <dd><?= esc($v['owner_name'] . ' · ' . $v['owner_phone']) ?></dd>
                                </div>
                                <div>
                                    <dt>Продължителност</dt>
                                    <dd><?= esc($v['duration_min']) ?> минути</dd>
                                </div>
                                <div>
                                    <dt>Резултат</dt>
                                    <dd><?= esc(label_from(VIEWING_STATUSES, $v['status'])) ?></dd>
                                </div>
                            </dl>
                            <p class="note">Бележки: <?= nl2br(esc($v['note'] ?? '—')) ?></p>
                            <div class="signatures">
                                <div>Брокер</div>
                                <div>Клиент</div>
                                <div>Собственик / представител</div>
                            </div>
                            <p class="note">Генерирано от Имоти Томов на <?= date('d.m.Y') ?>. Документът е за учебна
                                демонстрация.</p>
                        </body>

                        </html>
                        <?php exit;
}
