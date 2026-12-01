<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Database;
use App\Core\HtmlSanitizer;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Session;
use App\Core\Validator;
use App\Services\Resources;

/**
 * Generic list / search / filter / sort / paginate / create / edit / delete for the
 * resources declared in App\Services\Resources.
 */
final class ResourceController extends AdminController
{
    public function index(string $key): void
    {
        $def = $this->def($key);
        $where = ['1=1'];
        $params = [];

        $q = trim((string) $this->request->query('q', ''));
        if ($q !== '' && !empty($def['search'])) {
            $likes = [];
            foreach ($def['search'] as $i => $col) {
                $likes[] = "`$col` LIKE :q$i";
                $params["q$i"] = '%' . $q . '%';
            }
            $where[] = '(' . implode(' OR ', $likes) . ')';
        }
        $activeFilters = [];
        foreach ($def['filters'] ?? [] as $col => $f) {
            $v = (string) $this->request->query($col, '');
            $options = $this->filterOptions($f);
            if ($v !== '' && array_key_exists($v, $options)) {
                $where[] = "`$col` = :f_$col";
                $params["f_$col"] = $v;
                $activeFilters[$col] = $v;
            }
        }

        $order = $def['order'];
        $sort = (string) $this->request->query('sort', '');
        if ($sort !== '' && array_key_exists($sort, $def['list'])) {
            $dir = $this->request->query('dir') === 'desc' ? 'DESC' : 'ASC';
            $order = "`$sort` $dir";
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) Database::value("SELECT COUNT(*) FROM `{$def['table']}` WHERE $whereSql", $params);
        $pager = Paginator::fromRequest($total, $this->request, 25);
        $rows = Database::fetchAll("SELECT * FROM `{$def['table']}` WHERE $whereSql ORDER BY $order" . $pager->limitSql(), $params);

        $lookups = [];
        foreach ($def['list'] as $col => $_) {
            $field = $def['fields'][$col] ?? null;
            if ($field && $field['type'] === 'select') {
                $lookups[$col] = $this->options($field);
            }
        }

        $this->render('resource/index', [
            'pageTitle' => $def['title'],
            'key' => $key,
            'def' => $def,
            'rows' => $rows,
            'pager' => $pager,
            'total' => $total,
            'q' => $q,
            'activeFilters' => $activeFilters,
            'filterOptions' => array_map(fn ($f) => $this->filterOptions($f), $def['filters'] ?? []),
            'lookups' => $lookups,
            'sort' => $sort,
            'dir' => $this->request->query('dir') === 'desc' ? 'desc' : 'asc',
        ]);
    }

    public function create(string $key): void
    {
        $def = $this->def($key);
        if (!empty($def['no_create'])) {
            throw new HttpException(404);
        }
        $row = [];
        foreach ($def['fields'] as $name => $f) {
            $row[$name] = $f['default'] ?? null;
        }
        $this->form($key, $def, $row, null);
    }

    public function edit(string $key, int $id): void
    {
        $def = $this->def($key);
        $row = $this->find($def, $id);
        $this->form($key, $def, $row, $id);
    }

    public function store(string $key): void
    {
        $def = $this->def($key);
        if (!empty($def['no_create'])) {
            throw new HttpException(404);
        }
        $data = $this->collect($key, $def, null);
        $id = Database::transaction(function () use ($key, $def, $data) {
            $id = Database::insert($def['table'], $data);
            $this->afterSave($key, $id);
            return $id;
        });
        $this->flash(ucfirst($def['singular']) . ' created.');
        redirect("/admin/$key/$id/edit");
    }

    public function update(string $key, int $id): void
    {
        $def = $this->def($key);
        $row = $this->find($def, $id);
        $data = $this->collect($key, $def, $row);
        Database::transaction(function () use ($key, $def, $data, $id) {
            if ($data) {
                Database::update($def['table'], $data, ['id' => $id]);
            }
            $this->afterSave($key, $id);
        });
        $this->flash(ucfirst($def['singular']) . ' saved.');
        redirect("/admin/$key/$id/edit");
    }

    public function destroy(string $key, int $id): void
    {
        $def = $this->def($key);
        $row = $this->find($def, $id);
        if (!empty($def['no_delete']) || in_array($row['slug'] ?? null, $def['protected_slugs'] ?? [], true)) {
            $this->flash('This ' . $def['singular'] . ' cannot be deleted' . (isset($def['toggle']) ? ' — unpublish it instead.' : '.'), 'error');
            redirect("/admin/$key");
        }
        try {
            Database::delete($def['table'], ['id' => $id]);
            $this->flash(ucfirst($def['singular']) . ' deleted.');
        } catch (\PDOException) {
            $this->flash('This ' . $def['singular'] . ' is linked to other records (for example bookings or registrations), so it can’t be deleted.' . (isset($def['toggle']) ? ' Deactivate it instead.' : ''), 'error');
        }
        redirect("/admin/$key");
    }

    public function toggle(string $key, int $id): void
    {
        $def = $this->def($key);
        $col = $def['toggle'] ?? null;
        if (!$col) {
            throw new HttpException(404);
        }
        $row = $this->find($def, $id);
        Database::update($def['table'], [$col => (int) $row[$col] ? 0 : 1], ['id' => $id]);
        $this->flash('Updated.');
        $this->back("/admin/$key");
    }

    // ------------------------------------------------------------------

    private function def(string $key): array
    {
        $def = Resources::get($key);
        if (!$def) {
            throw new HttpException(404);
        }
        if (!Auth::hasRole($def['role'])) {
            throw new HttpException(403);
        }
        return $def;
    }

    private function find(array $def, int $id): array
    {
        $row = Database::fetch("SELECT * FROM `{$def['table']}` WHERE id = ?", [$id]);
        if (!$row) {
            throw new HttpException(404);
        }
        return $row;
    }

    private function form(string $key, array $def, array $row, ?int $id): void
    {
        $old = Session::getFlash('old');
        if (is_array($old)) {
            foreach ($def['fields'] as $name => $f) {
                if (array_key_exists($name, $old)) {
                    $row[$name] = $old[$name];
                } elseif ($f['type'] === 'checkbox') {
                    $row[$name] = '0';
                }
            }
        }
        $options = [];
        foreach ($def['fields'] as $name => $f) {
            if ($f['type'] === 'select') {
                $options[$name] = $this->options($f);
            }
        }
        $extra = [];
        if ($key === 'services') {
            $extra['locationChoices'] = Database::fetchAll('SELECT id, name, type, is_active FROM locations ORDER BY type, sort_order, name');
            $extra['locationSelected'] = $id
                ? array_map(static fn ($r) => $r['location_type'] . ':' . ($r['location_id'] ?? '*'), Database::fetchAll('SELECT location_type, location_id FROM service_location_options WHERE service_id = ?', [$id]))
                : (is_array($old) ? (array) ($old['locations'] ?? []) : ['in_home:*', 'studio:*']);
        }
        $sections = [];
        foreach ($def['fields'] as $name => $f) {
            $sections[$f['section'] ?? ''][$name] = $f;
        }
        $this->render('resource/form', [
            'pageTitle' => ($id ? 'Edit ' : 'New ') . $def['singular'],
            'key' => $key, 'def' => $def, 'row' => $row, 'id' => $id, 'options' => $options, 'sections' => $sections,
            'publicUrl' => $id && !empty($def['public_url']) ? preg_replace_callback('/\{(\w+)\}/', static fn ($m) => (string) ($row[$m[1]] ?? ''), $def['public_url']) : null,
        ] + $extra);
    }

    /** Validate input and convert it to column values. Redirects back with errors on failure. */
    private function collect(string $key, array $def, ?array $existing): array
    {
        $in = $this->request->all();
        $rules = [];
        $labels = [];
        foreach ($def['fields'] as $name => $f) {
            if (!empty($f['rules']) && empty($f['readonly'])) {
                $rules[$name] = $f['rules'];
                $labels[$name] = $f['label'];
            }
        }
        $errors = Validator::make($in, $rules, $labels);

        $data = [];
        foreach ($def['fields'] as $name => $f) {
            if (!empty($f['virtual']) || !empty($f['readonly'])) {
                continue;
            }
            $raw = $in[$name] ?? null;
            $str = is_scalar($raw) ? trim((string) $raw) : '';
            switch ($f['type']) {
                case 'checkbox':
                    $data[$name] = in_array($raw, ['1', 'on', 1, true], true) ? 1 : 0;
                    break;
                case 'number':
                    $data[$name] = $str === '' ? (int) ($f['default'] ?? 0) : (int) $str;
                    break;
                case 'money':
                    $data[$name] = $str === '' ? null : dollars_to_cents($str);
                    break;
                case 'html':
                    $data[$name] = HtmlSanitizer::clean(is_string($raw) ? $raw : '') ?: null;
                    break;
                case 'datetime':
                    $data[$name] = $str === '' ? null : date('Y-m-d H:i:s', strtotime($str) ?: time());
                    break;
                case 'image':
                case 'select':
                    if ($str !== '' && $f['type'] === 'select' && !array_key_exists($str, $this->options($f))) {
                        $errors[$name] ??= $f['label'] . ' is not a valid choice.';
                    }
                    if ($f['type'] === 'image' && $str !== '' && !Database::value('SELECT 1 FROM media WHERE id = ?', [(int) $str])) {
                        $errors[$name] ??= 'Choose an image from the media library.';
                    }
                    $data[$name] = $str === '' ? null : ($f['type'] === 'image' || (isset($f['options_sql']) && ctype_digit($str)) ? (int) $str : $str);
                    break;
                case 'set':
                    $vals = array_values(array_intersect(array_keys($f['options']), (array) $raw));
                    if (!$vals) {
                        $errors[$name] ??= 'Choose at least one option.';
                    }
                    $data[$name] = implode(',', $vals);
                    break;
                default:
                    $data[$name] = $str === '' ? null : $str;
            }
        }

        // Slugs: generate, normalise and keep unique.
        if (array_key_exists('slug', $def['fields'])) {
            $source = $def['slug_from'] ?? 'name';
            $slug = $data['slug'] ?: slugify((string) ($data[$source] ?? 'item'));
            $slug = slugify(str_replace('[placeholder]', '', strtolower($slug)));
            if ($existing && in_array($existing['slug'], $def['protected_slugs'] ?? [], true)) {
                $slug = $existing['slug']; // policy pages keep their URLs
            }
            $data['slug'] = unique_slug($def['table'], $slug, $existing['id'] ?? null);
        }

        // Resource-specific rules.
        if ($key === 'services') {
            if (in_array($data['pricing_type'] ?? '', ['fixed', 'starting', 'per_person'], true) && $data['price_cents'] === null) {
                $errors['price_cents'] ??= 'Enter a price for this pricing type.';
            }
            if (($data['pricing_type'] ?? '') === 'free') {
                $data['price_cents'] = 0;
            }
            if ((int) ($data['max_participants'] ?? 1) < (int) ($data['min_participants'] ?? 1)) {
                $errors['max_participants'] ??= 'Maximum must be at least the minimum.';
            }
            if (str_contains((string) ($data['session_types'] ?? ''), 'couples') && (int) ($data['max_participants'] ?? 1) < 2) {
                $errors['max_participants'] ??= 'Couples sessions need a maximum of at least 2.';
            }
            if (!array_filter((array) ($in['locations'] ?? []))) {
                $errors['locations'] ??= 'Choose at least one place this service can be booked.';
            }
        }
        if ($key === 'events' && !empty($data['starts_at']) && !empty($data['ends_at']) && strtotime($data['ends_at']) <= strtotime($data['starts_at'])) {
            $errors['ends_at'] ??= 'The end must be after the start.';
        }
        if ($key === 'posts' && ($data['status'] ?? '') === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $existing['published_at'] ?? date('Y-m-d H:i:s');
        }
        if ($key === 'testimonials' && ($data['status'] ?? '') !== 'approved') {
            $data['is_published'] = 0; // never publish unapproved testimonials
        }

        if ($errors) {
            Session::flash('errors', $errors);
            Session::flash('old', $in);
            redirect($existing ? "/admin/$key/{$existing['id']}/edit" : "/admin/$key/create");
        }
        return $data;
    }

    private function afterSave(string $key, int $id): void
    {
        if ($key !== 'services') {
            return;
        }
        Database::delete('service_location_options', ['service_id' => $id]);
        $chosen = array_unique(array_filter((array) $this->request->input('locations', []), 'is_string'));
        $anyType = [];
        foreach ($chosen as $v) {
            [$type, $loc] = array_pad(explode(':', $v, 2), 2, '*');
            if (in_array($type, ['in_home', 'studio', 'outdoor'], true) && ($loc === '*' || $type === 'in_home')) {
                $anyType[$type] = true;
            }
        }
        foreach ($chosen as $v) {
            [$type, $loc] = array_pad(explode(':', $v, 2), 2, '*');
            if (!in_array($type, ['in_home', 'studio', 'outdoor'], true)) {
                continue;
            }
            if (isset($anyType[$type])) {
                if ($anyType[$type] === true) {
                    Database::insert('service_location_options', ['service_id' => $id, 'location_type' => $type, 'location_id' => null]);
                    $anyType[$type] = 'done';
                }
                continue;
            }
            if (ctype_digit($loc) && Database::value('SELECT 1 FROM locations WHERE id = ? AND type = ?', [(int) $loc, $type])) {
                Database::insert('service_location_options', ['service_id' => $id, 'location_type' => $type, 'location_id' => (int) $loc]);
            }
        }
    }

    private function options(array $f): array
    {
        if (isset($f['options'])) {
            return $f['options'];
        }
        $out = [];
        foreach (Database::fetchAll($f['options_sql']) as $r) {
            $out[(string) $r['id']] = $r['name'];
        }
        return $out;
    }

    private function filterOptions(array $f): array
    {
        return $this->options($f);
    }
}
