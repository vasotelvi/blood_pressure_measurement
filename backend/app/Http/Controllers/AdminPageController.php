<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;

class AdminPageController extends Controller
{
    public function index()
    {
        $pages = Page::orderBy('slug')->get();
        return view('admin.pages.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.pages.edit', ['page' => new Page()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'slug' => 'required|string|unique:pages,slug',
            'title_ua' => 'nullable|string',
            'title_ru' => 'nullable|string',
            'title_en' => 'nullable|string',
            'content_ua' => 'nullable|string',
            'content_ru' => 'nullable|string',
            'content_en' => 'nullable|string',
        ]);

        Page::create($data);
        return redirect('/admin/pages')->with('success', 'Страница создана!');
    }

    public function edit(Page $page)
    {
        return view('admin.pages.edit', compact('page'));
    }

    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'slug' => 'required|string|unique:pages,slug,' . $page->id,
            'title_ua' => 'nullable|string',
            'title_ru' => 'nullable|string',
            'title_en' => 'nullable|string',
            'content_ua' => 'nullable|string',
            'content_ru' => 'nullable|string',
            'content_en' => 'nullable|string',
        ]);

        $page->update($data);
        return redirect('/admin/pages')->with('success', 'Страница обновлена!');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        return redirect('/admin/pages')->with('success', 'Страница удалена!');
    }
}
