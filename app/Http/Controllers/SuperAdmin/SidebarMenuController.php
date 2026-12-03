<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SidebarMenu;
use App\Services\SidebarMenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SidebarMenuController extends Controller
{
    public function index(): View
    {
        $parentMenus = SidebarMenu::query()
            ->whereNull('parent_id')
            ->with(['children'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $stats = [
            'total_parents' => $parentMenus->count(),
            'total_submenus' => $parentMenus->sum(fn (SidebarMenu $m) => $m->children->count()),
            'total_active' => SidebarMenu::where('is_active', true)->count(),
            'total_hidden' => SidebarMenu::where('is_active', false)->count(),
        ];

        return view('super-admin.sidebar-menus.index', [
            'parentMenus' => $parentMenus,
            'stats' => $stats,
            'availableIcons' => SidebarMenuService::availableIcons(),
            'availableRoutes' => SidebarMenuService::availableRoutes(),
            'availableRoles' => SidebarMenuService::availableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateMenuPayload($request);
        $target = $this->resolveAndValidateTarget($validated);

        $parentId = $validated['parent_id'] ?? null;
        $sortOrder = isset($validated['sort_order'])
            ? (int) $validated['sort_order']
            : ((int) SidebarMenu::where('parent_id', $parentId)->max('sort_order') + 1);

        $menu = new SidebarMenu();
        $menu->parent_id = $parentId;
        $menu->slug = $this->generateUniqueSlug($validated['label']);
        $menu->label = trim($validated['label']);
        $menu->icon = $validated['icon'];
        $menu->route_name = $target['route_name'];
        $menu->url = $target['url'];
        $menu->active_patterns = $target['patterns'];
        $menu->roles = !empty($validated['roles']) ? array_values($validated['roles']) : null;
        $menu->sort_order = $sortOrder;
        $menu->is_active = (bool) ($validated['is_active'] ?? true);
        $menu->is_system = false;
        $menu->save();

        SidebarMenuService::clearCache();

        return redirect()
            ->route('super-admin.sidebar-menus.index')
            ->with('success', 'Menu "' . $menu->label . '" berhasil ditambahkan.');
    }

    public function update(Request $request, SidebarMenu $sidebarMenu): RedirectResponse
    {
        $validated = $this->validateMenuPayload($request, $sidebarMenu);
        $target = $this->resolveAndValidateTarget($validated);

        $parentId = $validated['parent_id'] ?? null;

        // Menu sistem atau menu yang sudah punya submenu tidak boleh dijadikan submenu
        if ($parentId !== null) {
            if ($sidebarMenu->is_system) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Menu sistem utama tidak dapat dipindahkan menjadi submenu.',
                ]);
            }
            if ($sidebarMenu->children()->exists()) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Menu yang memiliki submenu tidak dapat dijadikan submenu.',
                ]);
            }
        }

        $sidebarMenu->parent_id = $parentId;
        $sidebarMenu->label = trim($validated['label']);
        $sidebarMenu->icon = $validated['icon'];
        $sidebarMenu->route_name = $target['route_name'];
        $sidebarMenu->url = $target['url'];
        $sidebarMenu->active_patterns = $target['patterns'];
        $sidebarMenu->roles = !empty($validated['roles']) ? array_values($validated['roles']) : null;
        if (isset($validated['sort_order'])) {
            $sidebarMenu->sort_order = (int) $validated['sort_order'];
        }
        $sidebarMenu->is_active = (bool) ($validated['is_active'] ?? false);
        $sidebarMenu->save();

        SidebarMenuService::clearCache();

        return redirect()
            ->route('super-admin.sidebar-menus.index')
            ->with('success', 'Menu "' . $sidebarMenu->label . '" berhasil diperbarui.');
    }

    public function toggleVisibility(SidebarMenu $sidebarMenu): RedirectResponse
    {
        $sidebarMenu->is_active = !$sidebarMenu->is_active;
        $sidebarMenu->save();

        SidebarMenuService::clearCache();

        $statusText = $sidebarMenu->is_active ? 'ditampilkan' : 'disembunyikan';

        return redirect()
            ->route('super-admin.sidebar-menus.index')
            ->with('success', 'Menu "' . $sidebarMenu->label . '" berhasil ' . $statusText . '.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        // Mode 1: Batch update orders[id] => sort_order
        if ($request->has('orders')) {
            $validated = $request->validate([
                'orders' => ['required', 'array', 'min:1'],
                'orders.*' => ['required', 'integer', 'min:0', 'max:9999'],
            ]);

            foreach ($validated['orders'] as $menuId => $order) {
                SidebarMenu::where('id', (int) $menuId)->update(['sort_order' => (int) $order]);
            }

            SidebarMenuService::clearCache();

            return redirect()
                ->route('super-admin.sidebar-menus.index')
                ->with('success', 'Urutan menu sidebar berhasil diperbarui.');
        }

        // Mode 2: Geser satu posisi ke atas atau ke bawah
        $validated = $request->validate([
            'menu_id' => ['required', 'integer', 'exists:sidebar_menus,id'],
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        $menu = SidebarMenu::findOrFail($validated['menu_id']);
        $siblings = SidebarMenu::where('parent_id', $menu->parent_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->values();

        // Normalisasi urutan agar selalu berurutan (1..N)
        foreach ($siblings as $idx => $sibling) {
            $sibling->sort_order = $idx + 1;
            $sibling->save();
        }

        $currentIndex = $siblings->search(fn (SidebarMenu $item) => $item->id === $menu->id);
        if ($currentIndex !== false) {
            $swapIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if ($swapIndex >= 0 && $swapIndex < $siblings->count()) {
                $targetSibling = $siblings[$swapIndex];
                $tempOrder = $siblings[$currentIndex]->sort_order;
                $siblings[$currentIndex]->sort_order = $targetSibling->sort_order;
                $targetSibling->sort_order = $tempOrder;

                $siblings[$currentIndex]->save();
                $targetSibling->save();
            }
        }

        SidebarMenuService::clearCache();

        return redirect()
            ->route('super-admin.sidebar-menus.index')
            ->with('success', 'Urutan menu "' . $menu->label . '" berhasil diperbarui.');
    }

    public function destroy(SidebarMenu $sidebarMenu): RedirectResponse
    {
        if ($sidebarMenu->is_system) {
            abort(403, 'Menu sistem bawaan tidak dapat dihapus. Anda hanya dapat menyembunyikannya.');
        }

        $label = $sidebarMenu->label;
        $sidebarMenu->delete();

        SidebarMenuService::clearCache();

        return redirect()
            ->route('super-admin.sidebar-menus.index')
            ->with('success', 'Menu "' . $label . '" berhasil dihapus.');
    }

    /**
     * Validasi payload tambah/edit menu di backend.
     *
     * @return array<string, mixed>
     */
    private function validateMenuPayload(Request $request, ?SidebarMenu $editing = null): array
    {
        $iconKeys = array_keys(SidebarMenuService::availableIcons());
        $roleKeys = array_keys(SidebarMenuService::availableRoles());

        $parentRules = ['nullable', 'integer', 'exists:sidebar_menus,id'];
        if ($editing !== null) {
            $parentRules[] = Rule::notIn([$editing->id]);
        }

        $validated = $request->validate([
            'label' => ['required', 'string', 'min:2', 'max:100'],
            'icon' => ['required', 'string', Rule::in($iconKeys)],
            'route_name' => ['nullable', 'string', 'max:120'],
            'url' => ['nullable', 'string', 'max:255'],
            'parent_id' => $parentRules,
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', Rule::in($roleKeys)],
        ], [
            'icon.in' => 'Ikon yang dipilih tidak valid atau tidak termasuk dalam daftar ikon aman.',
            'roles.*.in' => 'Role target yang dipilih tidak valid.',
        ]);

        // Pastikan parent_id hanya merujuk ke menu utama (maksimal 2 tingkat: parent -> submenu)
        if (!empty($validated['parent_id'])) {
            $parent = SidebarMenu::find($validated['parent_id']);
            if (!$parent || $parent->parent_id !== null) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Submenu hanya dapat ditambahkan di bawah menu utama.',
                ]);
            }
        }

        return $validated;
    }

    /**
     * Validasi route_name / url terhadap whitelist route internal yang tersedia.
     *
     * @param  array<string, mixed>  $validated
     * @return array{route_name: ?string, url: ?string, patterns: ?array<int, string>}
     */
    private function resolveAndValidateTarget(array $validated): array
    {
        $routeName = isset($validated['route_name']) ? trim((string) $validated['route_name']) : '';
        $url = isset($validated['url']) ? trim((string) $validated['url']) : '';
        $isSubmenu = !empty($validated['parent_id']);

        // Submenu wajib memiliki tujuan route internal yang valid
        if ($isSubmenu && $routeName === '' && $url === '') {
            throw ValidationException::withMessages([
                'route_name' => 'Submenu wajib memilih tujuan route internal yang valid.',
            ]);
        }

        // Menu utama tanpa route/url diperbolehkan sebagai grup submenu
        if (!$isSubmenu && $routeName === '' && $url === '') {
            return [
                'route_name' => null,
                'url' => null,
                'patterns' => null,
            ];
        }

        $resolved = SidebarMenuService::resolveAllowedTarget(
            $routeName !== '' ? $routeName : null,
            $url !== '' ? $url : null
        );

        if ($resolved === null) {
            throw ValidationException::withMessages([
                'route_name' => 'Route atau URL tujuan tidak valid, tidak terdaftar, atau tidak diizinkan (URL eksternal ditolak).',
            ]);
        }

        return $resolved;
    }

    private function generateUniqueSlug(string $label): string
    {
        $base = Str::slug($label);
        if ($base === '') {
            $base = 'menu';
        }
        $slug = $base;
        $counter = 2;

        while (SidebarMenu::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
