<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\CloudAccount;
use App\Models\SyncRecord;
use App\Models\Role;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $query = CloudAccount::withCount('records');

        // Filters
        if ($request->filled('role')) {
            if ($request->role === 'banned') {
                $query->where(function($q) {
                    $q->where('role', 'banned')
                      ->orWhere(function($subq) {
                          $subq->whereNotNull('banned_until')->where('banned_until', '>', now());
                      });
                });
            } else {
                $query->where('role', $request->role);
            }
        }

        if ($request->filled('search')) {
            $query->where('cloud_id', 'like', '%' . $request->search . '%');
        }

        // Sorting
        $sort = $request->input('sort', 'records_desc');
        switch ($sort) {
            case 'records_asc':
                $query->orderBy('records_count', 'asc');
                break;
            case 'date_desc':
                $query->orderBy('created_at', 'desc');
                break;
            case 'date_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'active_desc':
                $query->orderBy('updated_at', 'desc');
                break;
            case 'records_desc':
            default:
                $query->orderBy('records_count', 'desc');
                break;
        }

        $accounts = $query->paginate(50)->withQueryString();
        
        $dbName = env('DB_DATABASE', 'laravel');
        $dbSizeResult = \Illuminate\Support\Facades\DB::select("
            SELECT SUM(data_length + index_length) / 1024 / 1024 AS size 
            FROM information_schema.TABLES 
            WHERE table_schema = ?
        ", [$dbName]);
        $dbSizeMb = round($dbSizeResult[0]->size ?? 0, 2);
        
        $stats = [
            'total_users' => CloudAccount::count(),
            'users_free' => CloudAccount::where('role', 'free')->count(),
            'users_premium' => CloudAccount::where('role', 'premium')->count(),
            'banned_users' => CloudAccount::where('role', 'banned')->orWhere(function($q) {
                $q->whereNotNull('banned_until')->where('banned_until', '>', now());
            })->count(),
            
            'regs_today' => CloudAccount::whereDate('created_at', now()->today())->count(),
            'regs_week' => CloudAccount::where('created_at', '>=', now()->startOfWeek())->count(),
            'regs_month' => CloudAccount::where('created_at', '>=', now()->startOfMonth())->count(),
            
            'total_records' => SyncRecord::count(),
            'records_today' => SyncRecord::whereDate('created_at', now()->today())->count(),
            'db_size_mb' => $dbSizeMb,
        ];

        $filters = $request->only(['role', 'sort', 'search']);
        $roles = Role::all();

        return view('admin', compact('accounts', 'stats', 'filters', 'roles'));
    }

    public function roles()
    {
        $roles = Role::withCount('accounts')->get();
        return view('admin.roles', compact('roles'));
    }

    public function bulkUpdateRoles(Request $request)
    {
        $ids = $request->input('account_ids', []);
        $role = $request->input('bulk_role');
        
        if (count($ids) > 0 && $role) {
            CloudAccount::whereIn('id', $ids)->update(['role' => $role]);
        }
        return redirect()->back()->with('success', 'Массовое действие выполнено');
    }

    public function storeRole(Request $request)
    {
        $request->validate([
            'slug' => 'required|string|unique:roles,slug|max:255',
            'name' => 'required|string|max:255',
            'max_daily_syncs' => 'required|integer',
            'max_total_records' => 'required|integer',
            'active' => 'sometimes|boolean',
        ]);
        
        $roleData = $request->all();
        $roleData['active'] = $request->has('active');
        $role = Role::create($roleData);

        // Auto-duplicate card in CMS pricing page
        $pricingPage = \App\Models\Page::where('slug', 'pricing')->first();
        if ($pricingPage) {
            foreach (['ua', 'ru', 'en'] as $lang) {
                $contentField = "content_{$lang}";
                $content = json_decode($pricingPage->$contentField, true);
                if (is_array($content) && isset($content['cards']) && is_array($content['cards']) && count($content['cards']) > 0) {
                    $lastCard = end($content['cards']);
                    $newCard = $lastCard;
                    
                    // Set placeholders
                    $newCard['slug'] = $role->slug;
                    $newCard['name'] = '{name}';
                    
                    // Replace values of previous limits with template variables in the features list
                    if (isset($newCard['features']) && is_array($newCard['features'])) {
                        // Find previous role's limits to replace them with placeholders
                        $prevRole = Role::where('slug', 'premium')->first();
                        $prevDaily = $prevRole ? $prevRole->max_daily_syncs : 50;
                        $prevTotal = $prevRole ? $prevRole->max_total_records : 20000;
                        
                        foreach ($newCard['features'] as &$feature) {
                            $desc = $feature['desc'] ?? '';
                            $desc = str_replace((string)$prevDaily, '{max_daily_syncs}', $desc);
                            $desc = str_replace(number_format($prevTotal, 0, '', ' '), '{max_total_records}', $desc);
                            $desc = str_replace(number_format($prevTotal, 0, '', ','), '{max_total_records}', $desc);
                            $desc = str_replace((string)$prevTotal, '{max_total_records}', $desc);
                            $feature['desc'] = $desc;
                        }
                    }
                    
                    $content['cards'][] = $newCard;
                    $pricingPage->$contentField = json_encode($content, JSON_UNESCAPED_UNICODE);
                }
            }
            $pricingPage->save();
        }

        return redirect()->back()->with('success', 'Роль создана');
    }

    public function destroyRole($id)
    {
        $role = Role::findOrFail($id);
        $slug = $role->slug;
        $role->delete();

        // Also clean up matching card from pricing page JSON
        $pricingPage = \App\Models\Page::where('slug', 'pricing')->first();
        if ($pricingPage) {
            foreach (['ua', 'ru', 'en'] as $lang) {
                $contentField = "content_{$lang}";
                $content = json_decode($pricingPage->$contentField, true);
                if (is_array($content) && isset($content['cards']) && is_array($content['cards'])) {
                    $content['cards'] = array_values(array_filter($content['cards'], function($c) use ($slug) {
                        return ($c['slug'] ?? '') !== $slug;
                    }));
                    $pricingPage->$contentField = json_encode($content, JSON_UNESCAPED_UNICODE);
                }
            }
            $pricingPage->save();
        }

        return redirect()->back()->with('success', 'Роль удалена');
    }

    public function updateRole(Request $request, $id)
    {
        $account = CloudAccount::findOrFail($id);
        $account->update([
            'role' => $request->input('role'),
            'max_daily_syncs' => $request->input('max_daily_syncs') ?: null,
            'max_total_records' => $request->input('max_total_records') ?: null,
            'max_daily_messages' => $request->input('max_daily_messages') ?: null,
            'ban_reason' => $request->input('ban_reason'),
            'banned_until' => $request->input('banned_until') ?: null,
        ]);

        return redirect()->back()->with('success', 'Роль обновлена');
    }

    public function updateRolePlan(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'max_daily_syncs' => 'required|integer',
            'max_total_records' => 'required|integer',
            'active' => 'sometimes|boolean',
        ]);

        $role = Role::findOrFail($id);
        $roleData = $request->only(['name', 'max_daily_syncs', 'max_total_records']);
        $roleData['active'] = $request->has('active');
        $role->update($roleData);

        return redirect()->back()->with('success', 'Тариф успешно обновлен');
    }
}
