<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\MobileNav;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Admin → Website content → Mobile bar: the floating icon bar at the bottom of the website on phones. */
class MobileNavController extends Controller
{
    public function index()
    {
        $config = MobileNav::config();
        return view('admin.mobile-nav.index', [
            'config'       => $config,
            'destinations' => MobileNav::DESTINATIONS,
            'icons'        => MobileNav::ICONS,
            'audiences'    => MobileNav::AUDIENCES,
        ]);
    }

    public function update(Request $request)
    {
        if ($request->input('reset') === '1') {
            $d = MobileNav::defaults();
            MobileNav::save($d['enabled'], $d['items']);
            return redirect()->route('admin.mobile-nav.index')->with('success', 'The mobile bar is back to the standard five items.');
        }

        $request->validate([
            'items'            => 'array|max:' . MobileNav::MAX_ITEMS,
            'items.*.label'    => 'required|string|max:16',
            'items.*.label_in' => 'nullable|string|max:16',
            'items.*.url'      => 'nullable|string|max:500',
        ], [
            'items.max'               => 'The bar can hold at most ' . MobileNav::MAX_ITEMS . ' items.',
            'items.*.label.required'  => 'Every item needs a label.',
            'items.*.label.max'       => 'Labels must be short (at most 16 characters) to fit under the icon.',
            'items.*.label_in.max'    => 'Labels must be short (at most 16 characters) to fit under the icon.',
        ]);

        $items = array_map([MobileNav::class, 'item'], array_values((array) $request->input('items', [])));
        $errors = [];
        foreach ($items as $i => $it) {
            if ($it['dest'] === 'custom' && $it['url'] === '') {
                $errors["items.$i.url"] = 'Item ' . ($i + 1) . ' ("' . $it['label'] . '") needs a link: a page address such as /books or a full https:// address.';
            }
        }
        foreach (['guest', 'student'] as $who) {
            $n = count(array_filter($items, function ($it) use ($who) {
                return $it['active'] && ($it['show'] === 'all' || $it['show'] === $who);
            }));
            if ($n > MobileNav::MAX_VISIBLE) {
                $errors['items'] = 'At most ' . MobileNav::MAX_VISIBLE . ' items fit on a phone. '
                    . ($who === 'guest' ? 'Visitors' : 'Logged-in students') . ' would see ' . $n
                    . ': switch some off or show them only before or only after login.';
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $enabled = (bool) $request->input('enabled');
        MobileNav::save($enabled, $items);

        return redirect()->route('admin.mobile-nav.index')
            ->with('success', $enabled ? 'Saved. Phones now show the bar with these items.' : 'Saved. The mobile bar is switched off.');
    }
}
